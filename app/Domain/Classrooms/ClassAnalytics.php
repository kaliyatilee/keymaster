<?php

namespace App\Domain\Classrooms;

use App\Models\Classroom;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Class and per-student figures for the teacher. Only validated, completed
 * attempts count. Students are flagged "needs practice" for speed well
 * below the class (under 80% of the class median), low accuracy (under
 * 85%) or no practice in the last 7 days.
 */
class ClassAnalytics
{
    public const SLOW_RATIO = 0.8;

    public const LOW_ACCURACY = 85.0;

    public const INACTIVE_DAYS = 7;

    /**
     * @return array{
     *   summary: array{enrolled: int, activeThisWeek: int, averageWpm: float|null, averageAccuracy: float|null, medianWpm: float|null, assignmentCompletion: float|null},
     *   students: list<array{id: int, name: string, username: string, attempts: int, averageWpm: float|null, bestWpm: float|null, averageAccuracy: float|null, improvement: float|null, lessonsPassed: int, assignmentsMet: int, lastActiveAt: string|null, flags: list<string>}>
     * }
     */
    public function forClass(Classroom $classroom): array
    {
        $members = DB::table('class_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->leftJoin('profiles as p', 'p.user_id', '=', 'u.id')
            ->where('cm.class_id', $classroom->id)
            ->where('cm.role', 'student')
            ->where('cm.status', 'active')
            ->whereNull('u.deleted_at')
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.username', 'p.display_name']);

        $ids = array_values($members->pluck('id')->map(fn ($id): int => (int) $id)->all());

        $stats = $this->attemptStats($ids);
        $trend = $this->improvement($ids);

        $lessonsPassed = DB::table('lesson_progress')
            ->whereIn('user_id', $ids)
            ->where('status', 'passed')
            ->groupBy('user_id')
            ->selectRaw('user_id, count(*) as n')
            ->pluck('n', 'user_id');

        $published = DB::table('assignments')
            ->where('class_id', $classroom->id)
            ->where('status', '!=', 'draft')
            ->where('opens_at', '<=', now())
            ->pluck('id');

        $met = DB::table('assignment_submissions')
            ->whereIn('assignment_id', $published)
            ->whereIn('user_id', $ids)
            ->whereNotNull('met_target_at')
            ->groupBy('user_id')
            ->selectRaw('user_id, count(*) as n')
            ->pluck('n', 'user_id');

        $averages = array_values(array_filter(array_map(fn (int $id) => $stats[$id]['avg_wpm'] ?? null, $ids), fn ($v) => $v !== null));
        $median = $this->median($averages);
        $inactiveSince = now()->subDays(self::INACTIVE_DAYS);

        $students = [];
        $activeThisWeek = 0;

        foreach ($members as $member) {
            $id = (int) $member->id;
            $s = $stats[$id] ?? null;
            $lastActive = $s['last_at'] ?? null;
            $flags = [];

            if ($s !== null && $median !== null && $s['avg_wpm'] < $median * self::SLOW_RATIO) {
                $flags[] = 'slow';
            }

            if ($s !== null && $s['avg_accuracy'] < self::LOW_ACCURACY) {
                $flags[] = 'low_accuracy';
            }

            if ($lastActive === null || $lastActive < $inactiveSince->toDateTimeString()) {
                $flags[] = 'inactive';
            } else {
                $activeThisWeek++;
            }

            $students[] = [
                'id' => $id,
                'name' => (string) $member->name,
                'username' => (string) $member->username,
                'attempts' => $s['attempts'] ?? 0,
                'averageWpm' => $s['avg_wpm'] ?? null,
                'bestWpm' => $s['best_wpm'] ?? null,
                'averageAccuracy' => $s['avg_accuracy'] ?? null,
                'improvement' => $trend[$id] ?? null,
                'lessonsPassed' => (int) ($lessonsPassed[$id] ?? 0),
                'assignmentsMet' => (int) ($met[$id] ?? 0),
                'lastActiveAt' => $lastActive,
                'flags' => $flags,
            ];
        }

        $accuracies = array_values(array_filter(array_map(fn (int $id) => $stats[$id]['avg_accuracy'] ?? null, $ids), fn ($v) => $v !== null));
        $possible = count($ids) * count($published);

        return [
            'summary' => [
                'enrolled' => count($ids),
                'activeThisWeek' => $activeThisWeek,
                'averageWpm' => $averages === [] ? null : round(array_sum($averages) / count($averages), 1),
                'averageAccuracy' => $accuracies === [] ? null : round(array_sum($accuracies) / count($accuracies), 1),
                'medianWpm' => $median,
                'assignmentCompletion' => $possible === 0 ? null : round(array_sum(array_map('intval', $met->all())) / $possible * 100, 1),
            ],
            'students' => $students,
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{attempts: int, avg_wpm: float, best_wpm: float, avg_accuracy: float, last_at: string}>
     */
    private function attemptStats(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->countedAttempts($ids)
            ->groupBy('user_id')
            ->get([
                'user_id',
                DB::raw('count(*) as attempts'),
                DB::raw('avg(net_wpm) as avg_wpm'),
                DB::raw('max(net_wpm) as best_wpm'),
                DB::raw('avg(accuracy) as avg_accuracy'),
                DB::raw('max(ended_at) as last_at'),
            ]);

        $stats = [];

        foreach ($rows as $row) {
            $stats[(int) $row->user_id] = [
                'attempts' => (int) $row->attempts,
                'avg_wpm' => round((float) $row->avg_wpm, 1),
                'best_wpm' => round((float) $row->best_wpm, 1),
                'avg_accuracy' => round((float) $row->avg_accuracy, 1),
                'last_at' => (string) $row->last_at,
            ];
        }

        return $stats;
    }

    /**
     * Average net WPM of the last five attempts minus the first five, for
     * students with at least ten attempts.
     *
     * @param  list<int>  $ids
     * @return array<int, float>
     */
    private function improvement(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $numbered = $this->countedAttempts($ids)->select([
            'user_id',
            'net_wpm',
            DB::raw('ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY ended_at ASC, id ASC) AS n_first'),
            DB::raw('ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY ended_at DESC, id DESC) AS n_last'),
            DB::raw('COUNT(*) OVER (PARTITION BY user_id) AS total'),
        ]);

        $rows = DB::query()->fromSub($numbered, 'a')
            ->where('total', '>=', 10)
            ->groupBy('user_id')
            ->get([
                'user_id',
                DB::raw('avg(case when n_first <= 5 then net_wpm end) as first_avg'),
                DB::raw('avg(case when n_last <= 5 then net_wpm end) as last_avg'),
            ]);

        $trend = [];

        foreach ($rows as $row) {
            $trend[(int) $row->user_id] = round((float) $row->last_avg - (float) $row->first_avg, 1);
        }

        return $trend;
    }

    /**
     * @param  list<int>  $ids
     */
    private function countedAttempts(array $ids): Builder
    {
        return DB::table('typing_attempts')
            ->whereIn('user_id', $ids)
            ->where('validation_status', 'valid')
            ->where('completed', true)
            ->whereNotNull('accuracy');
    }

    /**
     * @param  list<float>  $values
     */
    private function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        return round($count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2, 1);
    }
}
