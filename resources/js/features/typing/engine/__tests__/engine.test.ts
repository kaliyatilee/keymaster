import { describe, expect, it } from 'vitest';
import { TypingEngine } from '../engine';
import { replay } from '../replay';
import type { TypingRules } from '../types';

const untimed: TypingRules = {
    backspace: 'allowed',
    timeLimitMs: null,
    allowPause: true,
};

function fakeClock(start = 1000) {
    let now = start;

    return {
        clock: () => now,
        advance: (ms: number) => {
            now += ms;
        },
    };
}

function typeText(
    engine: TypingEngine,
    text: string,
    advance: (ms: number) => void,
    step = 200,
) {
    for (const char of text) {
        engine.input({ kind: 'char', char });
        advance(step);
    }
}

describe('TypingEngine', () => {
    it('starts idle and starts the clock on the first keystroke', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('abc', untimed, clock);

        expect(engine.getSnapshot().status).toBe('idle');
        advance(5000); // waiting before typing does not count
        engine.input({ kind: 'char', char: 'a' });

        expect(engine.getSnapshot().status).toBe('running');
        expect(engine.getLog()).toEqual([[0, 'c', 'a']]);
    });

    it('marks correct and incorrect characters', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('cat', untimed, clock);

        typeText(engine, 'cot', advance);

        expect(engine.getSnapshot().charStates).toEqual([
            'correct',
            'incorrect',
            'correct',
        ]);
        expect(engine.getSnapshot().status).toBe('finished');
    });

    it('produces a log the server replays to the same result', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('hello there', untimed, clock);

        typeText(engine, 'helo', advance, 180);
        engine.input({ kind: 'backspace' });
        advance(150);
        typeText(engine, 'lo there', advance, 210);

        expect(replay('hello there', untimed, engine.getLog())).toEqual(
            engine.getResult(),
        );
        expect(engine.getResult().completed).toBe(true);
        expect(engine.getResult().corrections).toBe(1);
    });

    it('ignores backspace before typing starts', () => {
        const engine = new TypingEngine('abc', untimed, fakeClock().clock);

        engine.input({ kind: 'backspace' });

        expect(engine.getLog()).toEqual([]);
        expect(engine.getSnapshot().status).toBe('idle');
    });

    it('ends timed attempts exactly at the limit', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine(
            'a'.repeat(100),
            { ...untimed, timeLimitMs: 3000 },
            clock,
        );

        typeText(engine, 'aaaaaa', advance, 400); // last key at 2000 ms
        advance(1500);
        engine.tick();

        const snapshot = engine.getSnapshot();
        expect(snapshot.status).toBe('finished');
        expect(snapshot.metrics.elapsedMs).toBe(3000);
        expect(snapshot.remainingMs).toBe(0);
        expect(engine.getLog().at(-1)).toEqual([3000, 'e']);
        expect(
            replay(
                'a'.repeat(100),
                { ...untimed, timeLimitMs: 3000 },
                engine.getLog(),
            ),
        ).toEqual(engine.getResult());
    });

    it('rejects keys pressed after the time limit', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine(
            'aaaa',
            { ...untimed, timeLimitMs: 1000 },
            clock,
        );

        engine.input({ kind: 'char', char: 'a' });
        advance(1200);
        engine.input({ kind: 'char', char: 'a' });

        expect(engine.getResult().charsTyped).toBe(1);
        expect(engine.getSnapshot().status).toBe('finished');
    });

    it('excludes paused time and ignores typing while paused', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('abcd', untimed, clock);

        typeText(engine, 'ab', advance, 500);
        engine.pause();
        engine.input({ kind: 'char', char: 'c' }); // ignored while paused
        advance(10_000);
        engine.resume();
        typeText(engine, 'cd', advance, 500);

        expect(engine.getResult().elapsedMs).toBe(1500);
        expect(engine.getResult().charsTyped).toBe(4);
    });

    it('does not pause when the rules forbid it', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine(
            'abcd',
            { ...untimed, allowPause: false },
            clock,
        );

        engine.input({ kind: 'char', char: 'a' });
        engine.pause();

        expect(engine.getSnapshot().status).toBe('running');
        advance(100);
    });

    it('can be stopped early, leaving an incomplete attempt', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('abcdef', untimed, clock);

        typeText(engine, 'abc', advance, 500);
        engine.stop();

        expect(engine.getResult()).toMatchObject({
            completed: false,
            endReason: 'stopped',
            cursor: 3,
        });
    });

    it('restarts cleanly with new text', () => {
        const { clock, advance } = fakeClock();
        const engine = new TypingEngine('abc', untimed, clock);

        typeText(engine, 'ab', advance);
        engine.restart('xyz');

        const snapshot = engine.getSnapshot();
        expect(snapshot.status).toBe('idle');
        expect(snapshot.target).toBe('xyz');
        expect(snapshot.cursor).toBe(0);
        expect(engine.getLog()).toEqual([]);
    });

    it('notifies subscribers on every change', () => {
        const engine = new TypingEngine('ab', untimed, fakeClock().clock);
        let calls = 0;
        const unsubscribe = engine.subscribe(() => {
            calls += 1;
        });

        engine.input({ kind: 'char', char: 'a' });
        unsubscribe();
        engine.input({ kind: 'char', char: 'b' });

        expect(calls).toBe(1);
    });

    it('keeps the snapshot object stable between changes (for useSyncExternalStore)', () => {
        const engine = new TypingEngine('ab', untimed, fakeClock().clock);

        expect(engine.getSnapshot()).toBe(engine.getSnapshot());
    });
});
