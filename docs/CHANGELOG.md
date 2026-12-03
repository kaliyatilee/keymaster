# Changelog

## [Renamed to TypingLeague] 2026-12-03

- The product is now called **TypingLeague** in the interface, emails, docs and default `APP_NAME`. New "T" keycap logo and favicons (replacing the default Laravel icon).
- The top level is renamed from "KeyMaster" to "Typing Legend".
- Internal names are unchanged so existing installs keep working: `config/keymaster.php` and `config('keymaster.*')`, `KEYMASTER_*` environment variables, `keymaster:*` artisan commands and the database names.

## [Spreadsheet import] 2026-12-03

- Teachers can create student logins from an Excel (.xlsx) or CSV file: the browser reads the first sheet (First name / Last name or Name, optional Username), the server checks every row (empty names, duplicates, invalid or taken usernames, plan room), the teacher removes or fixes rows, confirms school consent and gets login cards. Up to 200 rows per import.
- Login cards can be downloaded as a spreadsheet (shown once, generated in the browser).

## [Phase 7 – Monetisation] 2026-12-03

### Added

- Plans with prepaid 1-, 3- and 12-month prices; limits on classes, students, student logins and teachers.
- School self-registration, school administrator page, adding/removing teachers.
- PayPal and Paynow checkout, receipts, renewal reminders, expiry, admin manual payments.
- Verified typing certificates with public verification and QR code.
- Pricing page; adult-only ads with cookie consent.
- Tables: `school_users`, `plans`, `plan_prices`, `subscriptions`, `payments`, `certificates`; `schools.owner_id/phone/city`.

### Changed

- Any verified adult can start teaching without admin approval (free plan limits apply); admins are no longer emailed about teacher requests.

## [Teacher request visibility] 2026-12-03

- Admins get an email for each new teacher request (except auto-approved school domains) and a "Teacher requests" menu item with a waiting count.
- Applicants see a banner while their request is pending, and for 30 days after a decline; they are emailed when it is approved or declined.
- `users.teacher_request_declined_at` added.

## [Phase 5 – Classroom] 2026-12-03

### Added

- Classes with join codes, archiving and announcements; student My Classes with join form.
- School-managed student accounts with printable one-time login cards, forced password change at first sign-in and teacher password resets.
- Assignments (lesson, saved text or teacher text) with target WPM, minimum accuracy, time and attempt limits, due dates and late work; best submission tracking.
- Class analytics, needs-practice flags, student detail (speed history, weakest keys) and CSV reports.
- Class competitions (best score in a window) with automatic finishing, final ranks and the Competition Winner achievement.
- Weekly class leaderboard.
- `typing_attempts.missed_keys` (per-attempt missed keys) for weakest-key reports.

### Changed

- Teacher dashboard shows live class data; "coming soon" pages for classroom features removed.
- The Competition Winner achievement is active (needs at least 3 ranked students).

## [Phase 4 – Gamification] 2026-12-03

### Added

- XP ledger (idempotent, capped per local day), configurable XP rules, levels with level-up detection.
- Achievements (data-driven criteria), daily practice tracking and timezone-aware streaks with milestone XP.
- Automatic daily, weekly and monthly challenges with identical text for all; challenge leaderboard.
- Global leaderboards (today, week, month, all time) for verified timed tests and challenges at 90%+ accuracy; ties by accuracy then time; hidden users and minors excluded by default.
- Rewards on the results screen; Challenges, Leaderboard and Achievements pages; dashboard streak, rank, achievements and daily challenge; live top 5 on the landing page.

### Changed

- `user_achievements` and `challenge_attempts` are append-only for the runtime database account.

## [Phase 3 – Core typing experience] 2026-12-03

### Added

- Typing engine (TypeScript) with live WPM, accuracy, timer, progress and correct/incorrect highlighting; physical and phone keyboard support.
- Server-side replay of keystroke logs with identical scoring, shared fixtures and an anti-cheat validator.
- Typing sessions that store the exact served text; submissions are single-use and locked.
- Practice hub (8 drills + custom text), timed tests, public guest typing test.
- Four courses / 24 lessons and 12 test passages; lesson player with pass rules and progress.
- Results screen, attempt history, dashboard with recommended lesson, daily goal and recent practice.
- `docs/SCORING.md`.

### Changed

- `typing_sessions` stores `content_body` and `mode`; `practice` context added.
- `typing_attempt_logs` grant is now SELECT/INSERT/DELETE (for retention) instead of append-only.
- Vitest runs without PHP (Wayfinder plugin disabled under test); `npm test` added.

## [Phase 2 fixes] 2026-11-17

- MEDIUMBLOB column created via raw ALTER; PHPStan, Pint and formatting fixes.

## [Phase 2 – Foundation] 2026-11-17

### Added

- Laravel 13 + React (Inertia) + TypeScript + Tailwind base from the official starter kit, with 2FA and passkeys.
- MySQL schema: users (username, encrypted DOB, account type/status, timezone, teacher request), roles/permissions, profiles, parental consents, schools, courses, lessons, versioned lesson content, text passages, lesson progress, levels, typing sessions/attempts/logs/moderations, XP ledger, user statistics, audit log, settings; CHECK constraints.
- `keymaster:db-grants` least-privilege runtime account (append-only tables) and `keymaster:create-admin`.
- Registration with age gate and parental consent; login by email or username; teacher requests with admin approval and domain auto-approval; account suspension; anonymising account deletion.
- Server-built role navigation; student, teacher and admin dashboards; admin user list and teacher approvals.
- Public site: landing page, About, Privacy and Terms drafts, placeholder pages for later phases; KeyMaster theme and logo.
- Test suite on MySQL and CI workflow.

## [Phase 1 – Architecture] 2026-11-13

- Technical proposal approved, adapting the brief to PHP + MySQL.
