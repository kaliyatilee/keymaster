<?php

namespace App\Domain\Identity;

use App\Domain\Billing\Entitlements;
use App\Enums\RoleName;
use App\Models\User;

/**
 * Builds the sidebar menu on the server from the user's role, so the client
 * never decides what a user may see. Menus follow the product brief.
 *
 * @phpstan-type NavItem array{title: string, href: string, icon: string, badge?: int}
 */
class NavigationBuilder
{
    public function __construct(private readonly Entitlements $entitlements) {}

    /**
     * @return list<NavItem>
     */
    public function for(?User $user): array
    {
        if ($user === null || ! $user->isActive()) {
            return [];
        }

        return match (true) {
            $user->hasRole(RoleName::Admin) => $this->admin(),
            $user->hasRole(RoleName::Teacher) => $this->teacher($user),
            default => $this->student(),
        };
    }

    /** @return list<NavItem> */
    private function student(): array
    {
        return [
            $this->item('Dashboard', 'dashboard', 'layout-grid'),
            $this->item('Practice', 'practice', 'keyboard'),
            $this->item('Courses', 'pages.courses', 'book-open'),
            $this->item('Challenges', 'challenges', 'flame'),
            $this->item('Leaderboards', 'pages.leaderboard', 'trophy'),
            $this->item('My Classes', 'classes', 'users'),
            $this->item('Certificates', 'certificates', 'badge-check'),
            $this->item('Profile', 'profile.edit', 'user'),
        ];
    }

    /** @return list<NavItem> */
    private function teacher(User $user): array
    {
        $isSchoolAdmin = $this->entitlements->adminSchoolOf($user) !== null;

        return array_values(array_filter([
            $this->item('Dashboard', 'teacher.dashboard', 'layout-grid'),
            $this->item('My Classes', 'teacher.classes', 'school'),
            $this->item('Students', 'teacher.students', 'users'),
            $this->item('Assignments', 'teacher.assignments', 'clipboard-list'),
            $this->item('Competitions', 'teacher.competitions', 'trophy'),
            $this->item('Reports', 'teacher.reports', 'file-bar-chart'),
            $isSchoolAdmin ? $this->item('School', 'school.show', 'building') : null,
            $this->item('Billing', 'billing', 'credit-card'),
            $this->item('Certificates', 'certificates', 'badge-check'),
            $this->item('Profile', 'profile.edit', 'user'),
        ]));
    }

    /** @return list<NavItem> */
    private function admin(): array
    {
        return [
            $this->item('Dashboard', 'admin.dashboard', 'layout-grid'),
            $this->item('Users', 'admin.users.index', 'users'),
            $this->item('Teacher requests', 'admin.teacher-requests.index', 'user-check', $this->pendingTeacherRequests()),
            $this->item('Billing', 'admin.billing', 'credit-card'),
            $this->item('Courses', 'admin.courses', 'book-open'),
            $this->item('Lessons', 'admin.lessons', 'list-checks'),
            $this->item('Classes', 'admin.classes', 'school'),
            $this->item('Challenges', 'admin.challenges', 'flame'),
            $this->item('Achievements', 'admin.achievements', 'award'),
            $this->item('Analytics', 'admin.analytics', 'chart-line'),
            $this->item('Settings', 'admin.settings', 'settings'),
        ];
    }

    /**
     * Same rule as the Teacher requests page: asked, not yet a teacher.
     */
    private function pendingTeacherRequests(): int
    {
        return User::query()
            ->whereNotNull('teacher_requested_at')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', RoleName::Teacher->value))
            ->count();
    }

    /** @return NavItem */
    private function item(string $title, string $route, string $icon, int $badge = 0): array
    {
        return [
            'title' => $title,
            'href' => route($route, absolute: false),
            'icon' => $icon,
            ...($badge > 0 ? ['badge' => $badge] : []),
        ];
    }
}
