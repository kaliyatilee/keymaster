import { useEffect, useMemo, useSyncExternalStore } from 'react';
import type { TypingRules } from '../engine';
import { TypingEngine } from '../engine';

const IDLE_RULES: TypingRules = {
    backspace: 'allowed',
    timeLimitMs: null,
    allowPause: false,
};

/**
 * Binds one TypingEngine to React. The engine owns all state; React only
 * re-renders when the engine publishes a new snapshot.
 */
export function useTypingEngine(text: string, rules: TypingRules | null) {
    const engine = useMemo(() => new TypingEngine('', IDLE_RULES), []);

    useEffect(() => {
        engine.restart(text, rules ?? IDLE_RULES);
    }, [engine, text, rules]);

    const snapshot = useSyncExternalStore(
        engine.subscribe,
        engine.getSnapshot,
        engine.getSnapshot,
    );

    useEffect(() => {
        if (snapshot.status !== 'running') {
            return;
        }

        const timer = window.setInterval(() => engine.tick(), 100);

        return () => window.clearInterval(timer);
    }, [engine, snapshot.status]);

    return { engine, snapshot };
}
