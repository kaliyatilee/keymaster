<?php

namespace App\Domain\Classrooms;

use App\Concerns\ProfileValidationRules;
use App\Domain\Billing\Entitlements;
use App\Models\Classroom;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Checks rows from a teacher's spreadsheet before any account is created.
 * The browser reads the file (.xlsx or .csv) and sends plain rows; this is
 * the authority on what is valid, both for the preview and again when
 * the teacher confirms.
 */
class StudentImport
{
    use ProfileValidationRules;

    public const MAX_ROWS = 200;

    public function __construct(private readonly Entitlements $entitlements) {}

    /**
     * @param  list<array{line: int, name: string, username?: string|null}>  $rows
     * @return array{
     *   rows: list<array{line: int, name: string, username: string|null, status: 'ok'|'warning'|'error', message: string|null}>,
     *   summary: array{ok: int, warnings: int, errors: int, room: int|null, managedAllowed: bool}
     * }
     */
    public function analyse(Classroom $classroom, array $rows): array
    {
        $result = [];
        $seenNames = [];
        $seenUsernames = [];

        foreach ($rows as $row) {
            $name = $this->cleanName($row['name']);
            $username = Str::lower(trim((string) ($row['username'] ?? '')));
            $username = $username === '' ? null : $username;
            [$status, $message] = ['ok', null];

            if ($name === '') {
                [$status, $message] = ['error', 'Name is empty.'];
            } elseif (mb_strlen($name) > 100) {
                [$status, $message] = ['error', 'Name is longer than 100 characters.'];
            } elseif ($username !== null && ($error = $this->usernameError($username)) !== null) {
                [$status, $message] = ['error', $error];
            } elseif ($username !== null && isset($seenUsernames[$username])) {
                [$status, $message] = ['error', "Username {$username} is used twice in this file."];
            } elseif (isset($seenNames[Str::lower($name)])) {
                [$status, $message] = ['warning', 'Same name as another row. Both will get their own login.'];
            }

            if ($status !== 'error') {
                $seenNames[Str::lower($name)] = true;

                if ($username !== null) {
                    $seenUsernames[$username] = true;
                }
            }

            $result[] = ['line' => $row['line'], 'name' => $name, 'username' => $username, 'status' => $status, 'message' => $message];
        }

        return ['rows' => $result, 'summary' => $this->summary($classroom, $result)];
    }

    /**
     * @param  list<array{line: int, name: string, username: string|null, status: string, message: string|null}>  $rows
     * @return array{ok: int, warnings: int, errors: int, room: int|null, managedAllowed: bool}
     */
    private function summary(Classroom $classroom, array $rows): array
    {
        $limits = $this->entitlements->forClassroom($classroom);
        $perClass = $limits->max('max_students_per_class');
        $room = $perClass !== null ? max(0, $perClass - $classroom->students()->count()) : null;
        $total = $limits->max('max_students_total');

        if ($total !== null && $limits->school !== null) {
            $schoolRoom = max(0, $total - $limits->school->studentCount());
            $room = $room === null ? $schoolRoom : min($room, $schoolRoom);
        }

        $counts = array_count_values(array_column($rows, 'status'));

        return [
            'ok' => ($counts['ok'] ?? 0) + ($counts['warning'] ?? 0),
            'warnings' => $counts['warning'] ?? 0,
            'errors' => $counts['error'] ?? 0,
            'room' => $room,
            'managedAllowed' => $limits->allows('managed_accounts'),
        ];
    }

    private function usernameError(string $username): ?string
    {
        $validator = Validator::make(['username' => $username], ['username' => $this->usernameRules()]);

        if ($validator->passes()) {
            return null;
        }

        return $validator->errors()->has('username') && str_contains((string) $validator->errors()->first('username'), 'taken')
            ? "Username {$username} is already taken. Leave it empty to generate one."
            : "Username {$username} is not allowed: use 3–30 lowercase letters, numbers or _.";
    }

    private function cleanName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($name)));
    }
}
