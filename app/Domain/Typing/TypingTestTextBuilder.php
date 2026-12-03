<?php

namespace App\Domain\Typing;

use App\Domain\Content\TextNormaliser;
use App\Models\TextPassage;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Builds the text for a timed typing test from the active system passages,
 * long enough that even a very fast typist cannot run out.
 */
final class TypingTestTextBuilder
{
    /** Enough text for 200 WPM for the whole test. */
    public function lengthFor(int $durationSeconds): int
    {
        return max(400, (int) ceil($durationSeconds / 60 * 200 * 5));
    }

    public function build(int $durationSeconds): string
    {
        /** @var Collection<int, TextPassage> $passages */
        $passages = TextPassage::query()
            ->where('source', 'system')
            ->where('status', 'active')
            ->get(['id', 'body']);

        if ($passages->isEmpty()) {
            throw new RuntimeException('No typing test passages are available. Run the CourseCatalogSeeder.');
        }

        $needed = $this->lengthFor($durationSeconds);
        $parts = [];
        $length = 0;

        while ($length < $needed) {
            foreach ($passages->shuffle() as $passage) {
                $parts[] = $passage->body;
                $length += mb_strlen($passage->body) + 1;

                if ($length >= $needed) {
                    break;
                }
            }
        }

        return TextNormaliser::normalise(implode(' ', $parts));
    }
}
