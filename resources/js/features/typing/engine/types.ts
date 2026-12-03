/**
 * Shared contract between the browser engine and the server
 * (App\Domain\Typing\Replay\LogReplayer). Change both together and keep
 * tests/fixtures/scoring passing in Vitest and PHPUnit.
 */

export type BackspaceMode = 'allowed' | 'blocked' | 'errors_only';

export type TypingRules = {
    backspace: BackspaceMode;
    /** null = the attempt ends when the text is finished. */
    timeLimitMs: number | null;
    allowPause: boolean;
};

/**
 * One recorded event: [ms since the first keystroke, kind, character].
 *  - 'c' a typed character (exactly one character, already normalised)
 *  - 'b' backspace
 *  - 'p' pause, 'r' resume
 *  - 'e' end (time limit reached or the learner stopped)
 */
export type LogEvent =
    | [t: number, kind: 'c', char: string]
    | [t: number, kind: 'b' | 'p' | 'r' | 'e'];

export type CharState = 'pending' | 'correct' | 'incorrect';

export type EndReason = 'finished' | 'time' | 'stopped';

export type Metrics = {
    charsTyped: number;
    charsCorrect: number;
    charsIncorrect: number;
    corrections: number;
    elapsedMs: number;
    grossWpm: number;
    netWpm: number;
    /** null when nothing was typed. */
    accuracy: number | null;
};

export type ReplayState = {
    cursor: number;
    charStates: CharState[];
    charsTyped: number;
    charsCorrect: number;
    charsIncorrect: number;
    corrections: number;
    firstT: number | null;
    lastT: number | null;
    endT: number | null;
    pausedMs: number;
    pauseStartedAt: number | null;
    endReason: EndReason | null;
    /** Per-key mistakes: the expected character -> count. */
    missedKeys: Record<string, number>;
};

export type ReplayResult = Metrics & {
    completed: boolean;
    endReason: EndReason | null;
    cursor: number;
};
