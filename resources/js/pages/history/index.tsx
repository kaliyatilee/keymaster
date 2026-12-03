import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { formatTime } from '@/features/typing/ui/stats-bar';
import { history, practice } from '@/routes';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    label: string;
    netWpm: number;
    accuracy: number | null;
    elapsedMs: number;
    completed: boolean;
    validationStatus: 'valid' | 'flagged' | 'rejected';
    createdAt: string;
};

function pageLabel(label: string): string {
    return label.replace('&laquo;', '«').replace('&raquo;', '»');
}

export default function HistoryIndex({
    attempts,
}: {
    attempts: Paginated<Row>;
}) {
    return (
        <>
            <Head title="History" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Your history
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Every saved attempt, newest first. Numbers are verified
                        by the server.
                    </p>
                </div>

                {attempts.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border p-10 text-center">
                        <p className="text-muted-foreground">
                            No attempts yet.
                        </p>
                        <Link
                            href={practice()}
                            className="mt-3 inline-block font-medium text-primary hover:underline"
                        >
                            Start practising
                        </Link>
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/50 text-xs text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        When
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Activity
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
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Time
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {attempts.data.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {new Date(
                                                row.createdAt,
                                            ).toLocaleString()}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {row.label}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {row.netWpm}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {row.accuracy === null
                                                ? '—'
                                                : `${row.accuracy}%`}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {formatTime(row.elapsedMs)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.validationStatus ===
                                            'flagged' ? (
                                                <Badge variant="outline">
                                                    Under review
                                                </Badge>
                                            ) : row.completed ? (
                                                <Badge variant="secondary">
                                                    Completed
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Stopped early
                                                </Badge>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {attempts.last_page > 1 && (
                    <nav
                        aria-label="Pagination"
                        className="flex flex-wrap gap-1"
                    >
                        {attempts.links.map((link, i) =>
                            link.url ? (
                                <Link
                                    key={i}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-md px-3 py-1.5 text-sm ${link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-accent'}`}
                                >
                                    {pageLabel(link.label)}
                                </Link>
                            ) : (
                                <span
                                    key={i}
                                    className="px-3 py-1.5 text-sm text-muted-foreground"
                                >
                                    {pageLabel(link.label)}
                                </span>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

HistoryIndex.layout = {
    breadcrumbs: [{ title: 'History', href: history() }],
};
