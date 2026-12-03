<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Leaderboard;
use App\Models\XpRule;
use Illuminate\Database\Seeder;

/**
 * XP rules, achievements and leaderboards (reference data, all
 * environments). Idempotent; admins can tune values later (Phase 6).
 */
class GamificationSeeder extends Seeder
{
    /** @var list<array{string, string, int, int|null}> key, description, xp, daily cap */
    private const XP_RULES = [
        ['practice_completed', 'Completed a practice drill or typing test (15 s+)', 5, 100],
        ['lesson_first_pass', 'Passed a lesson for the first time (uses the lesson\'s own XP)', 10, null],
        ['lesson_replay', 'Completed a lesson already passed', 2, 20],
        ['daily_goal_met', 'Met the daily practice goal', 15, null],
        ['challenge_completed', 'Qualified in a challenge (uses the challenge\'s own XP)', 25, null],
        ['streak_3', 'Reached a 3-day streak', 20, null],
        ['streak_7', 'Reached a 7-day streak', 50, null],
        ['streak_14', 'Reached a 14-day streak', 100, null],
        ['streak_30', 'Reached a 30-day streak', 250, null],
        ['achievement_unlocked', 'Unlocked an achievement (uses the achievement\'s own XP)', 0, null],
    ];

    /** @var list<array{string, string, string, string, array<string, mixed>, int, bool}> */
    private const ACHIEVEMENTS = [
        ['first_lesson', 'First Lesson', 'Pass your first lesson.', 'graduation-cap', ['type' => 'lessons_passed', 'count' => 1], 10, true],
        ['first_10_wpm', 'First 10 WPM', 'Reach 10 WPM with at least 80% accuracy.', 'gauge', ['type' => 'net_wpm_reached', 'wpm' => 10, 'min_accuracy' => 80], 10, true],
        ['first_20_wpm', 'First 20 WPM', 'Reach 20 WPM with at least 80% accuracy.', 'gauge', ['type' => 'net_wpm_reached', 'wpm' => 20, 'min_accuracy' => 80], 20, true],
        ['first_30_wpm', 'First 30 WPM', 'Reach 30 WPM with at least 85% accuracy.', 'gauge', ['type' => 'net_wpm_reached', 'wpm' => 30, 'min_accuracy' => 85], 30, true],
        ['first_40_wpm', 'First 40 WPM', 'Reach 40 WPM with at least 90% accuracy.', 'zap', ['type' => 'net_wpm_reached', 'wpm' => 40, 'min_accuracy' => 90], 40, true],
        ['first_60_wpm', 'First 60 WPM', 'Reach 60 WPM with at least 92% accuracy.', 'zap', ['type' => 'net_wpm_reached', 'wpm' => 60, 'min_accuracy' => 92], 75, true],
        ['accuracy_95', '95% Accuracy', 'Finish at least 100 characters with 95% accuracy or better.', 'target', ['type' => 'accuracy_reached', 'accuracy' => 95, 'min_chars' => 100], 20, true],
        ['perfect_lesson', 'Perfect Lesson', 'Pass a lesson without a single mistake.', 'sparkles', ['type' => 'perfect_lesson'], 25, true],
        ['three_day_streak', 'Three-Day Streak', 'Meet your daily goal three days in a row.', 'flame', ['type' => 'streak_reached', 'days' => 3], 15, true],
        ['seven_day_streak', 'Seven-Day Streak', 'Meet your daily goal seven days in a row.', 'flame', ['type' => 'streak_reached', 'days' => 7], 50, true],
        ['first_challenge', 'Challenger', 'Qualify in your first challenge.', 'swords', ['type' => 'challenges_qualified', 'count' => 1], 15, true],
        ['hundred_lessons', '100 Lessons Completed', 'Complete 100 lessons (repeats count).', 'trophy', ['type' => 'lesson_completions', 'count' => 100], 200, true],
        ['competition_winner', 'Competition Winner', 'Win a class competition.', 'crown', ['type' => 'competition_rank', 'rank' => 1, 'min_participants' => 3], 100, true],
    ];

    public function run(): void
    {
        foreach (self::XP_RULES as [$key, $description, $xp, $cap]) {
            XpRule::query()->updateOrCreate(['key' => $key], [
                'description' => $description,
                'xp_amount' => $xp,
                'daily_cap' => $cap,
                'is_active' => true,
            ]);
        }

        foreach (self::ACHIEVEMENTS as $order => [$key, $name, $description, $icon, $criteria, $xp, $active]) {
            Achievement::query()->updateOrCreate(['key' => $key], [
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'criteria' => $criteria,
                'xp_reward' => $xp,
                'is_active' => $active,
                'sort_order' => $order + 1,
            ]);
        }

        $boards = [
            ['global_daily', 'Today', 'global', 'daily'],
            ['global_weekly', 'This week', 'global', 'weekly'],
            ['global_monthly', 'This month', 'global', 'monthly'],
            ['global_all_time', 'All time', 'global', 'all_time'],
            ['challenge', 'Challenge', 'challenge', 'none'],
            ['class_weekly', 'Class this week', 'class', 'weekly'],
        ];

        foreach ($boards as $order => [$key, $title, $scope, $period]) {
            Leaderboard::query()->updateOrCreate(['key' => $key], [
                'title' => $title,
                'scope' => $scope,
                'period' => $period,
                'metric' => 'net_wpm',
                'min_accuracy' => 90,
                // Only standardised, timed attempts are ranked: practice and
                // lesson texts differ in difficulty, so they are not comparable.
                'eligible_contexts' => match ($scope) {
                    'challenge' => ['challenge'],
                    'class' => ['test', 'challenge', 'competition'],
                    default => ['test', 'challenge'],
                },
                'is_active' => true,
                'sort_order' => $order + 1,
            ]);
        }
    }
}
