/**
 * Scoring as documented in docs/SCORING.md.
 *
 *   gross WPM = chars typed   / 5 / elapsed minutes
 *   net WPM   = chars correct / 5 / elapsed minutes
 *   accuracy  = chars correct / chars typed * 100
 *
 * Everything is computed from integer counts and milliseconds and rounded
 * half-up to two decimals with integer arithmetic, so PHP and TypeScript
 * always agree to the last digit.
 */

/** Attempts shorter than this score 0 WPM and earn nothing. */
export const MIN_SCORABLE_MS = 1000;

/** round(a / b) half-up for non-negative integers, b > 0. */
export function roundDiv(a: number, b: number): number {
    return Math.floor((2 * a + b) / (2 * b));
}

/** WPM to two decimals. chars / 5 / (ms / 60000) = chars * 12000 / ms. */
export function wpm(chars: number, elapsedMs: number): number {
    if (elapsedMs < MIN_SCORABLE_MS || chars <= 0) {
        return 0;
    }

    return roundDiv(chars * 1_200_000, elapsedMs) / 100;
}

/** Accuracy percentage to two decimals, or null when nothing was typed. */
export function accuracy(correct: number, typed: number): number | null {
    if (typed <= 0) {
        return null;
    }

    return roundDiv(correct * 10_000, typed) / 100;
}
