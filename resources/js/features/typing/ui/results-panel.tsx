import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    RotateCcw,
    Sparkles,
    Target,
    XCircle,
} from 'lucide-react';
import type { ReplayResult } from '../engine';
import { RewardsPanel } from './rewards-panel';
import { formatTime } from './stats-bar';
import type { SubmitResponse } from './types';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';

type Props = {
    local: ReplayResult;
    response: SubmitResponse | null;
    saving: boolean;
    guest: boolean;
    onRestart: () => void;
};

function keyLabel(key: string): string {
    if (key === ' ') {
        return 'Space';
    }

    return key === '\n' ? 'Enter' : key;
}

/**
 * Results after an attempt. For signed-in learners these are the numbers
 * the server recomputed and stored; guests see the browser's own numbers.
 */
export function ResultsPanel({
    local,
    response,
    saving,
    guest,
    onRestart,
}: Props) {
    const saved = response?.status === 'recorded' ? response : null;
    const numbers = saved
        ? {
              netWpm: saved.attempt.netWpm,
              grossWpm: saved.attempt.grossWpm,
              accuracy: saved.attempt.accuracy,
              elapsedMs: saved.attempt.elapsedMs,
              charsCorrect: saved.attempt.charsCorrect,
              charsIncorrect: saved.attempt.charsIncorrect,
              corrections: saved.attempt.corrections,
          }
        : local;

    const missed = saved ? Object.entries(saved.missedKeys) : [];

    return (
        <section aria-live="polite" className="space-y-6">
            {saved?.rewards && <RewardsPanel rewards={saved.rewards} />}

            {saved?.personalBest && (
                <p className="flex items-center gap-2 rounded-xl bg-xp/15 px-4 py-3 text-sm font-medium text-xp-foreground dark:text-xp">
                    <Sparkles className="size-4" aria-hidden="true" />
                    New personal best!
                </p>
            )}

            {saved?.lesson && (
                <div
                    className={
                        saved.lesson.passed
                            ? 'flex items-start gap-3 rounded-xl border border-success/40 bg-success/10 p-4'
                            : 'flex items-start gap-3 rounded-xl border border-border bg-muted/50 p-4'
                    }
                >
                    {saved.lesson.passed ? (
                        <CheckCircle2
                            className="mt-0.5 size-5 text-success"
                            aria-hidden="true"
                        />
                    ) : (
                        <Target
                            className="mt-0.5 size-5 text-muted-foreground"
                            aria-hidden="true"
                        />
                    )}
                    <div className="text-sm">
                        <p className="font-medium">
                            {saved.lesson.passedNow
                                ? 'Lesson complete!'
                                : saved.lesson.passed
                                  ? 'You have already passed this lesson.'
                                  : 'Not passed yet. Keep going!'}
                        </p>
                        <p className="text-muted-foreground">
                            To pass: {saved.lesson.passingAccuracy}% accuracy
                            {saved.lesson.targetWpm > 0 &&
                                ` and ${saved.lesson.targetWpm} WPM`}
                            , finishing the text.
                        </p>
                    </div>
                </div>
            )}

            {saved?.attempt.validationStatus === 'flagged' && (
                <p className="flex items-start gap-2 rounded-xl border border-xp/40 bg-xp/10 p-4 text-sm">
                    <AlertTriangle
                        className="mt-0.5 size-4 shrink-0 text-xp"
                        aria-hidden="true"
                    />
                    This result was saved but marked for review because it
                    looked unusual. It won't count towards rankings until it is
                    checked.
                </p>
            )}

            {response && response.status !== 'recorded' && (
                <p className="flex items-start gap-2 rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-sm">
                    <XCircle
                        className="mt-0.5 size-4 shrink-0 text-destructive"
                        aria-hidden="true"
                    />
                    {response.message}
                </p>
            )}

            <div className="grid gap-4 sm:grid-cols-[auto_1fr] sm:items-center">
                <div className="rounded-2xl bg-primary px-8 py-6 text-center text-primary-foreground">
                    <p className="text-sm opacity-80">Words per minute</p>
                    <p className="text-6xl font-semibold tabular-nums">
                        {Math.round(numbers.netWpm)}
                    </p>
                </div>
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <Stat
                        label="Accuracy"
                        value={
                            numbers.accuracy === null
                                ? '—'
                                : `${numbers.accuracy}%`
                        }
                    />
                    <Stat label="Raw speed" value={`${numbers.grossWpm} WPM`} />
                    <Stat label="Time" value={formatTime(numbers.elapsedMs)} />
                    <Stat
                        label="Correct characters"
                        value={String(numbers.charsCorrect)}
                    />
                    <Stat
                        label="Mistakes"
                        value={String(numbers.charsIncorrect)}
                    />
                    <Stat
                        label="Corrections"
                        value={String(numbers.corrections)}
                    />
                </dl>
            </div>

            {missed.length > 0 && (
                <div>
                    <h3 className="text-sm font-medium">Keys to practise</h3>
                    <ul className="mt-2 flex flex-wrap gap-2">
                        {missed.map(([key, count]) => (
                            <li
                                key={key}
                                className="rounded-lg border border-border bg-card px-3 py-1.5 font-mono text-sm"
                            >
                                {keyLabel(key)}{' '}
                                <span className="text-muted-foreground">
                                    ×{count}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Button onClick={onRestart} disabled={saving} autoFocus>
                    <RotateCcw className="size-4" aria-hidden="true" />
                    Try again
                </Button>
                {saved?.lesson?.nextLessonUrl && saved.lesson.passed && (
                    <Button asChild variant="outline">
                        <Link href={saved.lesson.nextLessonUrl}>
                            Next lesson
                        </Link>
                    </Button>
                )}
                {saving && (
                    <span className="text-sm text-muted-foreground">
                        Saving your result…
                    </span>
                )}
                {guest && (
                    <p className="text-sm text-muted-foreground">
                        <Link
                            href={register()}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Create a free account
                        </Link>{' '}
                        to save your results and track your progress.
                    </p>
                )}
            </div>
        </section>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-xl border border-border bg-card px-4 py-3">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 text-lg font-semibold tabular-nums">
                {value}
            </dd>
        </div>
    );
}
