import { Head } from '@inertiajs/react';
import { Lock, Sparkles } from 'lucide-react';
import { achievementIcon } from '@/lib/achievement-icons';
import { cn } from '@/lib/utils';
import { achievements as achievementsRoute } from '@/routes';

type Achievement = {
    key: string;
    name: string;
    description: string;
    icon: string;
    xpReward: number;
    unlocked: boolean;
    unlockedAt: string | null;
};

export default function AchievementsIndex({
    achievements,
    unlockedCount,
}: {
    achievements: Achievement[];
    unlockedCount: number;
}) {
    return (
        <>
            <Head title="Achievements" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Achievements
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {unlockedCount} of {achievements.length} unlocked
                    </p>
                </div>
                <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {achievements.map((achievement) => {
                        const Icon = achievement.unlocked
                            ? achievementIcon(achievement.icon)
                            : Lock;

                        return (
                            <li
                                key={achievement.key}
                                className={cn(
                                    'flex gap-4 rounded-2xl border p-5',
                                    achievement.unlocked
                                        ? 'border-xp/40 bg-xp/5'
                                        : 'border-border bg-card opacity-75',
                                )}
                            >
                                <span
                                    className={cn(
                                        'flex size-12 shrink-0 items-center justify-center rounded-xl',
                                        achievement.unlocked
                                            ? 'bg-xp/20 text-xp-foreground dark:text-xp'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    <Icon
                                        className="size-6"
                                        aria-hidden="true"
                                    />
                                </span>
                                <div className="min-w-0">
                                    <h2 className="font-semibold">
                                        {achievement.name}
                                    </h2>
                                    <p className="mt-0.5 text-sm text-muted-foreground">
                                        {achievement.description}
                                    </p>
                                    <p className="mt-2 flex items-center gap-1 text-xs text-muted-foreground">
                                        <Sparkles
                                            className="size-3"
                                            aria-hidden="true"
                                        />
                                        {achievement.xpReward} XP
                                        {achievement.unlockedAt &&
                                            ` · unlocked ${new Date(achievement.unlockedAt).toLocaleDateString()}`}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </>
    );
}

AchievementsIndex.layout = {
    breadcrumbs: [{ title: 'Achievements', href: achievementsRoute() }],
};
