import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    EmptyState,
    PageHeader,
    PhaseBadge,
} from '@/features/classrooms/components';
import { formatDateTime } from '@/features/classrooms/format';
import type { CompetitionSummary } from '@/features/classrooms/types';
import {
    classes,
    competitions as competitionsRoute,
    dashboard,
} from '@/routes/teacher';
import { create, show } from '@/routes/teacher/competitions';

export default function TeacherCompetitions({
    competitions,
    hasClasses,
}: {
    competitions: CompetitionSummary[];
    hasClasses: boolean;
}) {
    return (
        <>
            <Head title="Competitions" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Competitions"
                    description="Everyone types the same passage under the same timed rules. Each student's best score inside the window counts."
                    actions={
                        hasClasses && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden="true" /> New competition
                                </Link>
                            </Button>
                        )
                    }
                />
                <div className="rounded-2xl border border-border bg-card">
                    {competitions.length === 0 ? (
                        <EmptyState>
                            {hasClasses ? (
                                'No competitions yet.'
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
                            {competitions.map((c) => (
                                <li key={c.id}>
                                    <Link
                                        href={show(c.id)}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                    >
                                        <span className="min-w-0">
                                            <span className="font-medium">
                                                {c.title}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {c.className} ·{' '}
                                                {formatDateTime(c.startsAt)} –{' '}
                                                {formatDateTime(c.endsAt)}
                                            </span>
                                        </span>
                                        <PhaseBadge phase={c.phase} />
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

TeacherCompetitions.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Competitions', href: competitionsRoute() },
    ],
};
