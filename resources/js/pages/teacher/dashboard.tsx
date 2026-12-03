import { Head, Link } from '@inertiajs/react';
import { Activity, ClipboardList, School, Trophy, Users } from 'lucide-react';
import { StatCard } from '@/components/dashboard/stat-card';
import { Button } from '@/components/ui/button';
import {
    EmptyState,
    FlagBadges,
    PageHeader,
    Panel,
    PhaseBadge,
} from '@/features/classrooms/components';
import { relativeTime } from '@/features/classrooms/format';
import type {
    AssignmentSummary,
    ClassroomSummary,
    CompetitionSummary,
    StudentFlag,
} from '@/features/classrooms/types';
import { classes, dashboard } from '@/routes/teacher';
import { show as assignmentShow } from '@/routes/teacher/assignments';
import { show as classShow } from '@/routes/teacher/classes';
import { show as competitionShow } from '@/routes/teacher/competitions';
import { show as studentShow } from '@/routes/teacher/students';

type Props = {
    displayName: string;
    stats: { classes: number; students: number; activeThisWeek: number };
    classes: ClassroomSummary[];
    dueSoon: AssignmentSummary[];
    competitions: CompetitionSummary[];
    needsPractice: {
        id: number;
        name: string;
        className: string;
        flags: StudentFlag[];
    }[];
};

export default function TeacherDashboard(props: Props) {
    const { stats } = props;

    return (
        <>
            <Head title="Teacher dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={`Welcome, ${props.displayName}`}
                    description="Your classes at a glance."
                    actions={
                        <Button asChild>
                            <Link href={classes()}>
                                <School aria-hidden="true" /> My classes
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={School}
                        label="Active classes"
                        value={String(stats.classes)}
                    />
                    <StatCard
                        icon={Users}
                        label="Students"
                        value={String(stats.students)}
                    />
                    <StatCard
                        icon={Activity}
                        label="Practised this week"
                        value={String(stats.activeThisWeek)}
                        hint={
                            stats.students > 0
                                ? `${Math.round((stats.activeThisWeek / stats.students) * 100)}% of students`
                                : undefined
                        }
                        tone="success"
                    />
                </div>

                {props.classes.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border p-10 text-center">
                        <School
                            className="mx-auto size-8 text-primary"
                            aria-hidden="true"
                        />
                        <h2 className="mt-3 font-semibold">
                            Create your first class
                        </h2>
                        <p className="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                            Share a join code with students who have accounts,
                            or create school-managed logins for younger students
                            who have no email.
                        </p>
                        <Button asChild className="mt-4">
                            <Link href={classes()}>Create a class</Link>
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Panel title="Due soon">
                            {props.dueSoon.length === 0 ? (
                                <EmptyState>
                                    No published assignments are due.
                                </EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {props.dueSoon.map((a) => (
                                        <li key={a.id}>
                                            <Link
                                                href={assignmentShow(a.id)}
                                                className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                            >
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <ClipboardList
                                                        className="size-4 shrink-0 text-primary"
                                                        aria-hidden="true"
                                                    />
                                                    <span className="truncate">
                                                        {a.title}
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            · {a.className}
                                                        </span>
                                                    </span>
                                                </span>
                                                <span className="shrink-0 text-muted-foreground">
                                                    {relativeTime(a.dueAt)}
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <Panel title="Competitions">
                            {props.competitions.length === 0 ? (
                                <EmptyState>
                                    No competitions scheduled.
                                </EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {props.competitions.map((c) => (
                                        <li key={c.id}>
                                            <Link
                                                href={competitionShow(c.id)}
                                                className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                            >
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <Trophy
                                                        className="size-4 shrink-0 text-xp"
                                                        aria-hidden="true"
                                                    />
                                                    <span className="truncate">
                                                        {c.title}
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            · {c.className}
                                                        </span>
                                                    </span>
                                                </span>
                                                <PhaseBadge phase={c.phase} />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <Panel title="Needs practice" className="lg:col-span-2">
                            {props.needsPractice.length === 0 ? (
                                <EmptyState>
                                    Everyone is on track. Nice work!
                                </EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {props.needsPractice.map((s) => (
                                        <li
                                            key={`${s.className}-${s.id}`}
                                            className="flex flex-wrap items-center justify-between gap-2 px-5 py-3"
                                        >
                                            <Link
                                                href={studentShow(s.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {s.name}
                                                <span className="font-normal text-muted-foreground">
                                                    {' '}
                                                    · {s.className}
                                                </span>
                                            </Link>
                                            <FlagBadges flags={s.flags} />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <Panel title="Your classes" className="lg:col-span-2">
                            <ul className="divide-y divide-border text-sm">
                                {props.classes.map((c) => (
                                    <li key={c.id}>
                                        <Link
                                            href={classShow(c.id)}
                                            className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                        >
                                            <span className="font-medium">
                                                {c.name}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {c.studentCount} students · code{' '}
                                                <span className="font-mono">
                                                    {c.joinCode}
                                                </span>
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    </div>
                )}
            </div>
        </>
    );
}

TeacherDashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
