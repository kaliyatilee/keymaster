export type ChallengeSummary = {
    slug: string;
    title: string;
    description: string | null;
    category: 'daily' | 'weekly' | 'monthly';
    durationSeconds: number;
    minAccuracy: number;
    xpReward: number;
    open: boolean;
    expiresAt: string;
    attempts: number;
    qualified: boolean;
    bestWpm: number | null;
    rank: number | null;
    participants: number;
};

export function timeLeft(iso: string): string {
    const ms = new Date(iso).getTime() - Date.now();

    if (ms <= 0) {
        return 'Closed';
    }

    const hours = Math.floor(ms / 3_600_000);

    if (hours >= 48) {
        return `${Math.floor(hours / 24)} days left`;
    }

    if (hours >= 1) {
        return `${hours} h left`;
    }

    return `${Math.max(1, Math.floor(ms / 60_000))} min left`;
}
