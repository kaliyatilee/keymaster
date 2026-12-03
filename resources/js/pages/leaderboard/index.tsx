import { Head, Link } from '@inertiajs/react';
import { EyeOff, Trophy } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { leaderboard } from '@/routes/pages';

type Row = {
    rank: number;
    userId: number;
    username: string;
    level: number | null;
    score: number;
    accuracy: number;
};

type Props = {
    period: string;
    periods: { key: string; title: string }[];
    board: { rows: Row[]; total: number; page: number; lastPage: number };
    me: { userId: number; rank: number | null; visible: boolean } | null;
    minAccuracy: number;
};

const medal = ['text-xp', 'text-muted-foreground', 'text-orange-600'];

export default function LeaderboardIndex({
    period,
    periods,
    board,
    me,
    minAccuracy,
}: Props) {
    return (
        <PublicLayout>
            <Head title="Leaderboard">
                <meta
                    name="description"
                    content="The fastest verified typists on TypingLeague today, this week, this month and of all time."
                />
            </Head>
            <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <h1 className="flex items-center gap-2 text-3xl font-semibold tracking-tight">
                    <Trophy className="size-7 text-xp" aria-hidden="true" />
                    Leaderboard
                </h1>
                <p className="mt-2 text-muted-foreground">
                    Best verified timed-test and challenge results with at least{' '}
                    {minAccuracy}% accuracy. Ties go to the higher accuracy,
                    then to whoever got there first.
                </p>

                <nav
                    aria-label="Period"
                    className="mt-6 flex flex-wrap gap-1 rounded-xl bg-muted p-1"
                >
                    {periods.map((p) => (
                        <Link
                            key={p.key}
                            href={leaderboard({ query: { period: p.key } })}
                            preserveScroll
                            aria-current={p.key === period ? 'page' : undefined}
                            className={cn(
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                                p.key === period
                                    ? 'bg-background shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {p.title}
                        </Link>
                    ))}
                </nav>

                {me && (
                    <div className="mt-4 rounded-xl border border-border bg-card px-4 py-3 text-sm">
                        {!me.visible ? (
                            <span className="flex items-center gap-2 text-muted-foreground">
                                <EyeOff className="size-4" aria-hidden="true" />
                                You are hidden from public leaderboards.{' '}
                                <Link
                                    href={editProfile()}
                                    className="text-foreground underline underline-offset-4"
                                >
                                    Change this in your profile
                                </Link>
                            </span>
                        ) : me.rank !== null ? (
                            <span>
                                Your position:{' '}
                                <span className="font-semibold">
                                    #{me.rank}
                                </span>
                            </span>
                        ) : (
                            <span className="text-muted-foreground">
                                Take a timed test or a challenge to appear here.
                            </span>
                        )}
                    </div>
                )}

                <div className="mt-6 overflow-hidden rounded-2xl border border-border bg-card">
                    {board.rows.length === 0 ? (
                        <p className="px-6 py-12 text-center text-muted-foreground">
                            No results yet for this period.
                        </p>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/50 text-xs text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        scope="col"
                                        className="w-16 px-4 py-3 font-medium"
                                    >
                                        Rank
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Typist
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        WPM
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Accuracy
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {board.rows.map((row) => (
                                    <tr
                                        key={row.userId}
                                        className={cn(
                                            me?.userId === row.userId &&
                                                'bg-primary/5',
                                        )}
                                    >
                                        <td
                                            className={cn(
                                                'px-4 py-3 font-semibold tabular-nums',
                                                medal[row.rank - 1],
                                            )}
                                        >
                                            {row.rank}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className="font-medium">
                                                {row.username}
                                            </span>
                                            {row.level !== null && (
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    Level {row.level}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right font-semibold tabular-nums">
                                            {row.score}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {row.accuracy}%
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {board.lastPage > 1 && (
                    <nav
                        aria-label="Pagination"
                        className="mt-4 flex items-center justify-between text-sm"
                    >
                        {board.page > 1 ? (
                            <Link
                                href={leaderboard({
                                    query: { period, page: board.page - 1 },
                                })}
                                preserveScroll
                                className="font-medium text-primary hover:underline"
                            >
                                ← Previous
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-muted-foreground">
                            Page {board.page} of {board.lastPage}
                        </span>
                        {board.page < board.lastPage ? (
                            <Link
                                href={leaderboard({
                                    query: { period, page: board.page + 1 },
                                })}
                                preserveScroll
                                className="font-medium text-primary hover:underline"
                            >
                                Next →
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </section>
        </PublicLayout>
    );
}
