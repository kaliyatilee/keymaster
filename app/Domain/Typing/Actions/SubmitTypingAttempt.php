<?php

namespace App\Domain\Typing\Actions;

use App\Domain\Typing\AttemptOutcome;
use App\Domain\Typing\AttemptValidator;
use App\Domain\Typing\Events\TypingAttemptRecorded;
use App\Domain\Typing\Exceptions\TypingSessionUnavailable;
use App\Domain\Typing\Replay\InvalidLogException;
use App\Domain\Typing\Replay\LogReplayer;
use App\Models\TypingAttempt;
use App\Models\TypingAttemptLog;
use App\Models\TypingSession;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Accepts a keystroke log for a session, recomputes every number on the
 * server and stores the result. Numbers sent by the browser are never
 * used.
 */
class SubmitTypingAttempt
{
    public function __construct(private readonly AttemptValidator $validator) {}

    /**
     * @param  list<array<int, mixed>>  $events
     */
    public function handle(TypingSession $session, array $events): AttemptOutcome
    {
        return DB::transaction(function () use ($session, $events) {
            /** @var TypingSession $locked */
            $locked = TypingSession::query()->whereKey($session->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->consumed_at !== null) {
                throw new TypingSessionUnavailable('used');
            }

            if ($locked->expires_at->isPast()) {
                throw new TypingSessionUnavailable('expired');
            }

            if (! hash_equals($locked->content_checksum, hash('sha256', $locked->content_body))) {
                throw new RuntimeException("Typing session {$locked->id} failed its integrity check.");
            }

            $locked->forceFill(['consumed_at' => now()])->save();

            try {
                $result = LogReplayer::run($locked->content_body, $locked->typingRules(), $events);
            } catch (InvalidLogException) {
                return AttemptOutcome::rejected(['invalid_log']);
            }

            $sessionAgeMs = (int) $locked->issued_at->diffInMilliseconds(now());
            $verdict = $this->validator->validate($result, $events, mb_strlen($locked->content_body), $sessionAgeMs);

            if ($verdict->isRejected()) {
                return AttemptOutcome::rejected($verdict->flags);
            }

            if ($result->charsTyped === 0) {
                return AttemptOutcome::empty();
            }

            $endedAt = now();

            $attempt = new TypingAttempt;
            $attempt->forceFill([
                'user_id' => $locked->user_id,
                'session_id' => $locked->id,
                'context_type' => $locked->context_type,
                'context_id' => $locked->context_id,
                'content_type' => $locked->content_type,
                'content_id' => $locked->content_id,
                'started_at' => $endedAt->copy()->subMilliseconds($result->elapsedMs),
                'ended_at' => $endedAt,
                'elapsed_ms' => $result->elapsedMs,
                'chars_typed' => $result->charsTyped,
                'chars_correct' => $result->charsCorrect,
                'chars_incorrect' => $result->charsIncorrect,
                'corrections' => $result->corrections,
                'gross_wpm' => $result->grossWpm,
                'net_wpm' => $result->netWpm,
                'accuracy' => $result->accuracy,
                'completed' => $result->completed,
                'validation_status' => $verdict->status,
                'validation_flags' => $verdict->flags === [] ? null : $verdict->flags,
                'missed_keys' => $result->missedKeys === [] ? null : $result->missedKeys,
            ])->save();

            $log = new TypingAttemptLog;
            $log->forceFill([
                'attempt_id' => $attempt->id,
                'log_gz' => gzencode(json_encode($events, JSON_THROW_ON_ERROR), 6),
            ])->save();

            $recorded = new TypingAttemptRecorded($attempt, $locked, $result, $verdict);
            event($recorded);

            return AttemptOutcome::recorded($attempt, $result, $verdict, $recorded->rewards);
        });
    }
}
