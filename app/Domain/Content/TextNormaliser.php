<?php

namespace App\Domain\Content;

/**
 * Normalises any text before it is used for typing, so the target only
 * contains characters a learner can produce on a normal keyboard. The
 * browser applies the same character mapping to what is typed.
 */
final class TextNormaliser
{
    /** @var array<string, string> */
    private const REPLACEMENTS = [
        "\r\n" => "\n",
        "\r" => "\n",
        "\t" => ' ',
        "\u{00A0}" => ' ',
        "\u{2018}" => "'",
        "\u{2019}" => "'",
        "\u{201A}" => "'",
        "\u{201C}" => '"',
        "\u{201D}" => '"',
        "\u{201E}" => '"',
        "\u{2013}" => '-',
        "\u{2014}" => '-',
        "\u{2026}" => '...',
    ];

    public static function normalise(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $text = (string) \Normalizer::normalize($text, \Normalizer::FORM_C);
        }

        $text = strtr($text, self::REPLACEMENTS);

        // Keep the Basic Multilingual Plane only (no emoji or other symbols a
        // keyboard cannot type), so the browser and server index text the same way.
        $text = (string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text);

        // Drop control characters other than line breaks.
        $text = (string) preg_replace('/[^\P{C}\n]/u', '', $text);

        // Trim each line, collapse runs of spaces and blank lines.
        $lines = array_map(fn (string $line) => (string) preg_replace('/ {2,}/', ' ', trim($line)), explode("\n", $text));
        $text = implode("\n", $lines);
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}
