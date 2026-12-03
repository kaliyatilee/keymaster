<?php

namespace App\Domain\Challenges;

use App\Models\Challenge;
use App\Models\TextPassage;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Makes sure today's daily challenge, this week's weekly challenge and this
 * month's monthly challenge exist. Runs hourly from the scheduler and
 * lazily when the challenges page is opened, and is safe to run at the
 * same time from several places (unique slugs).
 *
 * Periods follow UTC so everyone shares the same challenge.
 */
class ChallengeScheduler
{
    /** @var array<string, array{title: string, duration: int, accuracy: int, xp: int, difficulty: int}> */
    public const CATEGORIES = [
        'daily' => ['title' => 'Daily challenge', 'duration' => 60, 'accuracy' => 90, 'xp' => 25, 'difficulty' => 2],
        'weekly' => ['title' => 'Weekly challenge', 'duration' => 120, 'accuracy' => 92, 'xp' => 60, 'difficulty' => 3],
        'monthly' => ['title' => 'Monthly challenge', 'duration' => 120, 'accuracy' => 95, 'xp' => 150, 'difficulty' => 4],
    ];

    /**
     * @return list<Challenge> the current challenges, daily first
     */
    public function ensureCurrent(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now('UTC');

        return [
            $this->ensure('daily', 'daily-'.$now->format('Y-m-d'), $now->startOfDay(), $now->startOfDay()->addDay()),
            $this->ensure('weekly', 'weekly-'.$now->format('o-\WW'), $now->startOfWeek(), $now->startOfWeek()->addWeek()),
            $this->ensure('monthly', 'monthly-'.$now->format('Y-m'), $now->startOfMonth(), $now->startOfMonth()->addMonth()),
        ];
    }

    private function ensure(string $category, string $slug, CarbonImmutable $from, CarbonImmutable $until): Challenge
    {
        $existing = Challenge::query()->where('slug', $slug)->first();

        if ($existing !== null) {
            return $existing;
        }

        $settings = self::CATEGORIES[$category];
        $passage = $this->pickPassage($slug);

        $challenge = new Challenge;
        $challenge->forceFill([
            'slug' => $slug,
            'title' => $settings['title'].': '.($passage->title ?? 'Typing challenge'),
            'description' => sprintf(
                'Type for %d seconds. Qualify with at least %d%% accuracy. Everyone gets the same text.',
                $settings['duration'],
                $settings['accuracy'],
            ),
            'category' => $category,
            'difficulty' => $settings['difficulty'],
            'text_passage_id' => $passage->id,
            'duration_seconds' => $settings['duration'],
            'min_accuracy' => $settings['accuracy'],
            'xp_reward' => $settings['xp'],
            'active_from' => $from,
            'expires_at' => $until,
            'status' => 'active',
        ]);

        try {
            $challenge->save();
        } catch (UniqueConstraintViolationException) {
            return Challenge::query()->where('slug', $slug)->firstOrFail();
        }

        return $challenge;
    }

    /**
     * Rotates through the system passages in a stable way, so the same slug
     * always maps to the same passage.
     */
    private function pickPassage(string $slug): TextPassage
    {
        $ids = TextPassage::query()
            ->where('source', 'system')
            ->where('status', 'active')
            ->orderBy('id')
            ->pluck('id');

        if ($ids->isEmpty()) {
            throw new \RuntimeException('No system passages available for challenges. Run the CourseCatalogSeeder.');
        }

        return TextPassage::query()->whereKey((int) $ids[crc32($slug) % $ids->count()])->firstOrFail();
    }
}
