import { Form, Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    Archive,
    ClipboardList,
    Download,
    Gauge,
    RefreshCw,
    Target,
    Trophy,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { StatCard } from '@/components/dashboard/stat-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    ClassLeaderboard,
    EmptyState,
    FlagBadges,
    PageHeader,
    Panel,
    PhaseBadge,
} from '@/features/classrooms/components';
import {
    formatDate,
    formatDateTime,
    formatNumber,
    textareaClass,
} from '@/features/classrooms/format';
import type {
    Announcement,
    AssignmentSummary,
    ClassAnalytics,
    ClassroomSummary,
    CompetitionSummary,
    LeaderRow,
} from '@/features/classrooms/types';
import { classes, dashboard } from '@/routes/teacher';
import {
    create as assignmentCreate,
    show as assignmentShow,
} from '@/routes/teacher/assignments';
import { archive, joinCode, report, upload } from '@/routes/teacher/classes';
import {
    destroy as announcementDestroy,
    store as announcementStore,
} from '@/routes/teacher/classes/announcements';
import {
    destroy as studentDestroy,
    resetPassword,
    store as studentStore,
} from '@/routes/teacher/classes/students';
import {
    create as competitionCreate,
    show as competitionShow,
} from '@/routes/teacher/competitions';
import { show as studentShow } from '@/routes/teacher/students';

type Props = {
    classroom: ClassroomSummary;
    analytics: ClassAnalytics;
    announcements: Announcement[];
    assignments: AssignmentSummary[];
    competitions: CompetitionSummary[];
    leaderboard: LeaderRow[];
};

export default function TeacherClassShow({
    classroom,
    analytics,
    announcements,
    assignments,
    competitions,
    leaderboard,
}: Props) {
    const { summary, students } = analytics;
    const [addingStudents, setAddingStudents] = useState(false);

    return (
        <>
            <Head title={classroom.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={classroom.name}
                    back={{ href: classes().url, label: 'All classes' }}
                    description={
                        classroom.archived
                            ? 'This class is archived. Students can still see it but cannot join.'
                            : (classroom.description ?? classroom.gradeLevel)
                    }
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <a href={report(classroom.id).url}>
                                    <Download aria-hidden="true" /> CSV report
                                </a>
                            </Button>
                            <Button
                                variant="outline"
                                onClick={() => {
                                    const archiving = !classroom.archived;

                                    if (
                                        !archiving ||
                                        window.confirm(
                                            'Archive this class? Students will no longer be able to join.',
                                        )
                                    ) {
                                        router.post(archive(classroom.id).url, {
                                            archived: archiving,
                                        });
                                    }
                                }}
                            >
                                <Archive aria-hidden="true" />
                                {classroom.archived ? 'Restore' : 'Archive'}
                            </Button>
                        </>
                    }
                />

                {!classroom.archived && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-primary/30 bg-primary/5 p-5">
                        <div>
                            <p className="text-sm text-muted-foreground">
                                Join code
                            </p>
                            <p className="font-mono text-3xl font-semibold tracking-[0.2em]">
                                {classroom.joinCode}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Students sign in, open My Classes and enter this
                                code.
                            </p>
                        </div>
                        <Form
                            {...joinCode.form(classroom.id)}
                            onBefore={() =>
                                window.confirm(
                                    'Create a new code? The current code will stop working.',
                                )
                            }
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    <RefreshCw aria-hidden="true" /> New code
                                </Button>
                            )}
                        </Form>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        icon={Users}
                        label="Students"
                        value={String(summary.enrolled)}
                        hint={`${summary.activeThisWeek} practised this week`}
                    />
                    <StatCard
                        icon={Gauge}
                        label="Average net WPM"
                        value={formatNumber(summary.averageWpm)}
                        hint={
                            summary.medianWpm !== null
                                ? `Median ${summary.medianWpm}`
                                : undefined
                        }
                    />
                    <StatCard
                        icon={Target}
                        label="Average accuracy"
                        value={formatNumber(summary.averageAccuracy, '%')}
                    />
                    <StatCard
                        icon={Activity}
                        label="Assignment completion"
                        value={formatNumber(summary.assignmentCompletion, '%')}
                        tone="success"
                    />
                </div>

                <Panel
                    title="Students"
                    action={
                        !addingStudents && (
                            <span className="flex gap-2">
                                <Button asChild size="sm" variant="outline">
                                    <Link href={upload(classroom.id)}>
                                        Import from Excel
                                    </Link>
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setAddingStudents(true)}
                                >
                                    Create student logins
                                </Button>
                            </span>
                        )
                    }
                >
                    {addingStudents && (
                        <Form
                            {...studentStore.form(classroom.id)}
                            className="grid gap-3 border-b border-border p-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <p className="text-sm text-muted-foreground">
                                        For students without email. Each gets a
                                        username and a one-time password to
                                        print on a login card; they choose their
                                        own password at first sign-in. These
                                        accounts are hidden from public
                                        leaderboards.
                                    </p>
                                    <div className="grid gap-2">
                                        <Label htmlFor="names">
                                            Student names, one per line (up to
                                            40)
                                        </Label>
                                        <textarea
                                            id="names"
                                            name="names"
                                            rows={6}
                                            required
                                            className={textareaClass}
                                            placeholder={
                                                'Amara Moyo\nTariro Ncube'
                                            }
                                        />
                                        <InputError message={errors.names} />
                                    </div>
                                    <div className="flex items-start gap-2">
                                        <Checkbox
                                            id="school_consent"
                                            name="school_consent"
                                            value="1"
                                            required
                                        />
                                        <Label
                                            htmlFor="school_consent"
                                            className="leading-snug font-normal"
                                        >
                                            I confirm my school has permission
                                            (including parental consent where
                                            required) to create accounts for
                                            these students.
                                        </Label>
                                    </div>
                                    <InputError
                                        message={errors.school_consent}
                                    />
                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Create logins
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                setAddingStudents(false)
                                            }
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}

                    {students.length === 0 ? (
                        <EmptyState>
                            No students yet. Share the join code or create
                            student logins.
                        </EmptyState>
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
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Avg WPM
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Accuracy
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Change
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Lessons
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Last active
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Needs practice
                                        </th>
                                        <th scope="col" className="px-5 py-2">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {students.map((s) => (
                                        <tr key={s.id}>
                                            <td className="px-5 py-2.5">
                                                <Link
                                                    href={studentShow(s.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {s.name}
                                                </Link>
                                                <span className="block text-xs text-muted-foreground">
                                                    @{s.username}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(s.averageWpm)}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(
                                                    s.averageAccuracy,
                                                    '%',
                                                )}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {s.improvement === null
                                                    ? '—'
                                                    : `${s.improvement > 0 ? '+' : ''}${s.improvement}`}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {s.lessonsPassed}
                                            </td>
                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                {formatDate(s.lastActiveAt)}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <FlagBadges flags={s.flags} />
                                            </td>
                                            <td className="px-5 py-2.5">
                                                <div className="flex justify-end gap-1">
                                                    <Form
                                                        {...resetPassword.form({
                                                            classroom:
                                                                classroom.id,
                                                            student: s.id,
                                                        })}
                                                        onBefore={() =>
                                                            window.confirm(
                                                                `Give ${s.name} a new one-time password?`,
                                                            )
                                                        }
                                                    >
                                                        <Button
                                                            type="submit"
                                                            size="sm"
                                                            variant="ghost"
                                                        >
                                                            Reset password
                                                        </Button>
                                                    </Form>
                                                    <Form
                                                        {...studentDestroy.form(
                                                            {
                                                                classroom:
                                                                    classroom.id,
                                                                student: s.id,
                                                            },
                                                        )}
                                                        options={{
                                                            preserveScroll: true,
                                                        }}
                                                        onBefore={() =>
                                                            window.confirm(
                                                                `Remove ${s.name} from this class? They will not be able to rejoin with the code.`,
                                                            )
                                                        }
                                                    >
                                                        <Button
                                                            type="submit"
                                                            size="sm"
                                                            variant="ghost"
                                                            className="text-destructive"
                                                        >
                                                            Remove
                                                        </Button>
                                                    </Form>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Panel>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Panel
                        title="Assignments"
                        action={
                            <Button asChild size="sm" variant="outline">
                                <Link
                                    href={`${assignmentCreate().url}?class=${classroom.id}`}
                                >
                                    New assignment
                                </Link>
                            </Button>
                        }
                    >
                        {assignments.length === 0 ? (
                            <EmptyState>No assignments yet.</EmptyState>
                        ) : (
                            <ul className="divide-y divide-border text-sm">
                                {assignments.map((a) => (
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
                                                </span>
                                            </span>
                                            <span className="shrink-0 text-muted-foreground capitalize">
                                                {a.status} · due{' '}
                                                {formatDate(a.dueAt)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel
                        title="Competitions"
                        action={
                            <Button asChild size="sm" variant="outline">
                                <Link
                                    href={`${competitionCreate().url}?class=${classroom.id}`}
                                >
                                    New competition
                                </Link>
                            </Button>
                        }
                    >
                        {competitions.length === 0 ? (
                            <EmptyState>No competitions yet.</EmptyState>
                        ) : (
                            <ul className="divide-y divide-border text-sm">
                                {competitions.map((c) => (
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
                                                </span>
                                            </span>
                                            <PhaseBadge phase={c.phase} />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Announcements">
                        <Form
                            {...announcementStore.form(classroom.id)}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="grid gap-2 border-b border-border p-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Label htmlFor="body" className="sr-only">
                                        New announcement
                                    </Label>
                                    <textarea
                                        id="body"
                                        name="body"
                                        rows={3}
                                        required
                                        maxLength={2000}
                                        placeholder="Write a message for the class"
                                        className={textareaClass}
                                    />
                                    <InputError message={errors.body} />
                                    <div>
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={processing}
                                        >
                                            Post
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                        {announcements.length === 0 ? (
                            <EmptyState>No announcements yet.</EmptyState>
                        ) : (
                            <ul className="divide-y divide-border text-sm">
                                {announcements.map((a) => (
                                    <li key={a.id} className="px-5 py-3">
                                        <p className="whitespace-pre-line">
                                            {a.body}
                                        </p>
                                        <div className="mt-1 flex items-center justify-between text-xs text-muted-foreground">
                                            <span>
                                                {a.author} ·{' '}
                                                {formatDateTime(a.createdAt)}
                                            </span>
                                            <Form
                                                {...announcementDestroy.form({
                                                    classroom: classroom.id,
                                                    announcement: a.id,
                                                })}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                            >
                                                <button
                                                    type="submit"
                                                    className="hover:text-destructive"
                                                >
                                                    Delete
                                                </button>
                                            </Form>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Class leaderboard · this week">
                        <ClassLeaderboard rows={leaderboard} />
                    </Panel>
                </div>
            </div>
        </>
    );
}

TeacherClassShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'My classes', href: classes() },
    ],
};
