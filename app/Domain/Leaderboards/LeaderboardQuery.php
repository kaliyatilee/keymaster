<?php

namespace App\Domain\Leaderboards;

use App\Models\Leaderboard;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Reads leaderboards. Only users who allow it appear (profiles.
 * show_on_leaderboards, which is off by default for minors), and only
 * their username and level are shown.
 *
 * Ranking: net WPM desc, then accuracy desc, then whoever got there first.
 * Identical results share a rank (1, 2, 2, 4).
 */
class LeaderboardQuery
{
    public const PER_PAGE = 50;

    /**
     * @return array{rows: list<array{rank: int, userId: int, username: string, displayName: string|null, level: int|null, score: float, accuracy: float, achievedAt: string}>, total: int, page: int, lastPage: int}
     */
    public function page(Leaderboard $board, int $scopeId, string $periodKey, int $page = 1): array
    {
        $total = $this->visible($board, $scopeId, $periodKey)->count();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);

        $ranked = $this->visible($board, $scopeId, $periodKey)
            ->select([
                'e.user_id', 'e.score', 'e.accuracy', 'e.achieved_at', 'u.username', 'p.display_name', 'l.level_number',
                DB::raw('RANK() OVER (ORDER BY e.score DESC, e.accuracy DESC, e.achieved_at ASC) AS rank_position'),
            ]);

        $rows = array_values(DB::query()
            ->fromSub($ranked, 'ranked')
            ->orderBy('rank_position')
            ->orderBy('user_id')
            ->offset(($page - 1) * self::PER_PAGE)
            ->limit(self::PER_PAGE)
            ->get()
            ->map(fn (object $row) => [
                'rank' => (int) $row->rank_position,
                'userId' => (int) $row->user_id,
                'username' => (string) $row->username,
                'displayName' => $row->display_name !== null ? (string) $row->display_name : null,
                'level' => $row->level_number !== null ? (int) $row->level_number : null,
                'score' => (float) $row->score,
                'accuracy' => (float) $row->accuracy,
                'achievedAt' => (string) $row->achieved_at,
            ])
            ->all());

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'lastPage' => $lastPage];
    }

    /**
     * The user's rank, or null if they have no visible entry.
     */
    public function rankOf(Leaderboard $board, int $scopeId, string $periodKey, int $userId): ?int
    {
        $mine = $this->visible($board, $scopeId, $periodKey)
            ->where('e.user_id', $userId)
            ->first(['e.score', 'e.accuracy', 'e.achieved_at']);

        if ($mine === null) {
            return null;
        }

        $better = $this->visible($board, $scopeId, $periodKey)
            ->where(function (Builder $q) use ($mine) {
                $q->where('e.score', '>', $mine->score)
                    ->orWhere(fn (Builder $q) => $q->where('e.score', $mine->score)->where('e.accuracy', '>', $mine->accuracy))
                    ->orWhere(fn (Builder $q) => $q->where('e.score', $mine->score)->where('e.accuracy', $mine->accuracy)->where('e.achieved_at', '<', $mine->achieved_at));
            })
            ->count();

        return $better + 1;
    }

    /**
     * Public boards show only users who opted in. A class board is seen only
     * by that class, so it lists every current member instead.
     */
    private function visible(Leaderboard $board, int $scopeId, string $periodKey): Builder
    {
        $query = DB::table('leaderboard_entries as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->join('profiles as p', 'p.user_id', '=', 'e.user_id')
            ->leftJoin('user_statistics as s', 's.user_id', '=', 'e.user_id')
            ->leftJoin('levels as l', 'l.id', '=', 's.level_id')
            ->where('e.leaderboard_id', $board->id)
            ->where('e.scope_id', $scopeId)
            ->where('e.period_key', $periodKey)
            ->where('u.status', 'active')
            ->whereNull('u.deleted_at');

        if ($board->scope === 'class') {
            return $query->join('class_members as cm', function (JoinClause $join) {
                $join->on('cm.user_id', '=', 'e.user_id')
                    ->on('cm.class_id', '=', 'e.scope_id')
                    ->where('cm.status', '=', 'active')
                    ->where('cm.role', '=', 'student');
            });
        }

        return $query->where('p.show_on_leaderboards', true);
    }
}
