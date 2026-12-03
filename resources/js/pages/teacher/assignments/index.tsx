import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { EmptyState, PageHeader } from '@/features/classrooms/components';
import { formatDateTime, relativeTime } from '@/features/classrooms/format';
import type { AssignmentSummary } from '@/features/classrooms/types';
import {
    assignments as assignmentsRoute,
    classes,
    dashboard,
} from '@/routes/teacher';
import { create, show } from '@/routes/teacher/assignments';

export default function TeacherAssignments({
    assignments,
    hasClasses,
}: {
    assignments: AssignmentSummary[];
    hasClasses: boolean;
}) {
    return (
        <>
            <Head title="Assignments" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Assignments"
                    description="Lessons or texts with a target speed, minimum accuracy and due date."
                    actions={
                        hasClasses && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden="true" /> New assignment
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="rounded-2xl border border-border bg-card">
                    {assignments.length === 0 ? (
                        <EmptyState>
                            {hasClasses ? (
                                'No assignments yet.'
                            ) : (
                                <>
                                    Create a class first on{' '}
                                    <Link
                                        href={classes()}
                                        className="underline"
                                    >
                                        My classes
                                    </Link>
                                    .
                                </>
                            )}
                        </EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {assignments.map((a) => (
                                <li key={a.id}>
                                    <Link
                                        href={show(a.id)}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                    >
                                        <span className="min-w-0">
                                            <span className="font-medium">
                                                {a.title}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {a.className} · {a.content}
                                            </span>
                                        </span>
                                        <span className="flex items-center gap-3 text-muted-foreground">
                                            <span
                                                title={formatDateTime(a.dueAt)}
                                            >
                                                Due {relativeTime(a.dueAt)}
                                            </span>
                                            <Badge
                                                variant={
                                                    a.status === 'published'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                                className="capitalize"
                                            >
                                                {a.status}
                                            </Badge>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

TeacherAssignments.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Assignments', href: assignmentsRoute() },
    ],
};
