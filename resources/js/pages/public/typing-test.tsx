import { Head, router } from '@inertiajs/react';
import { useMemo } from 'react';
import { TypingSession } from '@/features/typing/ui/typing-session';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { typingTest } from '@/routes/pages';

type Props = {
    duration: number;
    durations: number[];
    canSave: boolean;
    guestText: string | null;
};

function label(seconds: number): string {
    return seconds < 60 ? `${seconds}s` : `${seconds / 60} min`;
}

export default function TypingTest({
    duration,
    durations,
    canSave,
    guestText,
}: Props) {
    const guestRules = useMemo(
        () => ({
            backspace: 'allowed' as const,
            timeLimitMs: duration * 1000,
            allowPause: false,
        }),
        [duration],
    );

    return (
        <PublicLayout>
            <Head title="Free typing speed test">
                <meta
                    name="description"
                    content="Test your typing speed and accuracy in 15 seconds to 2 minutes. Free, no download needed."
                />
            </Head>
            <section className="mx-auto max-w-4xl px-4 py-12 sm:px-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Typing speed test
                        </h1>
                        <p className="mt-2 text-muted-foreground">
                            The timer starts on your first keystroke.{' '}
                            {canSave
                                ? 'Your result will be saved to your history.'
                                : 'Sign in to save your results.'}
                        </p>
                    </div>
                    <nav
                        aria-label="Test length"
                        className="flex gap-1 rounded-xl bg-muted p-1"
                    >
                        {durations.map((seconds) => (
                            <button
                                key={seconds}
                                type="button"
                                aria-pressed={seconds === duration}
                                onClick={() =>
                                    router.get(
                                        typingTest({
                                            query: { duration: seconds },
                                        }).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                                className={cn(
                                    'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                                    seconds === duration
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {label(seconds)}
                            </button>
                        ))}
                    </nav>
                </div>

                <div className="mt-8">
                    {canSave ? (
                        <TypingSession
                            key={duration}
                            mode="saved"
                            request={{ type: 'test', duration }}
                        />
                    ) : (
                        <TypingSession
                            key={duration}
                            mode="guest"
                            text={guestText ?? ''}
                            rules={guestRules}
                            onNewText={() =>
                                router.reload({ only: ['guestText'] })
                            }
                        />
                    )}
                </div>
            </section>
        </PublicLayout>
    );
}
