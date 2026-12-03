<?php

namespace App\Domain\Classrooms\Actions;

use App\Domain\Gamification\AchievementEvaluator;
use App\Domain\Gamification\RewardSummary;
use App\Models\Competition;
use App\Models\CompetitionParticipant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Closes competitions once the window and the last possible attempt are
 * over, stores final ranks (ties share a rank) and checks the winner
 * achievement for those placed.
 */
class FinishCompetitions
{
    /** Time after the end for attempts started just before it to finish. */
    public const GRACE_SECONDS = 120;

    public function __construct(private readonly AchievementEvaluator $achievements) {}

    public function due(): int
    {
        $finished = 0;

        Competition::query()
            ->where('status', 'scheduled')
            ->where('ends_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->orderBy('id')
            ->each(function (Competition $competition) use (&$finished) {
                if (now()->lt($this->closesAt($competition))) {
                    return;
                }

                $this->finish($competition);
                $finished++;
            });

        return $finished;
    }

    public function closesAt(Competition $competition): \DateTimeInterface
    {
        return $competition->ends_at->addSeconds($competition->duration_seconds + self::GRACE_SECONDS);
    }

    public function finishIfDue(Competition $competition): void
    {
        if ($competition->status === 'scheduled' && now()->gte($this->closesAt($competition))) {
            $this->finish($competition);
        }
    }

    public function finish(Competition $competition): void
    {
        $winners = DB::transaction(function () use ($competition) {
            $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'scheduled') {
                return [];
            }

            $ranked = CompetitionParticipant::query()
                ->where('competition_id', $locked->id)
                ->whereNotNull('score')
                ->orderByDesc('score')
                ->orderByDesc('accuracy')
                ->orderBy('achieved_at')
                ->get();

            $rank = 0;
            $previous = null;
            $placed = [];

            foreach ($ranked as $index => $participant) {
                $key = [(string) $participant->score, (string) $participant->accuracy, (string) $participant->achieved_at?->format('Y-m-d H:i:s.v')];

                if ($key !== $previous) {
                    $rank = $index + 1;
                    $previous = $key;
                }

                $participant->forceFill(['final_rank' => $rank])->save();

                if ($rank <= 3) {
                    $placed[] = $participant->user_id;
                }
            }

            $locked->forceFill(['status' => 'finished', 'finished_at' => now()])->save();
            $competition->setRawAttributes($locked->getAttributes(), true);

            return $placed;
        });

        foreach (User::query()->whereIn('id', $winners)->get() as $user) {
            $this->achievements->evaluate($user, new RewardSummary);
        }
    }
}
