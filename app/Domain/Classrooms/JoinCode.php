<?php

namespace App\Domain\Classrooms;

use App\Models\Classroom;

/**
 * Eight characters from an alphabet without look-alikes (no 0/O, 1/I/L),
 * so codes are easy to read aloud and copy from a board.
 */
final class JoinCode
{
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const LENGTH = 8;

    public static function generate(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Classroom::withTrashed()->where('join_code', $code)->exists());

        return $code;
    }

    public static function normalise(string $input): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $input));
    }
}
