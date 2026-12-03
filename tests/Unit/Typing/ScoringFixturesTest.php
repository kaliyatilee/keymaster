<?php

namespace Tests\Unit\Typing;

use App\Domain\Typing\Replay\InvalidLogException;
use App\Domain\Typing\Replay\LogReplayer;
use App\Domain\Typing\Replay\TypingRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The same fixtures run in Vitest against the TypeScript engine
 * (resources/js/features/typing/engine/__tests__/fixtures.test.ts), which
 * guarantees the browser and the server score identically.
 */
class ScoringFixturesTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function fixtures(): iterable
    {
        foreach (glob(__DIR__.'/../../fixtures/scoring/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

            yield $fixture['name'] => [$fixture];
        }
    }

    public function test_fixtures_exist(): void
    {
        $this->assertGreaterThan(10, iterator_count(self::fixtures()));
    }

    /**
     * @param  array<string, mixed>  $fixture
     */
    #[DataProvider('fixtures')]
    public function test_replay_matches_fixture(array $fixture): void
    {
        $rules = TypingRules::fromArray($fixture['rules']);

        if (! empty($fixture['expected']['error'])) {
            $this->expectException(InvalidLogException::class);
            LogReplayer::run($fixture['target'], $rules, $fixture['events']);

            return;
        }

        $expected = $fixture['expected'];

        foreach (['grossWpm', 'netWpm', 'accuracy'] as $key) {
            if ($expected[$key] !== null) {
                $expected[$key] = (float) $expected[$key];
            }
        }

        $this->assertSame($expected, LogReplayer::run($fixture['target'], $rules, $fixture['events'])->toArray());
    }
}
