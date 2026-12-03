import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    flagLabels,
    formatDateTime,
    formatNumber,
    phaseLabels,
    relativeTime,
    submissionLabel,
} from './format';
import type {
    AssignmentSummary,
    CompetitionPhase,
    LeaderRow,
    Standing,
    StudentAnalytics,
} from './types';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export function PageHeader({
    title,
    description,
    back,
    actions,
}: {
    title: string;
    description?: ReactNode;
    back?: { href: string; label: string };
    actions?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                {back && (
                    <Link
                        href={back.href}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← {back.label}
                    </Link>
                )}
                <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <div className="mt-1 text-sm text-muted-foreground">
                        {description}
                    </div>
                )}
            </div>
            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
    );
}

export function Panel({
    title,
    action,
    children,
    className,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    const id = `panel-${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;

    return (
        <section
            aria-labelledby={id}
            className={cn(
                'rounded-2xl border border-border bg-card',
                className,
            )}
        >
            <div className="flex items-center justify-between gap-2 border-b border-border px-5 py-3">
                <h2 id={id} className="font-semibold">
                    {title}
                </h2>
                {action}
            </div>
            {children}
        </section>
    );
}

export function EmptyState({ children }: { children: ReactNode }) {
    return (
        <p className="px-5 py-8 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}

export function PhaseBadge({ phase }: { phase: CompetitionPhase }) {
    return (
        <Badge
            variant={
                phase === 'live'
                    ? 'default'
                    : phase === 'cancelled'
                      ? 'destructive'
                      : 'secondary'
            }
        >
            {phaseLabels[phase]}
        </Badge>
    );
}

export function SubmissionBadge({
    submission,
}: {
    submission: AssignmentSummary['submission'];
}) {
    const met =
        submission?.status === 'met_target' || submission?.status === 'late';

    return (
        <Badge variant={met ? 'default' : 'outline'}>
            {submissionLabel(submission)}
        </Badge>
    );
}

export function FlagBadges({ flags }: { flags: StudentAnalytics['flags'] }) {
    if (flags.length === 0) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <span className="flex flex-wrap gap-1">
            {flags.map((flag) => (
                <Badge key={flag} variant="outline">
                    {flagLabels[flag]}
                </Badge>
            ))}
        </span>
    );
}

export function ClassLeaderboard({
    rows,
    highlightUserId,
}: {
    rows: LeaderRow[];
    highlightUserId?: number;
}) {
    if (rows.length === 0) {
        return (
            <EmptyState>
                No results this week yet. Timed tests, challenges and class
                competitions with at least 90% accuracy count.
            </EmptyState>
        );
    }

    return (
        <ol className="divide-y divide-border text-sm">
            {rows.map((row) => (
                <li
                    key={row.userId}
                    className={cn(
                        'flex items-center justify-between gap-2 px-5 py-2.5',
                        row.userId === highlightUserId && 'bg-primary/5',
                    )}
                >
                    <span className="flex min-w-0 items-center gap-2">
                        <span className="w-6 text-right font-semibold tabular-nums">
                            {row.rank}
                        </span>
                        <span className="truncate">
                            {row.displayName ?? row.username}
                        </span>
                    </span>
                    <span className="tabular-nums">{row.score} WPM</span>
                </li>
            ))}
        </ol>
    );
}

export function StandingsTable({
    standings,
    highlightUserId,
}: {
    standings: Standing[];
    highlightUserId?: number;
}) {
    if (standings.length === 0) {
        return <EmptyState>No one has taken part yet.</EmptyState>;
    }

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead className="text-left text-muted-foreground">
                    <tr className="border-b border-border">
                        <th scope="col" className="px-5 py-2 font-medium">
                            Rank
                        </th>
                        <th scope="col" className="px-5 py-2 font-medium">
                            Student
                        </th>
                        <th
                            scope="col"
                            className="px-5 py-2 text-right font-medium"
                        >
                            Best net WPM
                        </th>
                        <th
                            scope="col"
                            className="px-5 py-2 text-right font-medium"
                        >
                            Accuracy
                        </th>
                        <th
                            scope="col"
                            className="px-5 py-2 text-right font-medium"
                        >
                            Attempts
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-border">
                    {standings.map((row) => (
                        <tr
                            key={row.userId}
                            className={cn(
                                row.userId === highlightUserId &&
                                    'bg-primary/5',
                            )}
                        >
                            <td className="px-5 py-2.5 font-semibold tabular-nums">
                                {row.rank ?? '—'}
                            </td>
                            <td className="px-5 py-2.5">{row.name}</td>
                            <td className="px-5 py-2.5 text-right tabular-nums">
                                {formatNumber(row.score)}
                            </td>
                            <td className="px-5 py-2.5 text-right tabular-nums">
                                {formatNumber(row.accuracy, '%')}
                            </td>
                            <td className="px-5 py-2.5 text-right tabular-nums">
                                {row.attempts}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function AssignmentRules({
    assignment,
}: {
    assignment: AssignmentSummary;
}) {
    return (
        <dl className="grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
            <div>
                <dt className="text-muted-foreground">Target speed</dt>
                <dd className="font-medium">
                    {assignment.targetWpm > 0
                        ? `${assignment.targetWpm} net WPM`
                        : 'Any speed'}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Minimum accuracy</dt>
                <dd className="font-medium">{assignment.minAccuracy}%</dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Time limit</dt>
                <dd className="font-medium">
                    {assignment.timeLimitSeconds
                        ? `${assignment.timeLimitSeconds} seconds`
                        : 'None'}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Attempts</dt>
                <dd className="font-medium">
                    {assignment.maxAttempts ?? 'Unlimited'}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Opens</dt>
                <dd className="font-medium">
                    {formatDateTime(assignment.opensAt)}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Due</dt>
                <dd className="font-medium">
                    {formatDateTime(assignment.dueAt)}{' '}
                    <span className="font-normal text-muted-foreground">
                        ({relativeTime(assignment.dueAt)})
                    </span>
                </dd>
            </div>
        </dl>
    );
}
