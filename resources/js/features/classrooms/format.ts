import type { CompetitionPhase, StudentFlag, Submission } from './types';

export const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

export const textareaClass =
    'min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

export function formatDateTime(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

export function formatDate(iso: string | null): string {
    return iso ? new Date(iso).toLocaleDateString() : '—';
}

export function formatNumber(value: number | null, suffix = ''): string {
    return value === null ? '—' : `${value}${suffix}`;
}

/** "in 3 days", "2 hours ago": for due dates and windows. */
export function relativeTime(iso: string, now = Date.now()): string {
    const diff = new Date(iso).getTime() - now;
    const abs = Math.abs(diff);
    const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['day', 86_400_000],
        ['hour', 3_600_000],
        ['minute', 60_000],
    ];

    for (const [unit, ms] of units) {
        if (abs >= ms) {
            return rtf.format(Math.round(diff / ms), unit);
        }
    }

    return rtf.format(0, 'minute');
}

/** Converts a datetime-local value (viewer's time) to an ISO string. */
export function localInputToIso(value: string): string {
    return value ? new Date(value).toISOString() : '';
}

/** The value for a datetime-local input, in the viewer's time. */
export function isoToLocalInput(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export const flagLabels: Record<StudentFlag, string> = {
    slow: 'Below class speed',
    low_accuracy: 'Low accuracy',
    inactive: 'Inactive 7+ days',
};

export const phaseLabels: Record<CompetitionPhase, string> = {
    upcoming: 'Upcoming',
    live: 'Live now',
    finished: 'Finished',
    cancelled: 'Cancelled',
};

export function submissionLabel(
    submission: Pick<Submission, 'status'> | null | undefined,
): string {
    switch (submission?.status) {
        case 'met_target':
            return 'Target met';
        case 'late':
            return 'Met late';
        case 'attempted':
            return 'In progress';
        default:
            return 'Not started';
    }
}
