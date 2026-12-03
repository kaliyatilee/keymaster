<?php

namespace App\Domain\Classrooms;

use App\Models\Assignment;
use App\Models\Classroom;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV downloads for teachers. Cells that a spreadsheet would treat as a
 * formula (starting with = + - @ or a tab) are prefixed with a quote so a
 * student's name can never run code in the teacher's spreadsheet.
 */
class CsvReport
{
    public function __construct(private readonly ClassAnalytics $analytics) {}

    public function classReport(Classroom $classroom): StreamedResponse
    {
        $data = $this->analytics->forClass($classroom);

        $rows = [['Name', 'Username', 'Attempts', 'Average net WPM', 'Best net WPM', 'Average accuracy %', 'Improvement (WPM)', 'Lessons passed', 'Assignments met', 'Last active (UTC)', 'Needs practice']];

        foreach ($data['students'] as $s) {
            $rows[] = [
                $s['name'], $s['username'], $s['attempts'], $s['averageWpm'], $s['bestWpm'], $s['averageAccuracy'],
                $s['improvement'], $s['lessonsPassed'], $s['assignmentsMet'], $s['lastActiveAt'], implode('; ', $s['flags']),
            ];
        }

        return $this->download($rows, 'class-'.$classroom->id.'-'.now()->format('Y-m-d').'.csv');
    }

    public function assignmentReport(Assignment $assignment): StreamedResponse
    {
        $rows = [['Name', 'Username', 'Status', 'Attempts', 'Best net WPM', 'Best accuracy %', 'Target met at (UTC)', 'Last attempt (UTC)']];

        $students = DB::table('class_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->leftJoin('assignment_submissions as s', function ($join) use ($assignment) {
                $join->on('s.user_id', '=', 'u.id')->where('s.assignment_id', '=', $assignment->id);
            })
            ->where('cm.class_id', $assignment->class_id)
            ->where('cm.role', 'student')
            ->where('cm.status', 'active')
            ->whereNull('u.deleted_at')
            ->orderBy('u.name')
            ->get(['u.name', 'u.username', 's.status', 's.attempts_count', 's.best_net_wpm', 's.best_accuracy', 's.met_target_at', 's.last_submitted_at']);

        foreach ($students as $s) {
            $rows[] = [
                $s->name, $s->username, $s->status ?? 'not_started', $s->attempts_count ?? 0,
                $s->best_net_wpm, $s->best_accuracy, $s->met_target_at, $s->last_submitted_at,
            ];
        }

        return $this->download($rows, 'assignment-'.$assignment->id.'-'.now()->format('Y-m-d').'.csv');
    }

    public static function safeCell(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($text)
            ? "'".$text
            : $text;
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function download(array $rows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safeCell(...), $row), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
