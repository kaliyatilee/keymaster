<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $unlocked = DB::table('user_achievements')
            ->where('user_id', $user->id)
            ->pluck('unlocked_at', 'achievement_id');

        $achievements = Achievement::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Achievement $a) use ($unlocked) {
                $isUnlocked = $unlocked->has($a->id);
                $hidden = $a->is_secret && ! $isUnlocked;

                return [
                    'key' => $a->key,
                    'name' => $hidden ? 'Secret achievement' : $a->name,
                    'description' => $hidden ? 'Keep practising to discover it.' : $a->description,
                    'icon' => $a->icon,
                    'xpReward' => $a->xp_reward,
                    'unlocked' => $isUnlocked,
                    'unlockedAt' => $isUnlocked ? (string) $unlocked->get($a->id) : null,
                ];
            });

        return Inertia::render('achievements/index', [
            'achievements' => $achievements,
            'unlockedCount' => $unlocked->count(),
        ]);
    }
}
