import type { TypingRules } from '../engine';

export type SessionRequest =
    | { type: 'practice'; mode: string }
    | { type: 'test'; duration: number }
    | { type: 'lesson'; lesson_id: number }
    | { type: 'custom'; text: string };

export type IssuedSession = {
    id: string;
    text: string;
    rules: TypingRules;
    expiresAt: string;
};

export type SavedAttempt = {
    id: number;
    netWpm: number;
    grossWpm: number;
    accuracy: number | null;
    elapsedMs: number;
    charsTyped: number;
    charsCorrect: number;
    charsIncorrect: number;
    corrections: number;
    completed: boolean;
    validationStatus: 'valid' | 'flagged' | 'rejected';
    createdAt: string;
};

export type SubmitResponse =
    | {
          status: 'recorded';
          attempt: SavedAttempt;
          flags: string[];
          missedKeys: Record<string, number>;
          personalBest: boolean;
          lesson: {
              passed: boolean;
              passedNow: boolean;
              passingAccuracy: number;
              targetWpm: number;
              nextLessonUrl: string | null;
          } | null;
      }
    | {
          status: 'rejected' | 'empty' | 'unavailable';
          message: string;
          flags?: string[];
      };
