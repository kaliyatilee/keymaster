import { Form, Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    PageHeader,
    Panel,
    PhaseBadge,
    StandingsTable,
} from '@/features/classrooms/components';
import { formatDateTime } from '@/features/classrooms/format';
import type { CompetitionSummary, Standing } from '@/features/classrooms/types';
import { competitions, dashboard } from '@/routes/teacher';
import { cancel } from '@/routes/teacher/competitions';

export default function TeacherCompetitionShow({
    competition,
    standings,
    enrolled,
}: {
    competition: CompetitionSummary;
    standings: Standing[];
    enrolled: number;
}) {
    const canCancel =
        competition.phase === 'upcoming' || competition.phase === 'live';

    return (
        <>
            <Head title={competition.title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={competition.title}
                    back={{ href: competitions().url, label: 'Competitions' }}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            {competition.className}
                            <PhaseBadge phase={competition.phase} />
                        </span>
                    }
                    actions={
                        canCancel && (
                            <Form
                                {...cancel.form(competition.id)}
                                onBefore={() =>
                                    window.confirm(
                                        'Cancel this competition? Results will not count.',
                                    )
                                }
                            >
                                <Button type="submit" variant="outline">
                                    Cancel competition
                                </Button>
                            </Form>
                        )
                    }
                />

                <dl className="grid grid-cols-2 gap-4 rounded-2xl border border-border bg-card p-5 text-sm sm:grid-cols-4">
                    <div>
                        <dt className="text-muted-foreground">Passage</dt>
                        <dd className="font-medium">
                            {competition.passageTitle}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Rules</dt>
                        <dd className="font-medium">
                            {competition.durationSeconds}s, at least{' '}
                            {competition.minAccuracy}% accuracy
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Window</dt>
                        <dd className="font-medium">
                            {formatDateTime(competition.startsAt)} –{' '}
                            {formatDateTime(competition.endsAt)}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Taking part</dt>
                        <dd className="font-medium">
                            {standings.length} of {enrolled} students
                        </dd>
                    </div>
                </dl>

                <Panel
                    title={
                        competition.phase === 'finished'
                            ? 'Final results'
                            : 'Standings'
                    }
                >
                    <StandingsTable standings={standings} />
                </Panel>
            </div>
        </>
    );
}

TeacherCompetitionShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Competitions', href: competitions() },
    ],
};
