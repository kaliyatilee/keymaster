import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { InvalidLogError, replay } from '../replay';
import type { LogEvent, TypingRules } from '../types';

type Fixture = {
    name: string;
    target: string;
    rules: TypingRules;
    events: LogEvent[];
    expected: Record<string, unknown> & { error?: boolean };
};

const dir = join(process.cwd(), 'tests/fixtures/scoring');
const fixtures: Fixture[] = readdirSync(dir)
    .filter((file) => file.endsWith('.json'))
    .sort()
    .map(
        (file) => JSON.parse(readFileSync(join(dir, file), 'utf8')) as Fixture,
    );

describe('shared scoring fixtures (also run by PHPUnit)', () => {
    it('finds the fixtures', () => {
        expect(fixtures.length).toBeGreaterThan(10);
    });

    it.each(fixtures.map((f) => [f.name, f] as const))(
        '%s',
        (_name, fixture) => {
            if (fixture.expected.error) {
                expect(() =>
                    replay(fixture.target, fixture.rules, fixture.events),
                ).toThrow(InvalidLogError);

                return;
            }

            expect(
                replay(fixture.target, fixture.rules, fixture.events),
            ).toEqual(fixture.expected);
        },
    );
});
