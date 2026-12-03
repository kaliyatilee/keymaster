<?php

namespace App\Http\Controllers\Gamification;

use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Http\Controllers\Controller;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public leaderboards: today, this week, this month and all time.
 */
class LeaderboardController extends Controller
{
    private const PERIODS = ['daily', 'weekly', 'monthly', 'all_time'];

    public function __invoke(Request $request, LeaderboardQuery $query): Response
    {
        $period = in_array($request->query('period'), self::PERIODS, true) ? (string) $request->query('period') : 'weekly';
        $board = Leaderboard::query()->where('key', 'global_'.$period)->where('is_active', true)->firstOrFail();
        $periodKey = PeriodKey::current($period);
        $page = max(1, (int) $request->integer('page', 1));

        /** @var User|null $user */
        $user = $request->user();
        $user?->loadMissing('profile');

        return Inertia::render('leaderboard/index', [
            'period' => $period,
            'periods' => array_map(fn (string $p) => [
                'key' => $p,
                'title' => Leaderboard::query()->where('key', 'global_'.$p)->value('title') ?? $p,
            ], self::PERIODS),
            'board' => $query->page($board, 0, $periodKey, $page),
            'me' => $user === null ? null : [
                'userId' => $user->id,
                'rank' => $query->rankOf($board, 0, $periodKey, $user->id),
                'visible' => $user->profile !== null && $user->profile->show_on_leaderboards,
            ],
            'minAccuracy' => (float) $board->min_accuracy,
        ]);
    }
}
