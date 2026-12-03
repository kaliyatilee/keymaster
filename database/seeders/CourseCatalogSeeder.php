<?php

namespace Database\Seeders;

use App\Domain\Content\TextNormaliser;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\TextPassage;
use Illuminate\Database\Seeder;

/**
 * The starter curriculum and typing-test passages (product content, not
 * demo data). Idempotent: re-running updates details and adds a new text
 * version only when a lesson's text has changed.
 */
class CourseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{slug: string, title: string, level: string, description: string, lessons: list<array<int, mixed>>}> $courses */
        $courses = require __DIR__.'/content/courses.php';

        foreach ($courses as $order => $data) {
            $course = Course::withTrashed()->updateOrCreate(['slug' => $data['slug']], [
                'title' => $data['title'],
                'description' => $data['description'],
                'level' => $data['level'],
                'sort_order' => $order + 1,
                'status' => 'published',
                'published_at' => now(),
            ]);

            foreach ($data['lessons'] as $position => $row) {
                [$slug, $title, $mode, $difficulty, $minutes, $accuracy, $wpm, $xp, $backspace, $limit, $description, $instructions, $text] = $row;

                $lesson = Lesson::withTrashed()->updateOrCreate(
                    ['course_id' => $course->id, 'slug' => $slug],
                    [
                        'title' => $title,
                        'description' => $description,
                        'instructions' => $instructions,
                        'practice_mode' => $mode,
                        'difficulty' => $difficulty,
                        'estimated_minutes' => $minutes,
                        'passing_accuracy' => $accuracy,
                        'target_wpm' => $wpm,
                        'xp_reward' => $xp,
                        'backspace_mode' => $backspace,
                        'time_limit_seconds' => $limit,
                        'sort_order' => $position + 1,
                        'status' => 'published',
                        'published_at' => now(),
                    ],
                );

                $this->syncContent($lesson, TextNormaliser::normalise((string) $text));
            }
        }

        /** @var list<array{0: string, 1: string}> $passages */
        $passages = require __DIR__.'/content/passages.php';

        foreach ($passages as [$title, $body]) {
            $body = TextNormaliser::normalise($body);

            TextPassage::query()->updateOrCreate(
                ['source' => 'system', 'title' => $title],
                [
                    'language' => 'en',
                    'body' => $body,
                    'char_count' => mb_strlen($body),
                    'checksum' => hash('sha256', $body),
                    'status' => 'active',
                ],
            );
        }
    }

    private function syncContent(Lesson $lesson, string $body): void
    {
        $checksum = hash('sha256', $body);
        $current = $lesson->contents()->where('is_current', true)->first();

        if ($current !== null && $current->checksum === $checksum) {
            return;
        }

        $version = (int) $lesson->contents()->max('version') + 1;

        $lesson->contents()->update(['is_current' => false]);

        $content = new LessonContent;
        $content->forceFill([
            'lesson_id' => $lesson->id,
            'version' => $version,
            'body' => $body,
            'char_count' => mb_strlen($body),
            'checksum' => $checksum,
            'is_current' => true,
        ])->save();
    }
}
