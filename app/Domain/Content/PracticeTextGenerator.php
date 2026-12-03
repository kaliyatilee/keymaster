<?php

namespace App\Domain\Content;

use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Generates fresh text for free-practice modes. Text is generated on the
 * server and stored on the typing session, so the browser never chooses
 * what it is scored against.
 */
final class PracticeTextGenerator
{
    public const MODES = [
        'home_row', 'top_row', 'bottom_row', 'words', 'sentences',
        'paragraphs', 'numbers', 'punctuation',
    ];

    /** Home-row-only words (a s d f g h j k l). */
    private const HOME_ROW_WORDS = [
        'a', 'add', 'ads', 'all', 'alas', 'ash', 'ask', 'asks', 'dad', 'dads', 'fad', 'fads',
        'fall', 'falls', 'flag', 'flags', 'flask', 'gag', 'gal', 'gas', 'glad', 'glass',
        'had', 'half', 'hall', 'has', 'hash', 'jag', 'lad', 'lads', 'lag', 'lash', 'lass',
        'sad', 'salad', 'sash', 'shall', 'slag', 'slash', 'flash', 'dash', 'gash',
    ];

    /** Top row with home row support. */
    private const TOP_ROW_WORDS = [
        'quiet', 'quite', 'write', 'tree', 'power', 'tower', 'pretty', 'type', 'their',
        'tire', 'wire', 'quit', 'pour', 'route', 'your', 'equip', 'proud', 'rope', 'yet',
        'were', 'water', 'paper', 'pipe', 'riot', 'trip', 'pot', 'top', 'puppy', 'troop',
        'outer', 'eight', 'father', 'great', 'field', 'shirt', 'story', 'world', 'sheep',
    ];

    /** Bottom row with home and top row support. */
    private const BOTTOM_ROW_WORDS = [
        'zinc', 'box', 'cave', 'van', 'bin', 'man', 'mix', 'calm', 'climb', 'novel', 'zebra',
        'number', 'combine', 'example', 'machine', 'brave', 'vacuum', 'cabin', 'magnet',
        'banana', 'minimum', 'vaccine', 'balance', 'common', 'member', 'cinema', 'buzz',
        'exam', 'lemon', 'bench', 'clever', 'basic', 'moment', 'native', 'zoom', 'oxen',
    ];

    private const COMMON_WORDS = [
        'the', 'of', 'and', 'to', 'in', 'is', 'you', 'that', 'it', 'he', 'was', 'for', 'on',
        'are', 'as', 'with', 'his', 'they', 'at', 'be', 'this', 'have', 'from', 'or', 'one',
        'had', 'by', 'word', 'but', 'not', 'what', 'all', 'were', 'we', 'when', 'your', 'can',
        'said', 'there', 'use', 'an', 'each', 'which', 'she', 'do', 'how', 'their', 'if',
        'will', 'up', 'other', 'about', 'out', 'many', 'then', 'them', 'these', 'so', 'some',
        'her', 'would', 'make', 'like', 'him', 'into', 'time', 'has', 'look', 'two', 'more',
        'write', 'go', 'see', 'number', 'no', 'way', 'could', 'people', 'my', 'than', 'first',
        'water', 'been', 'call', 'who', 'its', 'now', 'find', 'long', 'down', 'day', 'did',
        'get', 'come', 'made', 'may', 'part', 'over', 'new', 'sound', 'take', 'only', 'little',
        'work', 'know', 'place', 'year', 'live', 'me', 'back', 'give', 'most', 'very', 'after',
    ];

    private const SENTENCES = [
        'Practice a little every day and your speed will grow.',
        'Keep your eyes on the screen and your fingers on the home row.',
        'The early bird watched the sun rise over the hills.',
        'A steady rhythm is better than short bursts of speed.',
        'She packed her bag, locked the door and caught the bus.',
        'The library opens at nine and closes at five.',
        'Fresh bread from the bakery smells wonderful in the morning.',
        'Good posture helps you type for longer without getting tired.',
        'The river curved gently through the green valley.',
        'He wrote a short letter to thank his teacher.',
        'Our team practised hard and won the final match.',
        'Rain tapped softly against the window all night.',
        'Every expert was once a beginner who kept going.',
        'The market was busy with traders and shoppers.',
        'Clouds gathered quickly, and the wind grew stronger.',
        'Reading a few words ahead helps you type smoothly.',
        'The children planted beans in the school garden.',
        'A calm mind makes fewer mistakes than a hurried one.',
    ];

    private const PUNCTUATION = [
        'Wait! Did you hear that?',
        'Yes, I did; it came from the kitchen.',
        '"Hello," she said, "how are you today?"',
        'Bring three things: a pen, a notebook and water.',
        'It\'s late, isn\'t it?',
        'Stop! Look both ways before you cross.',
        'Well... I suppose we could try again.',
        'The test (which was short) went well.',
        'Can you help me? I\'m a little lost.',
        'First, read the question; then, write your answer.',
        'Wow! That was the best game all season.',
        '"Are we there yet?" asked the boy.',
    ];

    public function generate(string $mode, int $targetLength = 220): string
    {
        $text = match ($mode) {
            'home_row' => $this->fromWords(self::HOME_ROW_WORDS, $targetLength),
            'top_row' => $this->fromWords(self::TOP_ROW_WORDS, $targetLength),
            'bottom_row' => $this->fromWords(self::BOTTOM_ROW_WORDS, $targetLength),
            'words' => $this->fromWords(self::COMMON_WORDS, $targetLength),
            'sentences' => $this->fromSentences(self::SENTENCES, $targetLength),
            'paragraphs' => $this->fromSentences(self::SENTENCES, max($targetLength, 400)),
            'numbers' => $this->numbers($targetLength),
            'punctuation' => $this->fromSentences(self::PUNCTUATION, $targetLength),
            default => throw new InvalidArgumentException("Unknown practice mode [{$mode}]."),
        };

        return TextNormaliser::normalise($text);
    }

    /**
     * @param  list<string>  $words
     */
    private function fromWords(array $words, int $targetLength): string
    {
        $out = [];
        $length = 0;
        $previous = null;

        while ($length < $targetLength) {
            do {
                $word = $words[random_int(0, count($words) - 1)];
            } while ($word === $previous && count($words) > 1);

            $out[] = $word;
            $previous = $word;
            $length += mb_strlen($word) + 1;
        }

        return implode(' ', $out);
    }

    /**
     * @param  list<string>  $sentences
     */
    private function fromSentences(array $sentences, int $targetLength): string
    {
        $out = [];
        $length = 0;
        $pool = [];

        while ($length < $targetLength) {
            if ($pool === []) {
                $pool = Arr::shuffle($sentences);
            }

            $sentence = (string) array_pop($pool);
            $out[] = $sentence;
            $length += mb_strlen($sentence) + 1;
        }

        return implode(' ', $out);
    }

    private function numbers(int $targetLength): string
    {
        $out = [];
        $length = 0;

        while ($length < $targetLength) {
            $group = match (random_int(0, 3)) {
                0 => (string) random_int(10, 99),
                1 => (string) random_int(100, 9999),
                2 => random_int(1, 12).':'.str_pad((string) random_int(0, 59), 2, '0', STR_PAD_LEFT),
                default => random_int(1, 31).'/'.random_int(1, 12).'/'.random_int(2000, 2030),
            };

            $out[] = $group;
            $length += strlen($group) + 1;
        }

        return implode(' ', $out);
    }
}
