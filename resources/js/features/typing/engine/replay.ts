import { accuracy, wpm } from './scoring';
import { codePointLength } from './text';
import type { LogEvent, ReplayResult, ReplayState, TypingRules } from './types';

export class InvalidLogError extends Error {}

export function initialState(): ReplayState {
    return {
        cursor: 0,
        charStates: [],
        charsTyped: 0,
        charsCorrect: 0,
        charsIncorrect: 0,
        corrections: 0,
        firstT: null,
        lastT: null,
        endT: null,
        pausedMs: 0,
        pauseStartedAt: null,
        endReason: null,
        missedKeys: {},
    };
}

/** Active (unpaused) typing time at moment t. */
function activeAt(state: ReplayState, t: number): number {
    if (state.firstT === null) {
        return 0;
    }

    const openPause =
        state.pauseStartedAt !== null ? t - state.pauseStartedAt : 0;

    return t - state.firstT - state.pausedMs - openPause;
}

/**
 * Applies one event. Mutates and returns `state`. The browser engine and
 * the server replayer run exactly this logic.
 */
export function applyEvent(
    state: ReplayState,
    target: string,
    rules: TypingRules,
    event: LogEvent,
): ReplayState {
    if (state.endReason !== null) {
        return state;
    }

    const [t, kind] = event;

    if (!Number.isInteger(t) || t < 0) {
        throw new InvalidLogError('Event time must be a non-negative integer.');
    }

    if (state.lastT !== null && t < state.lastT) {
        throw new InvalidLogError('Event times must not go backwards.');
    }

    // A time limit ends the attempt at exactly the limit, even if the
    // next event arrives later.
    if (
        rules.timeLimitMs !== null &&
        state.firstT !== null &&
        state.pauseStartedAt === null &&
        activeAt(state, t) >= rules.timeLimitMs
    ) {
        state.endT = state.firstT + state.pausedMs + rules.timeLimitMs;
        state.endReason = 'time';
        state.lastT = t;

        return state;
    }

    state.lastT = t;

    switch (kind) {
        case 'c': {
            const char = event[2];

            if (typeof char !== 'string' || codePointLength(char) !== 1) {
                throw new InvalidLogError(
                    'A character event must hold exactly one character.',
                );
            }

            if (state.pauseStartedAt !== null) {
                throw new InvalidLogError('Typing while paused.');
            }

            if (state.cursor >= target.length) {
                return state;
            }

            if (state.firstT === null) {
                state.firstT = t;
            }

            const expected = target[state.cursor];
            state.charsTyped += 1;

            if (char === expected) {
                state.charsCorrect += 1;
                state.charStates[state.cursor] = 'correct';
            } else {
                state.charsIncorrect += 1;
                state.charStates[state.cursor] = 'incorrect';
                state.missedKeys[expected] =
                    (state.missedKeys[expected] ?? 0) + 1;
            }

            state.cursor += 1;

            if (state.cursor >= target.length) {
                state.endT = t;
                state.endReason = 'finished';
            }

            return state;
        }

        case 'b': {
            if (state.pauseStartedAt !== null) {
                throw new InvalidLogError('Typing while paused.');
            }

            if (state.cursor === 0 || rules.backspace === 'blocked') {
                return state;
            }

            if (
                rules.backspace === 'errors_only' &&
                state.charStates[state.cursor - 1] !== 'incorrect'
            ) {
                return state;
            }

            state.cursor -= 1;
            state.charStates.length = state.cursor;
            state.corrections += 1;

            return state;
        }

        case 'p': {
            if (
                rules.allowPause &&
                state.firstT !== null &&
                state.pauseStartedAt === null
            ) {
                state.pauseStartedAt = t;
            }

            return state;
        }

        case 'r': {
            if (state.pauseStartedAt !== null) {
                state.pausedMs += t - state.pauseStartedAt;
                state.pauseStartedAt = null;
            }

            return state;
        }

        case 'e': {
            if (state.pauseStartedAt !== null) {
                state.pausedMs += t - state.pauseStartedAt;
                state.pauseStartedAt = null;
            }

            if (state.firstT !== null) {
                const limitEnd =
                    rules.timeLimitMs !== null
                        ? state.firstT + state.pausedMs + rules.timeLimitMs
                        : Number.POSITIVE_INFINITY;
                state.endT = Math.min(t, limitEnd);
                state.endReason = t >= limitEnd ? 'time' : 'stopped';
            } else {
                state.endReason = 'stopped';
            }

            return state;
        }

        default:
            throw new InvalidLogError(`Unknown event kind "${String(kind)}".`);
    }
}

/** Elapsed active typing time once the attempt is over (or so far). */
export function elapsedMs(state: ReplayState): number {
    if (state.firstT === null) {
        return 0;
    }

    const end = state.endT ?? state.lastT ?? state.firstT;

    return Math.max(0, end - state.firstT - state.pausedMs);
}

export function summarise(state: ReplayState): ReplayResult {
    const elapsed = elapsedMs(state);

    return {
        charsTyped: state.charsTyped,
        charsCorrect: state.charsCorrect,
        charsIncorrect: state.charsIncorrect,
        corrections: state.corrections,
        elapsedMs: elapsed,
        grossWpm: wpm(state.charsTyped, elapsed),
        netWpm: wpm(state.charsCorrect, elapsed),
        accuracy: accuracy(state.charsCorrect, state.charsTyped),
        completed: state.endReason === 'finished' || state.endReason === 'time',
        endReason: state.endReason,
        cursor: state.cursor,
    };
}

/** Replays a whole log from the start. */
export function replay(
    target: string,
    rules: TypingRules,
    events: LogEvent[],
): ReplayResult {
    const state = initialState();

    for (const event of events) {
        applyEvent(state, target, rules, event);
    }

    return summarise(state);
}
