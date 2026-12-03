import type { TypingRules } from '../engine';

export type SessionRequest =
    | { type: 'practice'; mode: string }
    | { type: 'test'; duration: number }
    | { type: 'lesson'; lesson_id: number }
    | { type: 'custom'; text: string }
    | { type: 'challenge'; challenge: string }
    | { type: 'assignment'; assignment_id: number }
    | { type: 'competition'; competition_id: number }
    | { type: 'certificate' };

export type Rewards = {
    xp: { key: string; label: string; amount: number }[];
    totalXp: number;
    levelUp: { number: number; name: string } | null;
    achievements: {
        key: string;
        name: string;
        description: string;
        icon: string;
    }[];
    streak: { current: number; extended: boolean } | null;
    dailyGoalMet: boolean;
    leaderboard: { board: string; rank: number } | null;
};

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
          rewards: Rewards | null;
      }
    | {
          status: 'rejected' | 'empty' | 'unavailable';
          message: string;
          flags?: string[];
      };
