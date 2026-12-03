import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Clock, Flame, Sparkles, Users } from 'lucide-react';
import type { ChallengeSummary } from './types';
import { timeLeft } from './types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { challenges } from '@/routes';
import { show } from '@/routes/challenges';

const categoryLabel: Record<ChallengeSummary['category'], string> = {
    daily: 'Daily',
    weekly: 'Weekly',
    monthly: 'Monthly',
};

export default function ChallengesIndex({
    current,
    past,
}: {
    current: ChallengeSummary[];
    past: ChallengeSummary[];
}) {
    return (
        <>
            <Head title="Challenges" />
            <div className="flex flex-1 flex-col gap-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Challenges
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        Everyone types the same text under the same rules. Try
                        as often as you like; your best result counts.
                    </p>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    {current.map((challenge) => (
                        <article
                            key={challenge.slug}
                            className="flex flex-col rounded-2xl border border-border bg-card p-6"
                        >
                            <div className="flex items-center justify-between">
                                <Badge variant="secondary" className="gap-1">
                                    <Flame
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {categoryLabel[challenge.category]}
                                </Badge>
                                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                    <Clock
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {timeLeft(challenge.expiresAt)}
                                </span>
                            </div>
                            <h2 className="mt-3 font-semibold">
                                {challenge.title}
                            </h2>
                            <p className="mt-1 flex-1 text-sm text-muted-foreground">
                                {challenge.description}
                            </p>
                            <dl className="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                                <div className="rounded-lg bg-muted/60 p-2">
                                    <dt className="text-muted-foreground">
                                        Reward
                                    </dt>
                                    <dd className="flex items-center justify-center gap-1 font-semibold">
                                        <Sparkles
                                            className="size-3 text-xp"
                                            aria-hidden="true"
                                        />
                                        {challenge.xpReward} XP
                                    </dd>
                                </div>
                                <div className="rounded-lg bg-muted/60 p-2">
                                    <dt className="text-muted-foreground">
                                        Your best
                                    </dt>
                                    <dd className="font-semibold">
                                        {challenge.bestWpm !== null
                                            ? `${challenge.bestWpm} WPM`
                                            : '—'}
                                    </dd>
                                </div>
                                <div className="rounded-lg bg-muted/60 p-2">
                                    <dt className="text-muted-foreground">
                                        Rank
                                    </dt>
                                    <dd className="font-semibold">
                                        {challenge.rank !== null
                                            ? `#${challenge.rank}`
                                            : '—'}
                                    </dd>
                                </div>
                            </dl>
                            <div className="mt-4 flex items-center justify-between gap-3">
                                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                    <Users
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {challenge.participants} qualified
                                </span>
                                <Button
                                    asChild
                                    size="sm"
                                    variant={
                                        challenge.qualified
                                            ? 'outline'
                                            : 'default'
                                    }
                                >
                                    <Link href={show(challenge.slug)}>
                                        {challenge.qualified
                                            ? 'Improve your score'
                                            : 'Take the challenge'}
                                    </Link>
                                </Button>
                            </div>
                            {challenge.qualified && (
                                <p className="mt-3 flex items-center gap-1 text-xs text-success">
                                    <CheckCircle2
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />{' '}
                                    Qualified
                                </p>
                            )}
                        </article>
                    ))}
                </div>

                {past.length > 0 && (
                    <section aria-labelledby="past-heading">
                        <h2 id="past-heading" className="font-semibold">
                            Recent challenges
                        </h2>
                        <ul className="mt-3 divide-y divide-border rounded-2xl border border-border bg-card">
                            {past.map((challenge) => (
                                <li
                                    key={challenge.slug}
                                    className="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm"
                                >
                                    <Link
                                        href={show(challenge.slug)}
                                        className="font-medium hover:underline"
                                    >
                                        {challenge.title}
                                    </Link>
                                    <span className="text-muted-foreground">
                                        {challenge.bestWpm !== null
                                            ? `Your best ${challenge.bestWpm} WPM`
                                            : 'Not taken'}
                                        {challenge.rank !== null &&
                                            ` · #${challenge.rank} of ${challenge.participants}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

ChallengesIndex.layout = {
    breadcrumbs: [{ title: 'Challenges', href: challenges() }],
};
