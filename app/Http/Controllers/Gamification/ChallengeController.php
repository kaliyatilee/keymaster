<?php

namespace App\Http\Controllers\Gamification;

use App\Domain\Challenges\ChallengeScheduler;
use App\Domain\Leaderboards\LeaderboardQuery;
use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ChallengeController extends Controller
{
    public function index(Request $request, ChallengeScheduler $scheduler, LeaderboardQuery $query): Response
    {
        /** @var User $user */
        $user = $request->user();
        $board = Leaderboard::query()->where('key', 'challenge')->first();

        $current = array_map(fn (Challenge $c) => $this->present($c, $user, $board, $query), $scheduler->ensureCurrent());

        $past = Challenge::query()
            ->where('expires_at', '<=', now())
            ->orderByDesc('expires_at')
            ->limit(6)
            ->get()
            ->map(fn (Challenge $c) => $this->present($c, $user, $board, $query))
            ->all();

        return Inertia::render('challenges/index', ['current' => $current, 'past' => $past]);
    }

    public function show(Request $request, Challenge $challenge, LeaderboardQuery $query): Response
    {
        /** @var User $user */
        $user = $request->user();
        $board = Leaderboard::query()->where('key', 'challenge')->first();

        return Inertia::render('challenges/show', [
            'challenge' => $this->present($challenge, $user, $board, $query),
            'leaders' => $board !== null ? array_slice($query->page($board, $challenge->id, 'all')['rows'], 0, 10) : [],
            'request' => ['type' => 'challenge', 'challenge' => $challenge->slug],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Challenge $challenge, User $user, ?Leaderboard $board, LeaderboardQuery $query): array
    {
        $mine = DB::table('challenge_attempts as ca')
            ->join('typing_attempts as t', 't.id', '=', 'ca.typing_attempt_id')
            ->where('ca.challenge_id', $challenge->id)
            ->where('ca.user_id', $user->id);

        $best = (clone $mine)->where('ca.qualified', true)->max('t.net_wpm');

        return [
            'slug' => $challenge->slug,
            'title' => $challenge->title,
            'description' => $challenge->description,
            'category' => $challenge->category,
            'durationSeconds' => $challenge->duration_seconds,
            'minAccuracy' => $challenge->minAccuracy(),
            'xpReward' => $challenge->xp_reward,
            'open' => $challenge->isOpen(),
            'expiresAt' => $challenge->expires_at->toISOString(),
            'attempts' => (clone $mine)->count(),
            'qualified' => $best !== null,
            'bestWpm' => $best !== null ? (float) $best : null,
            'rank' => $board !== null ? $query->rankOf($board, $challenge->id, 'all', $user->id) : null,
            'participants' => DB::table('challenge_attempts')
                ->where('challenge_id', $challenge->id)
                ->where('qualified', true)
                ->distinct()
                ->count('user_id'),
        ];
    }
}
