import type { EngineSnapshot } from '../engine';
import { Progress } from '@/components/ui/progress';

export function formatTime(ms: number): string {
    const total = Math.ceil(ms / 1000);
    const minutes = Math.floor(total / 60);
    const seconds = total % 60;

    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
}

export function StatsBar({ snapshot }: { snapshot: EngineSnapshot }) {
    const { metrics, remainingMs, progress } = snapshot;
    const timer = remainingMs !== null ? remainingMs : metrics.elapsedMs;

    return (
        <div className="space-y-3">
            <dl className="grid grid-cols-3 gap-3 text-center sm:max-w-md">
                <div className="rounded-xl bg-muted/60 px-3 py-2">
                    <dt className="text-xs text-muted-foreground">
                        {remainingMs !== null ? 'Time left' : 'Time'}
                    </dt>
                    <dd className="text-2xl font-semibold tabular-nums">
                        {formatTime(timer)}
                    </dd>
                </div>
                <div className="rounded-xl bg-muted/60 px-3 py-2">
                    <dt className="text-xs text-muted-foreground">WPM</dt>
                    <dd className="text-2xl font-semibold tabular-nums">
                        {Math.round(metrics.netWpm)}
                    </dd>
                </div>
                <div className="rounded-xl bg-muted/60 px-3 py-2">
                    <dt className="text-xs text-muted-foreground">Accuracy</dt>
                    <dd className="text-2xl font-semibold tabular-nums">
                        {metrics.accuracy === null
                            ? '—'
                            : `${Math.round(metrics.accuracy)}%`}
                    </dd>
                </div>
            </dl>
            <Progress
                value={Math.round(progress * 100)}
                label="Progress through the text"
            />
        </div>
    );
}
