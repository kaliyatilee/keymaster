<?php

namespace App\Http\Controllers\Gamification;

use App\Domain\Leaderboards\LeaderboardQuery;
use App\Domain\Leaderboards\PeriodKey;
use App\Http\Controllers\Controller;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        $board = Leaderboard::query()->where('key', 'global_'.$period)->where('is_active', true)->first();
        $periodKey = PeriodKey::current($period);

        if ($board === null) {
            // Boards come from ReferenceDataSeeder. Show an empty board rather
            // than a 404 if a database was migrated without being seeded.
            Log::warning("Leaderboard global_{$period} is missing. Run: php artisan db:seed --class=ReferenceDataSeeder");
        }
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
            'board' => $board !== null
                ? $query->page($board, 0, $periodKey, $page)
                : ['rows' => [], 'total' => 0, 'page' => 1, 'lastPage' => 1],
            'me' => $user === null ? null : [
                'userId' => $user->id,
                'rank' => $board !== null ? $query->rankOf($board, 0, $periodKey, $user->id) : null,
                'visible' => $user->profile !== null && $user->profile->show_on_leaderboards,
            ],
            'minAccuracy' => $board !== null ? (float) $board->min_accuracy : 90.0,
        ]);
    }
}
