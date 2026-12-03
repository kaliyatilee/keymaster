import { Keyboard, Pause, RotateCcw, Square } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { TypingRules } from '../engine';
import { ResultsPanel } from './results-panel';
import { StatsBar } from './stats-bar';
import { TypingText } from './typing-text';
import type { IssuedSession, SessionRequest, SubmitResponse } from './types';
import { useKeyboardCapture } from './use-keyboard-capture';
import { useTypingEngine } from './use-typing-engine';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { postJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import { attempt, store } from '@/routes/typing-sessions';

type Props =
    | { mode: 'saved'; request: SessionRequest }
    | {
          mode: 'guest';
          text: string;
          rules: TypingRules;
          onNewText: () => void;
      };

/**
 * One complete typing attempt: get a session from the server, type, submit
 * the keystroke log, then show the server-verified result. Ads are never
 * shown inside this component.
 */
export function TypingSession(props: Props) {
    const [session, setSession] = useState<IssuedSession | null>(null);
    const [loading, setLoading] = useState(props.mode === 'saved');
    const [error, setError] = useState<string | null>(null);
    const [response, setResponse] = useState<SubmitResponse | null>(null);
    const [saving, setSaving] = useState(false);
    const [focused, setFocused] = useState(false);
    const submittedFor = useRef<string | null>(null);

    const request = props.mode === 'saved' ? props.request : null;
    const text = props.mode === 'guest' ? props.text : (session?.text ?? '');
    const rules =
        props.mode === 'guest' ? props.rules : (session?.rules ?? null);

    const { engine, snapshot } = useTypingEngine(text, rules);

    const startSession = useCallback(async () => {
        if (!request) {
            return;
        }

        setLoading(true);
        setError(null);
        setResponse(null);
        submittedFor.current = null;

        try {
            const result = await postJson<{
                session?: IssuedSession;
                message?: string;
            }>(store().url, request);

            if (!result.ok || !result.data?.session) {
                setError(
                    result.status === 429
                        ? 'You are starting sessions very quickly. Please wait a moment.'
                        : (result.data?.message ??
                              'Could not start a typing session. Please try again.'),
                );

                return;
            }

            setSession(result.data.session);
        } catch {
            setError(
                'Could not reach the server. Check your connection and try again.',
            );
        } finally {
            setLoading(false);
        }
    }, [request]);

    useEffect(() => {
        if (props.mode === 'saved') {
            void startSession();
        }
        // Start once on mount; later sessions start from "Try again".
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Submit as soon as the attempt finishes.
    useEffect(() => {
        if (
            snapshot.status !== 'finished' ||
            !session ||
            submittedFor.current === session.id
        ) {
            return;
        }

        submittedFor.current = session.id;
        setSaving(true);

        postJson<SubmitResponse>(attempt(session.id).url, {
            events: engine.getLog(),
        })
            .then((result) => {
                setResponse(
                    result.data && 'status' in result.data
                        ? result.data
                        : {
                              status: 'unavailable',
                              message:
                                  'Your result could not be saved. Please try again.',
                          },
                );
            })
            .catch(() =>
                setResponse({
                    status: 'unavailable',
                    message:
                        'Could not reach the server, so this result was not saved.',
                }),
            )
            .finally(() => setSaving(false));
    }, [snapshot.status, session, engine]);

    const textareaRef = useKeyboardCapture(
        (input) => engine.input(input),
        snapshot.status !== 'finished' && text !== '' && !loading,
    );

    const focusInput = () =>
        textareaRef.current?.focus({ preventScroll: true });

    const restart = () => {
        if (props.mode === 'guest') {
            props.onNewText();
            engine.restart();
        } else {
            void startSession();
        }

        window.setTimeout(focusInput, 0);
    };

    useEffect(() => {
        if (!loading && text !== '' && snapshot.status === 'idle') {
            focusInput();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [loading, text]);

    const onKeyDown = (event: React.KeyboardEvent) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            restart();
        }
    };

    const onBlur = () => {
        setFocused(false);

        if (snapshot.status === 'running') {
            engine.pause();
        }
    };

    const onFocus = () => {
        setFocused(true);

        if (snapshot.status === 'paused') {
            engine.resume();
        }
    };

    if (error) {
        return (
            <div className="rounded-2xl border border-destructive/40 bg-destructive/5 p-6 text-sm">
                <p>{error}</p>
                <Button
                    className="mt-4"
                    variant="outline"
                    onClick={() => void startSession()}
                >
                    Try again
                </Button>
            </div>
        );
    }

    if (
        snapshot.status === 'finished' &&
        text !== '' &&
        snapshot.target === text &&
        !loading
    ) {
        return (
            <ResultsPanel
                local={engine.getResult()}
                response={response}
                saving={saving}
                guest={props.mode === 'guest'}
                onRestart={restart}
            />
        );
    }

    const showOverlay = !focused && !loading;

    return (
        <div className="space-y-5">
            <StatsBar snapshot={snapshot} />

            <div
                className={cn(
                    'relative cursor-text rounded-2xl border bg-card p-5 shadow-sm transition-colors sm:p-7',
                    focused
                        ? 'border-primary/50 ring-4 ring-primary/10'
                        : 'border-border',
                )}
                onClick={focusInput}
            >
                {loading ? (
                    <div className="flex h-[7.5rem] items-center justify-center text-muted-foreground">
                        <Spinner />
                    </div>
                ) : (
                    <TypingText
                        text={text}
                        charStates={snapshot.charStates}
                        cursor={snapshot.cursor}
                        blurred={showOverlay}
                    />
                )}

                {showOverlay && (
                    <button
                        type="button"
                        onClick={focusInput}
                        className="absolute inset-0 flex items-center justify-center gap-2 rounded-2xl text-sm font-medium text-foreground"
                    >
                        {snapshot.status === 'paused' ? (
                            <>
                                <Pause className="size-4" aria-hidden="true" />{' '}
                                Paused. Click here to continue
                            </>
                        ) : (
                            <>
                                <Keyboard
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                {snapshot.status === 'idle'
                                    ? 'Click here, then start typing'
                                    : 'Click here to keep typing'}
                            </>
                        )}
                    </button>
                )}

                <label className="sr-only" htmlFor="typing-input">
                    Type the text shown. Your speed and accuracy are measured as
                    you type.
                </label>
                <textarea
                    id="typing-input"
                    ref={textareaRef}
                    className="absolute top-0 left-0 h-px w-px resize-none opacity-0"
                    autoCapitalize="off"
                    autoComplete="off"
                    autoCorrect="off"
                    spellCheck={false}
                    onFocus={onFocus}
                    onBlur={onBlur}
                    onKeyDown={onKeyDown}
                    onPaste={(event) => event.preventDefault()}
                    onDrop={(event) => event.preventDefault()}
                />
            </div>

            <p className="sr-only" aria-live="polite">
                {snapshot.status === 'running' &&
                snapshot.metrics.charsTyped % 50 === 0 &&
                snapshot.metrics.charsTyped > 0
                    ? `${Math.round(snapshot.metrics.netWpm)} words per minute, ${Math.round(snapshot.metrics.accuracy ?? 0)} percent accuracy`
                    : ''}
            </p>

            <div className="flex flex-wrap items-center gap-3 text-sm text-muted-foreground">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={restart}
                    disabled={loading}
                >
                    <RotateCcw className="size-4" aria-hidden="true" />
                    Restart
                </Button>
                {(snapshot.status === 'running' ||
                    snapshot.status === 'paused') && (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => engine.stop()}
                    >
                        <Square className="size-4" aria-hidden="true" />
                        Finish now
                    </Button>
                )}
                <span>
                    Press{' '}
                    <kbd className="rounded border border-border bg-muted px-1.5 py-0.5 font-mono text-xs">
                        Esc
                    </kbd>{' '}
                    to restart.
                    {rules?.backspace === 'blocked' &&
                        ' Backspace is turned off for this lesson.'}
                    {rules?.backspace === 'errors_only' &&
                        ' Backspace only fixes mistakes.'}
                </span>
            </div>
        </div>
    );
}
