<?php

namespace App\Domain\Typing\Actions;

use App\Domain\Certificates\CertificateIssuer;
use App\Domain\Content\PracticeTextGenerator;
use App\Domain\Content\TextNormaliser;
use App\Domain\Typing\Replay\TypingRules;
use App\Domain\Typing\TypingTestTextBuilder;
use App\Models\Assignment;
use App\Models\Challenge;
use App\Models\Competition;
use App\Models\Lesson;
use App\Models\TextPassage;
use App\Models\TypingAttempt;
use App\Models\TypingSession;
use App\Models\User;
use InvalidArgumentException;

/**
 * Issues a typing session: the server decides the exact text and rules and
 * records when they were issued. Attempts can only be submitted against a
 * session, so the browser can never choose its own text or timing.
 */
class StartTypingSession
{
    public const TEST_DURATIONS = [15, 30, 60, 120];

    private const MIN_UNTIMED_MINUTES = 15;

    private const MAX_UNTIMED_MINUTES = 60;

    public function __construct(
        private readonly PracticeTextGenerator $generator,
        private readonly TypingTestTextBuilder $testText,
    ) {}

    public function forTest(User $user, int $durationSeconds): TypingSession
    {
        if (! in_array($durationSeconds, self::TEST_DURATIONS, true)) {
            throw new InvalidArgumentException('Unsupported test duration.');
        }

        return $this->create(
            user: $user,
            contextType: 'test',
            mode: 'test_'.$durationSeconds,
            contentType: 'generated',
            body: $this->testText->build($durationSeconds),
            rules: new TypingRules('allowed', $durationSeconds * 1000, false),
        );
    }

    /**
     * The certificate test: a fixed-length timed test whose validated result
     * can be turned into a verified certificate (see CertificateIssuer).
     */
    public function forCertificate(User $user): TypingSession
    {
        $seconds = CertificateIssuer::DURATION_SECONDS;

        return $this->create(
            user: $user,
            contextType: 'test',
            mode: CertificateIssuer::MODE,
            contentType: 'generated',
            body: $this->testText->build($seconds),
            rules: new TypingRules('allowed', $seconds * 1000, false),
        );
    }

    public function forPractice(User $user, string $mode): TypingSession
    {
        return $this->create(
            user: $user,
            contextType: 'practice',
            mode: $mode,
            contentType: 'generated',
            body: $this->generator->generate($mode),
            rules: new TypingRules('allowed', null, true),
        );
    }

    public function forLesson(User $user, Lesson $lesson): TypingSession
    {
        $content = $lesson->currentContent()->firstOrFail();

        return $this->create(
            user: $user,
            contextType: 'lesson',
            contextId: $lesson->id,
            mode: $lesson->practice_mode,
            contentType: 'lesson_content',
            contentId: $content->id,
            body: $content->body,
            rules: $lesson->typingRules(),
        );
    }

    /**
     * Every participant gets the challenge's passage and rules unchanged.
     */
    public function forChallenge(User $user, Challenge $challenge): TypingSession
    {
        if (! $challenge->isOpen()) {
            throw new InvalidArgumentException('This challenge is not open.');
        }

        $passage = $challenge->passage()->firstOrFail();

        return $this->create(
            user: $user,
            contextType: 'challenge',
            contextId: $challenge->id,
            mode: 'challenge_'.$challenge->category,
            contentType: 'text_passage',
            contentId: $passage->id,
            body: $passage->body,
            rules: $challenge->typingRules(),
        );
    }

    /**
     * Assignment text and rules come from the assignment. Membership, the
     * open/due window and the attempt limit are checked here so that a
     * session can never be issued for an assignment the student can't do.
     */
    public function forAssignment(User $user, Assignment $assignment): TypingSession
    {
        $now = now();

        if (! $assignment->classroom->hasStudent($user)) {
            throw new InvalidArgumentException('You are not in this class.');
        }

        if (! $assignment->isOpenFor($now)) {
            throw new InvalidArgumentException('This assignment is not open.');
        }

        if ($assignment->max_attempts !== null) {
            $used = TypingAttempt::query()
                ->where('user_id', $user->id)
                ->where('context_type', 'assignment')
                ->where('context_id', $assignment->id)
                ->count();

            if ($used >= $assignment->max_attempts) {
                throw new InvalidArgumentException('You have used all your attempts for this assignment.');
            }
        }

        if ($assignment->lesson_id !== null) {
            $lesson = $assignment->lesson()->firstOrFail();
            $content = $lesson->currentContent()->firstOrFail();
            $mode = $lesson->practice_mode;
            $contentType = 'lesson_content';
            $contentId = $content->id;
            $body = $content->body;
        } else {
            $passage = $assignment->passage()->firstOrFail();
            $mode = 'assignment';
            $contentType = 'text_passage';
            $contentId = $passage->id;
            $body = $passage->body;
        }

        return $this->create(
            user: $user,
            contextType: 'assignment',
            contextId: $assignment->id,
            mode: $mode,
            contentType: $contentType,
            contentId: $contentId,
            body: $body,
            rules: $assignment->typingRules(),
        );
    }

    /**
     * Every competitor types the same passage under the same timed rules,
     * and only while the competition window is open.
     */
    public function forCompetition(User $user, Competition $competition): TypingSession
    {
        if (! $competition->classroom->hasStudent($user)) {
            throw new InvalidArgumentException('You are not in this class.');
        }

        if (! $competition->isLive()) {
            throw new InvalidArgumentException('This competition is not running.');
        }

        $passage = $competition->passage()->firstOrFail();

        return $this->create(
            user: $user,
            contextType: 'competition',
            contextId: $competition->id,
            mode: 'competition',
            contentType: 'text_passage',
            contentId: $passage->id,
            body: $passage->body,
            rules: $competition->typingRules(),
        );
    }

    public function forCustomText(User $user, string $text): TypingSession
    {
        $body = TextNormaliser::normalise($text);
        $checksum = hash('sha256', $body);

        $passage = TextPassage::query()->firstOrCreate(
            ['source' => 'user', 'owner_id' => $user->id, 'checksum' => $checksum],
            ['title' => null, 'language' => 'en', 'body' => $body, 'char_count' => mb_strlen($body), 'status' => 'active'],
        );

        return $this->create(
            user: $user,
            contextType: 'practice',
            mode: 'custom',
            contentType: 'text_passage',
            contentId: $passage->id,
            body: $body,
            rules: new TypingRules('allowed', null, true),
        );
    }

    private function create(
        User $user,
        string $contextType,
        string $mode,
        string $contentType,
        string $body,
        TypingRules $rules,
        ?int $contextId = null,
        ?int $contentId = null,
    ): TypingSession {
        if ($body === '') {
            throw new InvalidArgumentException('Typing text cannot be empty.');
        }

        $issuedAt = now();
        $expiresAt = $rules->timeLimitMs !== null
            ? $issuedAt->copy()->addMilliseconds($rules->timeLimitMs)->addMinutes(self::MIN_UNTIMED_MINUTES)
            : $issuedAt->copy()->addSeconds(min(
                self::MAX_UNTIMED_MINUTES * 60,
                max(self::MIN_UNTIMED_MINUTES * 60, mb_strlen($body) * 2),
            ));

        $session = new TypingSession;
        $session->forceFill([
            'user_id' => $user->id,
            'context_type' => $contextType,
            'context_id' => $contextId,
            'mode' => $mode,
            'content_type' => $contentType,
            'content_id' => $contentId,
            'content_body' => $body,
            'content_checksum' => hash('sha256', $body),
            'rules' => $rules->toArray(),
            'issued_at' => $issuedAt,
            'expires_at' => $expiresAt,
        ])->save();

        return $session;
    }
}
