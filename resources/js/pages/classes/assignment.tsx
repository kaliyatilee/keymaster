import { Head } from '@inertiajs/react';
import { Info } from 'lucide-react';
import {
    AssignmentRules,
    PageHeader,
    SubmissionBadge,
} from '@/features/classrooms/components';
import { formatNumber } from '@/features/classrooms/format';
import type {
    AssignmentSummary,
    Submission,
} from '@/features/classrooms/types';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { classes } from '@/routes';
import { show as classShow } from '@/routes/classes';

export default function AssignmentPage({
    assignment,
    submission,
    attemptsLeft,
    request,
}: {
    assignment: AssignmentSummary;
    submission: Submission | null;
    attemptsLeft: number | null;
    attemptsUsed: number;
    request: SessionRequest;
}) {
    const canAttempt =
        assignment.open && (attemptsLeft === null || attemptsLeft > 0);
    const late =
        assignment.open && new Date(assignment.dueAt).getTime() < Date.now();

    return (
        <>
            <Head title={assignment.title} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={assignment.title}
                    back={{
                        href: classShow(assignment.classId).url,
                        label: assignment.className,
                    }}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            {assignment.content}
                            <SubmissionBadge submission={submission} />
                        </span>
                    }
                />

                <div className="rounded-2xl border border-border bg-card p-5">
                    {assignment.instructions && (
                        <p className="mb-4 text-sm whitespace-pre-line">
                            {assignment.instructions}
                        </p>
                    )}
                    <AssignmentRules assignment={assignment} />
                    {submission && (
                        <p className="mt-4 text-sm text-muted-foreground">
                            Your best so far:{' '}
                            <span className="font-medium text-foreground">
                                {formatNumber(submission.bestWpm)} WPM at{' '}
                                {formatNumber(submission.bestAccuracy, '%')}
                            </span>{' '}
                            from {submission.attempts}{' '}
                            {submission.attempts === 1 ? 'attempt' : 'attempts'}
                            .
                        </p>
                    )}
                </div>

                {late && (
                    <div className="flex gap-3 rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm">
                        <Info
                            className="mt-0.5 size-4 shrink-0 text-amber-600"
                            aria-hidden="true"
                        />
                        <p>
                            This assignment is past its due date. You can still
                            try it, but it will be marked as late.
                        </p>
                    </div>
                )}

                {canAttempt ? (
                    <>
                        {attemptsLeft !== null && (
                            <p className="text-sm text-muted-foreground">
                                {attemptsLeft}{' '}
                                {attemptsLeft === 1 ? 'attempt' : 'attempts'}{' '}
                                left.
                            </p>
                        )}
                        <TypingSession
                            key={assignment.id}
                            mode="saved"
                            request={request}
                        />
                    </>
                ) : (
                    <p className="rounded-2xl border border-dashed border-border p-8 text-center text-muted-foreground">
                        {assignment.open
                            ? 'You have used all your attempts for this assignment.'
                            : assignment.status === 'closed' ||
                                new Date(assignment.dueAt).getTime() <
                                    Date.now()
                              ? 'This assignment is closed.'
                              : 'This assignment is not open yet.'}
                    </p>
                )}
            </div>
        </>
    );
}

AssignmentPage.layout = {
    breadcrumbs: [{ title: 'My classes', href: classes() }],
};
