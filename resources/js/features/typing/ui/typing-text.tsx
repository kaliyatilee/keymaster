import { memo, useEffect, useMemo, useRef } from 'react';
import type { CharState } from '../engine';
import { cn } from '@/lib/utils';

type Word = { start: number; chars: string };

/** Splits text into words that keep their trailing space, for wrapping. */
function splitWords(text: string): Word[] {
    const words: Word[] = [];
    const pattern = /[^ \n]*[ \n]?/g;
    let match: RegExpExecArray | null;

    while ((match = pattern.exec(text)) !== null && match[0] !== '') {
        words.push({ start: match.index, chars: match[0] });
    }

    return words;
}

const STATE_CODE: Record<CharState, string> = {
    pending: 'p',
    correct: 'c',
    incorrect: 'i',
};

const WordView = memo(function WordView({
    chars,
    states,
    cursorAt,
}: {
    chars: string;
    /** One code per character: p pending, c correct, i incorrect. */
    states: string;
    /** Index of the cursor inside this word, or -1. */
    cursorAt: number;
}) {
    return (
        <span className="inline-block whitespace-pre">
            {chars.split('').map((char, i) => {
                const state = states[i];
                const isCursor = i === cursorAt;
                const shown = char === '\n' ? '↵' : char;

                return (
                    <span
                        key={i}
                        data-cursor={isCursor || undefined}
                        className={cn(
                            'relative transition-colors',
                            state === 'c' && 'text-typing-correct',
                            state === 'i' &&
                                'rounded-[2px] bg-typing-incorrect/15 text-typing-incorrect underline decoration-2 underline-offset-4',
                            state === 'p' && 'text-muted-foreground/70',
                            isCursor &&
                                'before:absolute before:top-[0.1em] before:bottom-[0.1em] before:-left-px before:w-0.5 before:rounded-full before:bg-typing-cursor motion-safe:before:animate-pulse',
                            char === ' ' &&
                                state === 'i' &&
                                'bg-typing-incorrect/25',
                        )}
                    >
                        {shown}
                        {char === '\n' && <br />}
                    </span>
                );
            })}
        </span>
    );
});

/**
 * The target text with correct, incorrect and pending characters. Only
 * three lines are visible; the view scrolls to keep the cursor on the
 * second line.
 */
export function TypingText({
    text,
    charStates,
    cursor,
    blurred,
}: {
    text: string;
    charStates: readonly CharState[];
    cursor: number;
    blurred: boolean;
}) {
    const words = useMemo(() => splitWords(text), [text]);
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const container = containerRef.current;
        const caret = container?.querySelector<HTMLElement>('[data-cursor]');

        if (!container || !caret) {
            container?.scrollTo({ top: 0 });

            return;
        }

        const lineHeight = caret.offsetHeight || 40;
        container.scrollTo({
            top: Math.max(0, caret.offsetTop - lineHeight),
            behavior: 'smooth',
        });
    }, [cursor]);

    return (
        <div
            ref={containerRef}
            aria-hidden="true"
            className={cn(
                'relative h-[7.5rem] overflow-hidden font-mono text-2xl leading-10 tracking-wide transition-[filter] select-none sm:text-[1.7rem]',
                blurred && 'blur-[3px]',
            )}
        >
            {words.map((word) => {
                let states = '';

                for (let i = 0; i < word.chars.length; i++) {
                    const s = charStates[word.start + i];
                    states += s ? STATE_CODE[s] : 'p';
                }

                const cursorAt =
                    cursor >= word.start &&
                    cursor < word.start + word.chars.length
                        ? cursor - word.start
                        : -1;

                return (
                    <WordView
                        key={word.start}
                        chars={word.chars}
                        states={states}
                        cursorAt={cursorAt}
                    />
                );
            })}
        </div>
    );
}
