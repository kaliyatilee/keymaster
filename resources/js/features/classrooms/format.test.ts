import { describe, expect, it } from 'vitest';
import {
    isoToLocalInput,
    localInputToIso,
    relativeTime,
    submissionLabel,
} from './format';

describe('classroom formatting', () => {
    it('round-trips datetime-local values through ISO', () => {
        const local = isoToLocalInput(new Date(2026, 11, 3, 9, 5));

        expect(local).toBe('2026-12-03T09:05');
        expect(isoToLocalInput(new Date(localInputToIso(local)))).toBe(local);
        expect(localInputToIso('')).toBe('');
    });

    it('describes times relative to now', () => {
        const now = Date.UTC(2026, 11, 3, 12);

        expect(
            relativeTime(new Date(now + 3 * 86_400_000).toISOString(), now),
        ).toMatch(/3 days/);
        expect(
            relativeTime(new Date(now - 2 * 3_600_000).toISOString(), now),
        ).toMatch(/2 hours ago/);
    });

    it('labels submission states', () => {
        expect(submissionLabel(null)).toBe('Not started');
        expect(submissionLabel({ status: 'met_target' })).toBe('Target met');
        expect(submissionLabel({ status: 'late' })).toBe('Met late');
        expect(submissionLabel({ status: 'attempted' })).toBe('In progress');
    });
});
