<?php

namespace Tests\Unit\Typing;

use App\Domain\Typing\AttemptValidator;
use App\Domain\Typing\AttemptVerdict;
use App\Domain\Typing\Replay\LogReplayer;
use App\Domain\Typing\Replay\TypingRules;
use PHPUnit\Framework\TestCase;

class AttemptValidatorTest extends TestCase
{
    /** Long enough that even a 10 ms-per-key script runs past one second. */
    private const TEXT = 'the quick brown fox jumps over the lazy dog and keeps running far away '
        .'then it rests under a tall green tree while the sun slowly sets in the west ';

    /**
     * @param  list<int>  $gaps  repeated in order
     * @return list<array<int, mixed>>
     */
    private function log(array $gaps): array
    {
        $events = [];
        $t = 0;

        foreach (mb_str_split(self::TEXT) as $i => $char) {
            $events[] = [$t, 'c', $char];
            $t += $gaps[$i % count($gaps)];
        }

        return $events;
    }

    private function verdict(array $events, int $sessionAgeMs = 600_000): AttemptVerdict
    {
        $result = LogReplayer::run(self::TEXT, new TypingRules, $events);

        return (new AttemptValidator)->validate($result, $events, mb_strlen(self::TEXT), $sessionAgeMs);
    }

    public function test_human_typing_is_valid()
    {
        $this->assertSame(AttemptVerdict::VALID, $this->verdict($this->log([180, 240, 205, 270, 160, 230]))->status);
    }

    public function test_scripted_typing_is_flagged()
    {
        $verdict = $this->verdict($this->log([10]));

        $this->assertSame(AttemptVerdict::FLAGGED, $verdict->status);
        $this->assertContains('implausible_speed', $verdict->flags);
        $this->assertContains('keys_too_fast', $verdict->flags);
        $this->assertContains('robotic_rhythm', $verdict->flags);
    }

    public function test_perfectly_even_rhythm_is_flagged_even_at_normal_speed()
    {
        $this->assertSame(['robotic_rhythm'], $this->verdict($this->log([150]))->flags);
    }

    public function test_logs_longer_than_the_session_are_rejected()
    {
        $events = $this->log([200]);

        $this->assertTrue($this->verdict($events, sessionAgeMs: 1_000)->isRejected());
    }

    public function test_absurdly_long_logs_are_rejected()
    {
        $events = array_fill(0, mb_strlen(self::TEXT) * 4 + 201, [0, 'p']);

        $this->assertSame(['too_many_events'], $this->verdict($events)->flags);
    }
}
