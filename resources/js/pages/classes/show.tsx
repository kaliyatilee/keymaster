import { Form, Head, Link, usePage } from '@inertiajs/react';
import { ClipboardList, Megaphone, Trophy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    ClassLeaderboard,
    EmptyState,
    PageHeader,
    Panel,
    PhaseBadge,
    SubmissionBadge,
} from '@/features/classrooms/components';
import { formatDateTime, relativeTime } from '@/features/classrooms/format';
import type {
    Announcement,
    AssignmentSummary,
    ClassroomSummary,
    CompetitionSummary,
    LeaderRow,
} from '@/features/classrooms/types';
import { classes } from '@/routes';
import { show as assignmentShow } from '@/routes/assignments';
import { leave } from '@/routes/classes';
import { show as competitionShow } from '@/routes/competitions';

type Props = {
    classroom: ClassroomSummary;
    announcements: Announcement[];
    assignments: AssignmentSummary[];
    competitions: CompetitionSummary[];
    leaderboard: LeaderRow[];
    myRank: number | null;
    isMember: boolean;
};

export default function StudentClassShow({
    classroom,
    announcements,
    assignments,
    competitions,
    leaderboard,
    myRank,
    isMember,
}: Props) {
    const { auth } = usePage<{
        auth: { user: { id: number; is_school_managed: boolean } };
    }>().props;

    return (
        <>
            <Head title={classroom.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={classroom.name}
                    back={{ href: classes().url, label: 'My classes' }}
                    description={`${classroom.teacher}${classroom.gradeLevel ? ` · ${classroom.gradeLevel}` : ''}`}
                    actions={
                        isMember &&
                        !auth.user.is_school_managed && (
                            <Form
                                {...leave.form(classroom.id)}
                                onBefore={() =>
                                    window.confirm(
                                        `Leave ${classroom.name}? You can rejoin with the code.`,
                                    )
                                }
                            >
                                <Button type="submit" variant="outline">
                                    Leave class
                                </Button>
                            </Form>
                        )
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Panel title="Assignments">
                            {assignments.length === 0 ? (
                                <EmptyState>No assignments yet.</EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {assignments.map((a) => (
                                        <li key={a.id}>
                                            <Link
                                                href={assignmentShow(a.id)}
                                                className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                            >
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <ClipboardList
                                                        className="size-4 shrink-0 text-primary"
                                                        aria-hidden="true"
                                                    />
                                                    <span className="truncate font-medium">
                                                        {a.title}
                                                    </span>
                                                </span>
                                                <span className="flex items-center gap-3 text-muted-foreground">
                                                    <span
                                                        title={formatDateTime(
                                                            a.dueAt,
                                                        )}
                                                    >
                                                        {a.status === 'closed'
                                                            ? 'Closed'
                                                            : `Due ${relativeTime(a.dueAt)}`}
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

                        <Panel title="Competitions">
                            {competitions.length === 0 ? (
                                <EmptyState>No competitions yet.</EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {competitions.map((c) => (
                                        <li key={c.id}>
                                            <Link
                                                href={competitionShow(c.id)}
                                                className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                            >
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <Trophy
                                                        className="size-4 shrink-0 text-xp"
                                                        aria-hidden="true"
                                                    />
                                                    <span className="truncate font-medium">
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
                            {announcements.length === 0 ? (
                                <EmptyState>No announcements yet.</EmptyState>
                            ) : (
                                <ul className="divide-y divide-border text-sm">
                                    {announcements.map((a) => (
                                        <li
                                            key={a.id}
                                            className="flex gap-3 px-5 py-3"
                                        >
                                            <Megaphone
                                                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                                aria-hidden="true"
                                            />
                                            <div>
                                                <p className="whitespace-pre-line">
                                                    {a.body}
                                                </p>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {a.author} ·{' '}
                                                    {formatDateTime(
                                                        a.createdAt,
                                                    )}
                                                </p>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>
                    </div>

                    <Panel
                        title="Class leaderboard · this week"
                        className="h-fit"
                    >
                        <ClassLeaderboard
                            rows={leaderboard}
                            highlightUserId={auth.user.id}
                        />
                        {myRank !== null && (
                            <p className="border-t border-border px-5 py-3 text-sm">
                                Your rank:{' '}
                                <span className="font-semibold">#{myRank}</span>
                            </p>
                        )}
                    </Panel>
                </div>
            </div>
        </>
    );
}

StudentClassShow.layout = {
    breadcrumbs: [{ title: 'My classes', href: classes() }],
};
