import { Form, Head, Link } from '@inertiajs/react';
import { School } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    EmptyState,
    PageHeader,
    Panel,
    SubmissionBadge,
} from '@/features/classrooms/components';
import { formatDateTime, relativeTime } from '@/features/classrooms/format';
import type {
    AssignmentSummary,
    ClassroomSummary,
} from '@/features/classrooms/types';
import { classes as classesRoute } from '@/routes';
import { show as assignmentShow } from '@/routes/assignments';
import { join, show } from '@/routes/classes';
import { start as startTeaching } from '@/routes/teaching';

export default function StudentClasses({
    classes,
    assignments,
    canJoin,
    canStartTeaching,
}: {
    classes: ClassroomSummary[];
    assignments: AssignmentSummary[];
    canJoin: boolean;
    canStartTeaching: boolean;
}) {
    return (
        <>
            <Head title="My classes" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="My classes"
                    description="Your teacher's assignments, competitions and class leaderboard."
                />

                {canJoin && (
                    <Form
                        {...join.form()}
                        resetOnSuccess
                        className="flex flex-wrap items-end gap-3 rounded-2xl border border-border bg-card p-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="code">
                                        Join a class with a code
                                    </Label>
                                    <Input
                                        id="code"
                                        name="code"
                                        required
                                        maxLength={20}
                                        autoComplete="off"
                                        autoCapitalize="characters"
                                        placeholder="e.g. K7MP4Q2D"
                                        className="w-56 font-mono tracking-wider uppercase"
                                    />
                                    <InputError message={errors.code} />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    Join class
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {canStartTeaching && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-primary/30 bg-primary/5 p-5">
                        <div className="max-w-xl text-sm">
                            <p className="font-semibold">
                                Teach your own class
                            </p>
                            <p className="mt-1 text-muted-foreground">
                                Tutors, parents and teachers can create a class
                                for free (up to 5 students who join with a
                                code). Upgrade for bigger classes and student
                                logins.
                            </p>
                        </div>
                        <Form {...startTeaching.form()}>
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Start teaching
                                </Button>
                            )}
                        </Form>
                    </div>
                )}

                {classes.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border p-10 text-center text-sm text-muted-foreground">
                        <School
                            className="mx-auto mb-3 size-8 text-primary"
                            aria-hidden="true"
                        />
                        You are not in a class yet. Ask your teacher for a join
                        code.
                    </div>
                ) : (
                    <>
                        <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {classes.map((c) => (
                                <li key={c.id}>
                                    <Link
                                        href={show(c.id)}
                                        className="block h-full rounded-2xl border border-border bg-card p-5 transition-colors hover:border-primary/50"
                                    >
                                        <h2 className="font-semibold">
                                            {c.name}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {c.teacher}
                                            {c.gradeLevel
                                                ? ` · ${c.gradeLevel}`
                                                : ''}
                                        </p>
                                        <p className="mt-3 text-sm">
                                            {c.studentCount} classmates
                                        </p>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <Panel title="Assignments">
                            {assignments.length === 0 ? (
                                <EmptyState>
                                    No assignments right now.
                                </EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {assignments.map((a) => (
                                        <li key={a.id}>
                                            <Link
                                                href={assignmentShow(a.id)}
                                                className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                            >
                                                <span className="min-w-0">
                                                    <span className="font-medium">
                                                        {a.title}
                                                    </span>
                                                    <span className="block text-muted-foreground">
                                                        {a.className}
                                                    </span>
                                                </span>
                                                <span className="flex items-center gap-3 text-muted-foreground">
                                                    <span
                                                        title={formatDateTime(
                                                            a.dueAt,
                                                        )}
                                                    >
                                                        Due{' '}
                                                        {relativeTime(a.dueAt)}
                                                    </span>
                                                    <SubmissionBadge
                                                        submission={
                                                            a.submission
                                                        }
                                                    />
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>
                    </>
                )}
            </div>
        </>
    );
}

StudentClasses.layout = {
    breadcrumbs: [{ title: 'My classes', href: classesRoute() }],
};
