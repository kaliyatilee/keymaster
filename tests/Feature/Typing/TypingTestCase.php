<?php

namespace Tests\Feature\Typing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class TypingTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Irregular, human-like gaps between keys (milliseconds).
     */
    protected const HUMAN_GAPS = [180, 240, 205, 270, 160, 230, 195];

    /**
     * @param  array<string, mixed>  $request
     * @return array{id: string, text: string, rules: array<string, mixed>}
     */
    protected function startSession(User $user, array $request): array
    {
        $response = $this->actingAs($user)->postJson(route('typing-sessions.store'), $request)->assertCreated();

        return $response->json('session');
    }

    /**
     * Types $text perfectly (or with $mistakes at the given indexes).
     *
     * @param  list<int>  $mistakes
     * @param  list<int>  $gaps
     * @return list<array<int, mixed>>
     */
    protected function typeLog(string $text, array $mistakes = [], array $gaps = self::HUMAN_GAPS): array
    {
        $events = [];
        $t = 0;

        foreach (mb_str_split($text) as $i => $char) {
            $events[] = [$t, 'c', in_array($i, $mistakes, true) ? ($char === 'x' ? 'y' : 'x') : $char];
            $t += $gaps[$i % count($gaps)];
        }

        return $events;
    }

    /**
     * Submits after advancing the clock past the log's duration, as a real
     * learner's browser would.
     *
     * @param  list<array<int, mixed>>  $events
     */
    protected function submit(User $user, string $sessionId, array $events, array $extra = []): TestResponse
    {
        $lastT = $events === [] ? 0 : (int) end($events)[0];
        $this->travel($lastT + 1500)->milliseconds();

        return $this->actingAs($user)->postJson(
            route('typing-sessions.attempt', $sessionId),
            ['events' => $events, ...$extra],
        );
    }
}
