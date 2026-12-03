import { Head, Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import type { ChallengeSummary } from './types';
import { timeLeft } from './types';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { challenges } from '@/routes';

type Leader = {
    rank: number;
    userId: number;
    username: string;
    level: number | null;
    score: number;
    accuracy: number;
};

export default function ChallengeShow({
    challenge,
    leaders,
    request,
}: {
    challenge: ChallengeSummary;
    leaders: Leader[];
    request: SessionRequest;
}) {
    return (
        <>
            <Head title={challenge.title} />
            <div className="mx-auto grid w-full max-w-6xl flex-1 gap-6 p-4 md:p-6 lg:grid-cols-[1fr_18rem]">
                <div className="flex min-w-0 flex-col gap-6">
                    <div>
                        <Link
                            href={challenges()}
                            className="text-sm text-muted-foreground hover:text-foreground"
                        >
                            ← All challenges
                        </Link>
                        <h1 className="mt-2 text-2xl font-semibold tracking-tight">
                            {challenge.title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {timeLeft(challenge.expiresAt)}
                        </p>
                    </div>

                    <div className="flex gap-3 rounded-2xl border border-border bg-muted/40 p-4 text-sm">
                        <Info
                            className="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <p>
                            {challenge.durationSeconds} seconds. Finish with at
                            least {challenge.minAccuracy}% accuracy to qualify
                            and earn {challenge.xpReward} XP (once). Your best
                            qualifying result goes on the challenge leaderboard.
                        </p>
                    </div>

                    {challenge.open ? (
                        <TypingSession
                            key={challenge.slug}
                            mode="saved"
                            request={request}
                        />
                    ) : (
                        <p className="rounded-2xl border border-dashed border-border p-8 text-center text-muted-foreground">
                            This challenge has closed. Check the current
                            challenges for a new one.
                        </p>
                    )}
                </div>

                <aside
                    aria-labelledby="leaders-heading"
                    className="h-fit rounded-2xl border border-border bg-card"
                >
                    <h2
                        id="leaders-heading"
                        className="border-b border-border px-5 py-3 font-semibold"
                    >
                        Top 10
                    </h2>
                    {leaders.length === 0 ? (
                        <p className="px-5 py-6 text-sm text-muted-foreground">
                            No qualifying results yet. Be the first!
                        </p>
                    ) : (
                        <ol className="divide-y divide-border text-sm">
                            {leaders.map((row) => (
                                <li
                                    key={row.userId}
                                    className="flex items-center justify-between gap-2 px-5 py-2.5"
                                >
                                    <span className="flex min-w-0 items-center gap-2">
                                        <span className="w-6 text-right font-semibold tabular-nums">
                                            {row.rank}
                                        </span>
                                        <span className="truncate">
                                            {row.username}
                                        </span>
                                    </span>
                                    <span className="tabular-nums">
                                        {row.score} WPM
                                    </span>
                                </li>
                            ))}
                        </ol>
                    )}
                    {challenge.rank !== null && (
                        <p className="border-t border-border px-5 py-3 text-sm">
                            Your rank:{' '}
                            <span className="font-semibold">
                                #{challenge.rank}
                            </span>
                        </p>
                    )}
                </aside>
            </div>
        </>
    );
}

ChallengeShow.layout = {
    breadcrumbs: [{ title: 'Challenges', href: challenges() }],
};
