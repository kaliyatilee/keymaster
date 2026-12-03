<?php

namespace App\Http\Controllers\Typing;

use App\Domain\Content\PracticeTextGenerator;
use App\Domain\Typing\Actions\StartTypingSession;
use App\Domain\Typing\TypingPresenter;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PracticeController extends Controller
{
    /** @var array<string, string> */
    private const DESCRIPTIONS = [
        'home_row' => 'Words made only from A S D F G H J K L.',
        'top_row' => 'Words that reach up to Q W E R T Y U I O P.',
        'bottom_row' => 'Words that reach down to Z X C V B N M.',
        'words' => 'The most common English words, in random order.',
        'sentences' => 'Short, everyday sentences with capitals and full stops.',
        'paragraphs' => 'Longer runs of text to build stamina.',
        'numbers' => 'Numbers, times and dates.',
        'punctuation' => 'Questions, quotes, commas, colons and more.',
    ];

    public function index(): Response
    {
        return Inertia::render('practice/index', [
            'modes' => array_map(fn (string $mode) => [
                'key' => $mode,
                'title' => TypingPresenter::MODE_LABELS[$mode],
                'description' => self::DESCRIPTIONS[$mode],
            ], PracticeTextGenerator::MODES),
            'durations' => StartTypingSession::TEST_DURATIONS,
        ]);
    }

    public function show(string $mode): Response
    {
        if (! in_array($mode, PracticeTextGenerator::MODES, true)) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('practice/session', [
            'title' => TypingPresenter::MODE_LABELS[$mode],
            'request' => ['type' => 'practice', 'mode' => $mode],
        ]);
    }

    public function custom(): Response
    {
        return Inertia::render('practice/custom');
    }

    public function test(int $duration): Response
    {
        if (! in_array($duration, StartTypingSession::TEST_DURATIONS, true)) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('practice/session', [
            'title' => TypingPresenter::MODE_LABELS['test_'.$duration],
            'request' => ['type' => 'test', 'duration' => $duration],
        ]);
    }
}
