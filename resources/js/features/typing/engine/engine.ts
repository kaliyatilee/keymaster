import { applyEvent, elapsedMs, initialState, summarise } from './replay';
import { accuracy, wpm } from './scoring';
import type {
    CharState,
    LogEvent,
    Metrics,
    ReplayResult,
    ReplayState,
    TypingRules,
} from './types';

export type Clock = () => number;

export type EngineStatus = 'idle' | 'running' | 'paused' | 'finished';

export type EngineSnapshot = {
    status: EngineStatus;
    target: string;
    cursor: number;
    charStates: readonly CharState[];
    metrics: Metrics;
    /** Milliseconds left for timed attempts, else null. */
    remainingMs: number | null;
    progress: number;
};

export type EngineInput =
    | { kind: 'char'; char: string }
    | { kind: 'backspace' };

const defaultClock: Clock = () => performance.now();

/**
 * The typing engine. Plain TypeScript with no React or network code.
 *
 * Every input is recorded as a log event and applied with the same reducer
 * the server uses to recompute the official result, so what the learner
 * sees and what is stored always match.
 */
export class TypingEngine {
    private state: ReplayState = initialState();
    private log: LogEvent[] = [];
    private origin: number | null = null;
    private listeners = new Set<() => void>();
    private snapshot: EngineSnapshot;

    constructor(
        private target: string,
        private rules: TypingRules,
        private readonly clock: Clock = defaultClock,
    ) {
        this.snapshot = this.buildSnapshot();
    }

    subscribe = (listener: () => void): (() => void) => {
        this.listeners.add(listener);

        return () => this.listeners.delete(listener);
    };

    getSnapshot = (): EngineSnapshot => this.snapshot;

    getLog(): LogEvent[] {
        return [...this.log];
    }

    getResult(): ReplayResult {
        return summarise(this.state);
    }

    get status(): EngineStatus {
        if (this.state.endReason !== null) {
            return 'finished';
        }

        if (this.state.firstT === null) {
            return 'idle';
        }

        return this.state.pauseStartedAt !== null ? 'paused' : 'running';
    }

    input(input: EngineInput): void {
        const status = this.status;

        if (status === 'finished' || status === 'paused') {
            return;
        }

        if (input.kind === 'backspace' && status === 'idle') {
            return;
        }

        if (this.origin === null) {
            this.origin = this.clock();
        }

        // Enforce the time limit before accepting a late key.
        this.tick(false);

        if (this.status === 'finished') {
            this.emit();

            return;
        }

        const t = this.now();
        this.record(input.kind === 'char' ? [t, 'c', input.char] : [t, 'b']);
    }

    pause(): void {
        if (this.rules.allowPause && this.status === 'running') {
            this.record([this.now(), 'p']);
        }
    }

    resume(): void {
        if (this.status === 'paused') {
            this.record([this.now(), 'r']);
        }
    }

    /** Ends the attempt early (the learner pressed Stop). */
    stop(): void {
        if (this.status === 'running' || this.status === 'paused') {
            this.record([this.now(), 'e']);
        }
    }

    /**
     * Call regularly (e.g. every 100 ms) so timed attempts end on time and
     * the live numbers refresh.
     */
    tick(notify = true): void {
        if (this.status === 'running' && this.rules.timeLimitMs !== null) {
            const firstT = this.state.firstT ?? 0;
            const limitAt =
                firstT + this.state.pausedMs + this.rules.timeLimitMs;

            if (this.now() >= limitAt) {
                this.record([limitAt, 'e'], notify);

                return;
            }
        }

        if (notify && this.status === 'running') {
            this.emit();
        }
    }

    /** Start again, optionally with new text or rules. */
    restart(target?: string, rules?: TypingRules): void {
        if (target !== undefined) {
            this.target = target;
        }

        if (rules !== undefined) {
            this.rules = rules;
        }

        this.state = initialState();
        this.log = [];
        this.origin = null;
        this.emit();
    }

    private now(): number {
        if (this.origin === null) {
            return 0;
        }

        return Math.max(
            Math.round(this.clock() - this.origin),
            this.state.lastT ?? 0,
        );
    }

    private record(event: LogEvent, notify = true): void {
        this.log.push(event);
        applyEvent(this.state, this.target, this.rules, event);

        if (notify) {
            this.emit();
        }
    }

    private emit(): void {
        this.snapshot = this.buildSnapshot();
        this.listeners.forEach((listener) => listener());
    }

    private liveElapsed(): number {
        const s = this.state;

        if (s.firstT === null) {
            return 0;
        }

        if (s.endReason !== null) {
            return elapsedMs(s);
        }

        const now = this.now();
        const openPause =
            s.pauseStartedAt !== null ? now - s.pauseStartedAt : 0;
        const active = now - s.firstT - s.pausedMs - openPause;

        return Math.max(
            0,
            this.rules.timeLimitMs !== null
                ? Math.min(active, this.rules.timeLimitMs)
                : active,
        );
    }

    private buildSnapshot(): EngineSnapshot {
        const s = this.state;
        const elapsed = this.liveElapsed();

        return {
            status: this.status,
            target: this.target,
            cursor: s.cursor,
            charStates: [...s.charStates],
            metrics: {
                charsTyped: s.charsTyped,
                charsCorrect: s.charsCorrect,
                charsIncorrect: s.charsIncorrect,
                corrections: s.corrections,
                elapsedMs: elapsed,
                grossWpm: wpm(s.charsTyped, elapsed),
                netWpm: wpm(s.charsCorrect, elapsed),
                accuracy: accuracy(s.charsCorrect, s.charsTyped),
            },
            remainingMs:
                this.rules.timeLimitMs !== null
                    ? Math.max(0, this.rules.timeLimitMs - elapsed)
                    : null,
            progress:
                this.target.length > 0 ? s.cursor / this.target.length : 0,
        };
    }
}
