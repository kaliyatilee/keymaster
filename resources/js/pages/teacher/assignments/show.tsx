import { Form, Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import {
    AssignmentRules,
    EmptyState,
    PageHeader,
    Panel,
    SubmissionBadge,
} from '@/features/classrooms/components';
import { formatDateTime, formatNumber } from '@/features/classrooms/format';
import type {
    AssignmentSummary,
    Submission,
} from '@/features/classrooms/types';
import { assignments, dashboard } from '@/routes/teacher';
import { report, status } from '@/routes/teacher/assignments';

type Row = {
    userId: number;
    name: string;
    username: string;
    status: Submission['status'] | 'not_started';
    attempts: number;
    bestWpm: number | null;
    bestAccuracy: number | null;
    metTargetAt: string | null;
    lastSubmittedAt: string | null;
};

export default function TeacherAssignmentShow({
    assignment,
    submissions,
    completion,
}: {
    assignment: AssignmentSummary;
    submissions: Row[];
    completion: { met: number; total: number };
}) {
    const percent =
        completion.total > 0
            ? Math.round((completion.met / completion.total) * 100)
            : 0;

    return (
        <>
            <Head title={assignment.title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={assignment.title}
                    back={{ href: assignments().url, label: 'Assignments' }}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            {assignment.className} · {assignment.content}
                            <Badge
                                variant={
                                    assignment.status === 'published'
                                        ? 'default'
                                        : 'secondary'
                                }
                                className="capitalize"
                            >
                                {assignment.status}
                            </Badge>
                        </span>
                    }
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <a href={report(assignment.id).url}>
                                    <Download aria-hidden="true" /> CSV
                                </a>
                            </Button>
                            {assignment.status === 'draft' && (
                                <Form
                                    {...status.form(assignment.id)}
                                    transform={() => ({ status: 'published' })}
                                >
                                    <Button type="submit">Publish</Button>
                                </Form>
                            )}
                            {assignment.status === 'published' && (
                                <Form
                                    {...status.form(assignment.id)}
                                    transform={() => ({ status: 'closed' })}
                                    onBefore={() =>
                                        window.confirm(
                                            'Close this assignment? Students will no longer be able to attempt it.',
                                        )
                                    }
                                >
                                    <Button type="submit" variant="outline">
                                        Close
                                    </Button>
                                </Form>
                            )}
                        </>
                    }
                />

                <div className="rounded-2xl border border-border bg-card p-5">
                    {assignment.instructions && (
                        <p className="mb-4 text-sm whitespace-pre-line">
                            {assignment.instructions}
                        </p>
                    )}
                    <AssignmentRules assignment={assignment} />
                    <div className="mt-5">
                        <div className="mb-1 flex justify-between text-sm">
                            <span>Target met</span>
                            <span className="tabular-nums">
                                {completion.met} of {completion.total} (
                                {percent}%)
                            </span>
                        </div>
                        <Progress
                            value={percent}
                            label="Students who met the target"
                        />
                    </div>
                </div>

                <Panel title="Students">
                    {submissions.length === 0 ? (
                        <EmptyState>This class has no students yet.</EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr className="border-b border-border">
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Student
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Status
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Attempts
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Best WPM
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Accuracy
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Last attempt
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {submissions.map((row) => (
                                        <tr key={row.userId}>
                                            <td className="px-5 py-2.5">
                                                {row.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    @{row.username}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <SubmissionBadge
                                                    submission={
                                                        row.status ===
                                                        'not_started'
                                                            ? null
                                                            : {
                                                                  status: row.status,
                                                                  attempts:
                                                                      row.attempts,
                                                                  bestWpm:
                                                                      row.bestWpm,
                                                                  bestAccuracy:
                                                                      row.bestAccuracy,
                                                                  metTargetAt:
                                                                      row.metTargetAt,
                                                              }
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {row.attempts}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(row.bestWpm)}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(
                                                    row.bestAccuracy,
                                                    '%',
                                                )}
                                            </td>
                                            <td className="px-5 py-2.5 whitespace-nowrap">
                                                {formatDateTime(
                                                    row.lastSubmittedAt,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Panel>
            </div>
        </>
    );
}

TeacherAssignmentShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Assignments', href: assignments() },
    ],
};
