<?php

namespace App\Domain\Gamification;

use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LevelCalculator
{
    /**
     * Brings user_statistics.level_id in line with the XP total.
     *
     * @return array{number: int, name: string}|null the new level if it went up
     */
    public function sync(User $user): ?array
    {
        $row = DB::table('user_statistics')->where('user_id', $user->id)->first(['xp_total', 'level_id']);

        if ($row === null) {
            return null;
        }

        $level = Level::forXp((int) $row->xp_total);

        if ($level === null || (int) $row->level_id === $level->id) {
            return null;
        }

        $previous = $row->level_id !== null ? Level::query()->find((int) $row->level_id) : null;

        DB::table('user_statistics')->where('user_id', $user->id)->update(['level_id' => $level->id]);

        if ($previous !== null && $level->level_number <= $previous->level_number) {
            return null;
        }

        return ['number' => $level->level_number, 'name' => $level->name];
    }
}
