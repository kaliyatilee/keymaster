<?php

namespace App\Domain\Typing;

use App\Models\Lesson;
use App\Models\TypingAttempt;
use App\Models\TypingSession;

/**
 * Turns sessions and attempts into the arrays the pages receive.
 */
final class TypingPresenter
{
    public const MODE_LABELS = [
        'home_row' => 'Home row',
        'top_row' => 'Top row',
        'bottom_row' => 'Bottom row',
        'keys' => 'Individual keys',
        'finger_placement' => 'Finger placement',
        'words' => 'Words',
        'sentences' => 'Sentences',
        'paragraphs' => 'Paragraphs',
        'numbers' => 'Numbers',
        'punctuation' => 'Punctuation',
        'custom' => 'Custom text',
        'test_15' => '15-second test',
        'test_30' => '30-second test',
        'test_60' => '1-minute test',
        'test_120' => '2-minute test',
    ];

    /**
     * @return array{id: string, text: string, rules: array{backspace: string, timeLimitMs: int|null, allowPause: bool}, expiresAt: string}
     */
    public static function session(TypingSession $session): array
    {
        return [
            'id' => $session->id,
            'text' => $session->content_body,
            'rules' => $session->typingRules()->toArray(),
            'expiresAt' => $session->expires_at->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function attempt(TypingAttempt $attempt, ?string $label = null): array
    {
        return [
            'id' => $attempt->id,
            'label' => $label,
            'contextType' => $attempt->context_type,
            'netWpm' => (float) $attempt->net_wpm,
            'grossWpm' => (float) $attempt->gross_wpm,
            'accuracy' => $attempt->accuracy !== null ? (float) $attempt->accuracy : null,
            'elapsedMs' => $attempt->elapsed_ms,
            'charsTyped' => $attempt->chars_typed,
            'charsCorrect' => $attempt->chars_correct,
            'charsIncorrect' => $attempt->chars_incorrect,
            'corrections' => $attempt->corrections,
            'completed' => $attempt->completed,
            'validationStatus' => $attempt->validation_status,
            'createdAt' => $attempt->created_at->toISOString(),
        ];
    }

    public static function label(?string $mode, ?Lesson $lesson = null): string
    {
        if ($lesson !== null) {
            return $lesson->title;
        }

        return self::MODE_LABELS[$mode ?? ''] ?? 'Practice';
    }
}
