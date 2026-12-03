<?php

namespace App\Http\Controllers\Public;

use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Http\Controllers\Controller;
use App\Models\Leaderboard;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public, server-rendered pages. These are the SEO entry points.
 */
class PageController extends Controller
{
    public function home(LeaderboardQuery $leaderboards): Response
    {
        $board = Leaderboard::query()->where('key', 'global_weekly')->where('is_active', true)->first();

        return Inertia::render('welcome', [
            'topTypists' => $board === null
                ? []
                : array_slice($leaderboards->page($board, 0, PeriodKey::current('weekly'))['rows'], 0, 5),
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('public/about');
    }

    public function privacy(): Response
    {
        return Inertia::render('public/privacy', ['consentAge' => (int) config('keymaster.consent_age')]);
    }

    public function terms(): Response
    {
        return Inertia::render('public/terms');
    }
}
