<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Placeholder for features scheduled in later phases. Each entry says
 * plainly which phase delivers it, so nothing pretends to work.
 */
class ComingSoonController extends Controller
{
    /** @var array<string, array{title: string, phase: int, description: string}> */
    private const FEATURES = [
        'admin-courses' => ['title' => 'Courses', 'phase' => 6, 'description' => 'Create, order and publish courses.'],
        'admin-lessons' => ['title' => 'Lessons', 'phase' => 6, 'description' => 'Edit lessons and publish new versions of their text.'],
        'admin-classes' => ['title' => 'Classes', 'phase' => 6, 'description' => 'Oversee all classes and schools.'],
        'admin-challenges' => ['title' => 'Challenges', 'phase' => 6, 'description' => 'Schedule daily, weekly and monthly challenges.'],
        'admin-achievements' => ['title' => 'Achievements', 'phase' => 6, 'description' => 'Manage achievements, XP rules and levels.'],
        'admin-analytics' => ['title' => 'Analytics', 'phase' => 6, 'description' => 'Platform usage, growth and learning outcomes.'],
        'admin-settings' => ['title' => 'Settings', 'phase' => 6, 'description' => 'Platform settings, advertising and plans.'],
    ];

    public function __invoke(string $feature): Response
    {
        $details = self::FEATURES[$feature] ?? throw new NotFoundHttpException;

        return Inertia::render('coming-soon', $details);
    }
}
