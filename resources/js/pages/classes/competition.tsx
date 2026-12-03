import { Head, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import {
    PageHeader,
    Panel,
    PhaseBadge,
    StandingsTable,
} from '@/features/classrooms/components';
import { formatDateTime, relativeTime } from '@/features/classrooms/format';
import type { CompetitionSummary, Standing } from '@/features/classrooms/types';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { classes } from '@/routes';
import { show as classShow } from '@/routes/classes';

export default function CompetitionPage({
    competition,
    standings,
    mine,
    canCompete,
    request,
}: {
    competition: CompetitionSummary;
    standings: Standing[];
    mine: Standing | null;
    canCompete: boolean;
    request: SessionRequest;
}) {
    const { auth } = usePage<{ auth: { user: { id: number } } }>().props;

    return (
        <>
            <Head title={competition.title} />
            <div className="mx-auto grid w-full max-w-6xl flex-1 gap-6 p-4 md:p-6 lg:grid-cols-[1fr_22rem]">
                <div className="flex min-w-0 flex-col gap-6">
                    <PageHeader
                        title={competition.title}
                        back={{
                            href: classShow(competition.classId).url,
                            label: competition.className,
                        }}
                        description={
                            <span className="flex flex-wrap items-center gap-2">
                                <PhaseBadge phase={competition.phase} />
                                {competition.phase === 'upcoming' &&
                                    `Opens ${relativeTime(competition.startsAt)}`}
                                {competition.phase === 'live' &&
                                    `Closes ${relativeTime(competition.endsAt)}`}
                                {competition.phase === 'finished' &&
                                    `Closed ${formatDateTime(competition.endsAt)}`}
                            </span>
                        }
                    />

                    <div className="flex gap-3 rounded-2xl border border-border bg-muted/40 p-4 text-sm">
                        <Info
                            className="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <p>
                            {competition.description
                                ? `${competition.description} `
                                : ''}
                            Type for {competition.durationSeconds} seconds with
                            at least {competition.minAccuracy}% accuracy. Try as
                            often as you like until it closes; your best score
                            counts. Ties go to higher accuracy, then whoever got
                            there first.
                        </p>
                    </div>

                    {canCompete ? (
                        <TypingSession
                            key={competition.id}
                            mode="saved"
                            request={request}
                        />
                    ) : (
                        <p className="rounded-2xl border border-dashed border-border p-8 text-center text-muted-foreground">
                            {competition.phase === 'upcoming'
                                ? `This competition opens ${formatDateTime(competition.startsAt)}.`
                                : competition.phase === 'cancelled'
                                  ? 'This competition was cancelled.'
                                  : 'This competition has closed.'}
                        </p>
                    )}
                </div>

                <Panel
                    title={
                        competition.phase === 'finished'
                            ? 'Final results'
                            : 'Standings'
                    }
                    className="h-fit"
                >
                    <StandingsTable
                        standings={standings}
                        highlightUserId={auth.user.id}
                    />
                    {mine && (
                        <p className="border-t border-border px-5 py-3 text-sm">
                            {mine.rank !== null
                                ? `You are #${mine.rank} with ${mine.score} WPM.`
                                : `You have ${mine.attempts} ${mine.attempts === 1 ? 'attempt' : 'attempts'} but no qualifying score yet.`}
                        </p>
                    )}
                </Panel>
            </div>
        </>
    );
}

CompetitionPage.layout = {
    breadcrumbs: [{ title: 'My classes', href: classes() }],
};
