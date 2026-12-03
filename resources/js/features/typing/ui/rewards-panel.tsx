import { Flame, Sparkles, Trophy } from 'lucide-react';
import type { Rewards } from './types';
import { achievementIcon } from '@/lib/achievement-icons';

/**
 * XP, level-ups, achievements, streak and rank earned by one attempt.
 */
export function RewardsPanel({ rewards }: { rewards: Rewards }) {
    const hasAnything =
        rewards.totalXp > 0 ||
        rewards.achievements.length > 0 ||
        rewards.streak !== null ||
        rewards.leaderboard !== null;

    if (!hasAnything) {
        return null;
    }

    return (
        <div className="space-y-3 rounded-2xl border border-xp/40 bg-xp/5 p-5">
            {rewards.levelUp && (
                <p className="text-lg font-semibold">
                    Level up! You reached level {rewards.levelUp.number}:{' '}
                    {rewards.levelUp.name}
                </p>
            )}

            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                {rewards.totalXp > 0 && (
                    <span className="flex items-center gap-1.5 font-semibold text-xp-foreground dark:text-xp">
                        <Sparkles className="size-4" aria-hidden="true" />+
                        {rewards.totalXp} XP
                    </span>
                )}
                {rewards.streak && (
                    <span className="flex items-center gap-1.5">
                        <Flame className="size-4 text-xp" aria-hidden="true" />
                        {rewards.streak.current}-day streak
                        {rewards.dailyGoalMet && ' · daily goal met'}
                    </span>
                )}
                {rewards.leaderboard && (
                    <span className="flex items-center gap-1.5">
                        <Trophy
                            className="size-4 text-primary"
                            aria-hidden="true"
                        />
                        #{rewards.leaderboard.rank}{' '}
                        {rewards.leaderboard.board.toLowerCase()}
                    </span>
                )}
            </div>

            {rewards.xp.length > 1 && (
                <ul className="space-y-0.5 text-xs text-muted-foreground">
                    {rewards.xp.map((item) => (
                        <li key={item.key + item.label}>
                            +{item.amount} XP · {item.label}
                        </li>
                    ))}
                </ul>
            )}

            {rewards.achievements.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {rewards.achievements.map((achievement) => {
                        const Icon = achievementIcon(achievement.icon);

                        return (
                            <li
                                key={achievement.key}
                                className="flex items-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-sm"
                            >
                                <Icon
                                    className="size-5 text-xp"
                                    aria-hidden="true"
                                />
                                <span>
                                    <span className="block font-medium">
                                        Unlocked: {achievement.name}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {achievement.description}
                                    </span>
                                </span>
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
