import { Head, Link } from '@inertiajs/react';
import { ArrowRight, History, PenLine, Timer } from 'lucide-react';
import { AdSlot } from '@/components/ads/ad-slot';
import { history, practice } from '@/routes';
import { custom, mode as modeRoute, test } from '@/routes/practice';

type Props = {
    modes: { key: string; title: string; description: string }[];
    durations: number[];
};

function durationLabel(seconds: number): string {
    return seconds < 60
        ? `${seconds} seconds`
        : seconds === 60
          ? '1 minute'
          : `${seconds / 60} minutes`;
}

export default function PracticeIndex({ modes, durations }: Props) {
    return (
        <>
            <Head title="Practice" />
            <div className="flex flex-1 flex-col gap-8 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Practice
                        </h1>
                        <p className="mt-1 text-muted-foreground">
                            Pick a drill, take a timed test or type your own
                            text.
                        </p>
                    </div>
                    <Link
                        href={history()}
                        className="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                    >
                        <History className="size-4" aria-hidden="true" />
                        Your history
                    </Link>
                </div>

                <section aria-labelledby="tests-heading">
                    <h2
                        id="tests-heading"
                        className="flex items-center gap-2 font-semibold"
                    >
                        <Timer
                            className="size-5 text-primary"
                            aria-hidden="true"
                        />
                        Typing tests
                    </h2>
                    <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {durations.map((seconds) => (
                            <Link
                                key={seconds}
                                href={test(seconds)}
                                className="group rounded-2xl border border-border bg-card p-5 transition-shadow hover:shadow-md"
                            >
                                <p className="text-2xl font-semibold">
                                    {durationLabel(seconds)}
                                </p>
                                <p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                                    Start test
                                    <ArrowRight
                                        className="size-3.5 transition-transform group-hover:translate-x-0.5"
                                        aria-hidden="true"
                                    />
                                </p>
                            </Link>
                        ))}
                    </div>
                </section>

                <section aria-labelledby="drills-heading">
                    <h2 id="drills-heading" className="font-semibold">
                        Drills
                    </h2>
                    <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {modes.map((m) => (
                            <Link
                                key={m.key}
                                href={modeRoute(m.key)}
                                className="rounded-2xl border border-border bg-card p-5 transition-shadow hover:shadow-md"
                            >
                                <p className="font-semibold">{m.title}</p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {m.description}
                                </p>
                            </Link>
                        ))}
                        <Link
                            href={custom()}
                            className="rounded-2xl border border-dashed border-primary/50 bg-primary/5 p-5 transition-shadow hover:shadow-md"
                        >
                            <p className="flex items-center gap-2 font-semibold">
                                <PenLine
                                    className="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                Custom text
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Paste any text you want to practise, such as
                                notes or a speech.
                            </p>
                        </Link>
                    </div>
                </section>
                <AdSlot className="mt-2" />
            </div>
        </>
    );
}

PracticeIndex.layout = {
    breadcrumbs: [{ title: 'Practice', href: practice() }],
};
