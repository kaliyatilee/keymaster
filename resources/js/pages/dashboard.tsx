import { Head, Link, usePage } from '@inertiajs/react';
import {
    Award,
    Flame,
    Gauge,
    Keyboard,
    Sparkles,
    Target,
    Timer,
} from 'lucide-react';
import { AdSlot } from '@/components/ads/ad-slot';
import { StatCard } from '@/components/dashboard/stat-card';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { formatTime } from '@/features/typing/ui/stats-bar';
import { achievementIcon } from '@/lib/achievement-icons';
import {
    achievements as achievementsRoute,
    dashboard,
    history,
    practice,
} from '@/routes';

type Props = {
    stats: {
        level: { number: number; name: string } | null;
        xp: number;
        xp_for_next_level: number | null;
        next_level_name: string | null;
        best_wpm: number;
        average_wpm: number | null;
        average_accuracy: number | null;
        attempts: number;
        lessons_completed: number;
        practice_minutes: number;
    };
    dailyGoalMinutes: number;
    todayMinutes: number;
    streak: { current: number; longest: number; practisedToday: boolean };
    achievements: {
        unlocked: number;
        total: number;
        recent: { name: string; icon: string; unlockedAt: string }[];
    };
    weeklyRank: number | null;
    dailyChallenge: {
        slug: string;
        title: string;
        durationSeconds: number;
        xpReward: number;
        qualified: boolean;
        url: string;
    } | null;
    recentAttempts: {
        id: number;
        label: string;
        netWpm: number;
        accuracy: number | null;
        elapsedMs: number;
        createdAt: string;
    }[];
    nextLesson: {
        title: string;
        course: string;
        url: string;
        estimatedMinutes: number;
    } | null;
};

function greeting(): string {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    return hour < 18 ? 'Good afternoon' : 'Good evening';
}

export default function Dashboard({
    stats,
    dailyGoalMinutes,
    todayMinutes,
    streak,
    achievements,
    weeklyRank,
    dailyChallenge,
    recentAttempts,
    nextLesson,
}: Props) {
    const { auth } = usePage().props;
    const hasPractised = stats.attempts > 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <section className="flex flex-col gap-6 rounded-2xl border border-border bg-gradient-to-br from-primary/10 via-card to-card p-6 md:flex-row md:items-center">
                    <div className="flex-1">
                        <p className="text-sm text-muted-foreground">
                            {greeting()},
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {auth.user.display_name}
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {hasPractised
                                ? 'Keep your streak going with a short session today.'
                                : 'Your first lesson takes about five minutes. Ready when you are.'}
                        </p>
                    </div>
                    <div className="w-full max-w-sm rounded-xl bg-card p-4 shadow-sm ring-1 ring-border">
                        <div className="flex items-center justify-between text-sm">
                            <span className="font-medium">
                                {stats.level
                                    ? `Level ${stats.level.number} · ${stats.level.name}`
                                    : 'Level 1'}
                            </span>
                            <span className="flex items-center gap-1 text-xp-foreground dark:text-xp">
                                <Sparkles
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                {stats.xp.toLocaleString()} XP
                            </span>
                        </div>
                        {stats.xp_for_next_level !== null && (
                            <>
                                <Progress
                                    className="mt-3"
                                    barClassName="bg-xp"
                                    value={stats.xp}
                                    max={stats.xp_for_next_level}
                                    label="Progress to next level"
                                />
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {(
                                        stats.xp_for_next_level - stats.xp
                                    ).toLocaleString()}{' '}
                                    XP to {stats.next_level_name}
                                </p>
                            </>
                        )}
                    </div>
                </section>

                <section
                    aria-label="Your statistics"
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <StatCard
                        icon={Flame}
                        tone="xp"
                        label="Current streak"
                        value={`${streak.current} ${streak.current === 1 ? 'day' : 'days'}`}
                        hint={
                            streak.practisedToday
                                ? 'Goal met today'
                                : streak.current > 0
                                  ? "Meet today's goal to keep it going"
                                  : `Longest: ${streak.longest} days`
                        }
                    />
                    <StatCard
                        icon={Gauge}
                        label="Best speed"
                        value={hasPractised ? `${stats.best_wpm} WPM` : '—'}
                    />
                    <StatCard
                        icon={Target}
                        tone="success"
                        label="Average accuracy"
                        value={
                            stats.average_accuracy !== null
                                ? `${stats.average_accuracy}%`
                                : '—'
                        }
                    />
                    <StatCard
                        icon={Timer}
                        label="Time practised"
                        value={`${stats.practice_minutes} min`}
                        hint={`${stats.lessons_completed} lessons completed`}
                    />
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card p-6 lg:col-span-2">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Keyboard
                                className="size-5 text-primary"
                                aria-hidden="true"
                            />
                            Recommended next
                        </h2>
                        {nextLesson ? (
                            <>
                                <p className="mt-2 text-lg font-medium">
                                    {nextLesson.title}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {nextLesson.course} · about{' '}
                                    {nextLesson.estimatedMinutes} minutes
                                </p>
                                <Button asChild className="mt-4">
                                    <Link href={nextLesson.url}>
                                        Start lesson
                                    </Link>
                                </Button>
                            </>
                        ) : (
                            <>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    You have passed every lesson. Keep your
                                    skills sharp with timed tests and drills.
                                </p>
                                <Button asChild className="mt-4">
                                    <Link href={practice()}>
                                        Go to practice
                                    </Link>
                                </Button>
                            </>
                        )}
                    </div>
                    <div className="rounded-2xl border border-border bg-card p-6">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Target
                                className="size-5 text-success"
                                aria-hidden="true"
                            />
                            Today's goal
                        </h2>
                        <p className="mt-2 text-3xl font-semibold tabular-nums">
                            {Math.min(todayMinutes, dailyGoalMinutes)} /{' '}
                            {dailyGoalMinutes} min
                        </p>
                        <Progress
                            className="mt-3"
                            barClassName="bg-success"
                            value={Math.min(todayMinutes, dailyGoalMinutes)}
                            max={dailyGoalMinutes}
                            label="Daily practice goal"
                        />
                        <p className="mt-2 text-xs text-muted-foreground">
                            {todayMinutes >= dailyGoalMinutes
                                ? 'Goal reached. Great work!'
                                : 'Counts minutes of typing today in your time zone.'}
                        </p>
                    </div>
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card lg:col-span-2">
                        <div className="flex items-center justify-between border-b border-border px-6 py-4">
                            <h2 className="font-semibold">Recent practice</h2>
                            <Link
                                href={history()}
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                See all
                            </Link>
                        </div>
                        {recentAttempts.length === 0 ? (
                            <p className="px-6 py-8 text-sm text-muted-foreground">
                                Your results will appear here after your first
                                session.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {recentAttempts.map((attempt) => (
                                    <li
                                        key={attempt.id}
                                        className="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"
                                    >
                                        <span className="font-medium">
                                            {attempt.label}
                                        </span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {attempt.netWpm} WPM ·{' '}
                                            {attempt.accuracy === null
                                                ? '—'
                                                : `${attempt.accuracy}%`}{' '}
                                            · {formatTime(attempt.elapsedMs)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                    <div className="space-y-4">
                        {dailyChallenge && (
                            <div className="rounded-2xl border border-primary/30 bg-primary/5 p-6">
                                <h2 className="flex items-center gap-2 font-semibold">
                                    <Flame
                                        className="size-5 text-xp"
                                        aria-hidden="true"
                                    />
                                    Today's challenge
                                </h2>
                                <p className="mt-2 text-sm">
                                    {dailyChallenge.title}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {dailyChallenge.durationSeconds} seconds ·{' '}
                                    {dailyChallenge.xpReward} XP
                                    {weeklyRank !== null &&
                                        ` · You are #${weeklyRank} this week`}
                                </p>
                                <Button
                                    asChild
                                    size="sm"
                                    className="mt-3"
                                    variant={
                                        dailyChallenge.qualified
                                            ? 'outline'
                                            : 'default'
                                    }
                                >
                                    <Link href={dailyChallenge.url}>
                                        {dailyChallenge.qualified
                                            ? 'Improve your score'
                                            : 'Take the challenge'}
                                    </Link>
                                </Button>
                            </div>
                        )}
                        <div className="rounded-2xl border border-border bg-card p-6">
                            <div className="flex items-center justify-between">
                                <h2 className="flex items-center gap-2 font-semibold">
                                    <Award
                                        className="size-5 text-xp"
                                        aria-hidden="true"
                                    />
                                    Achievements
                                </h2>
                                <Link
                                    href={achievementsRoute()}
                                    className="text-sm font-medium text-primary hover:underline"
                                >
                                    {achievements.unlocked}/{achievements.total}
                                </Link>
                            </div>
                            {achievements.recent.length === 0 ? (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    Pass your first lesson to unlock your first
                                    badge.
                                </p>
                            ) : (
                                <ul className="mt-3 space-y-2">
                                    {achievements.recent.map((a) => {
                                        const Icon = achievementIcon(a.icon);

                                        return (
                                            <li
                                                key={a.name}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <Icon
                                                    className="size-4 text-xp"
                                                    aria-hidden="true"
                                                />
                                                {a.name}
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </div>
                    </div>
                </section>
                <AdSlot className="mt-2" />
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
