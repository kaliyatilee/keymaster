<?php

namespace Tests\Unit\Typing;

use App\Domain\Content\TextNormaliser;
use PHPUnit\Framework\TestCase;

class TextNormaliserTest extends TestCase
{
    public function test_smart_punctuation_and_whitespace_are_normalised()
    {
        $this->assertSame(
            "It's \"fine\" - really...\n\nNext line",
            TextNormaliser::normalise("  It\u{2019}s \u{201C}fine\u{201D} \u{2014} really\u{2026}\r\n\r\n\r\n\tNext   line  "),
        );
    }

    public function test_characters_a_keyboard_cannot_type_are_removed()
    {
        $this->assertSame('Hello world', TextNormaliser::normalise("Hello \u{1F600}world"));
    }

    public function test_accents_are_composed()
    {
        $this->assertSame("Caf\u{00E9}", TextNormaliser::normalise("Cafe\u{0301}"));
    }
}
