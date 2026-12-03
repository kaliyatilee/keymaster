# Implementation Roadmap and Checklist

| Phase | Scope                                                                                                 | Status                 |
| ----- | ----------------------------------------------------------------------------------------------------- | ---------------------- |
| 1     | Discovery and architecture proposal                                                                   | ✅ Approved 2026-11-17 |
| 2     | Foundation: setup, design system, routing, auth, profiles, roles, navigation, migrations, DB security | ✅ Complete            |
| 3     | Typing engine, scoring, tests, lessons, results, history, student dashboard                           | ✅ Complete            |
| 4     | XP, levels, achievements, streaks, challenges, leaderboards                                           | ✅ Complete            |
| 5     | Classroom: classes, join codes, school-managed accounts, assignments, analytics, competitions, Reverb | ✅ Complete            |
| 6     | Admin portal                                                                                          | ⏳                     |
| 7     | Monetisation: plans, schools, PayPal & Paynow, certificates, adult-only ads                           | ✅ Complete            |
| 8     | QA, accessibility, performance, deployment                                                            | ⏳                     |

## Phase 2 checklist

- [x] Laravel 13 React starter kit, chisel installer removed, all features kept (2FA, passkeys)
- [x] MySQL as the only supported database; tests run on MySQL
- [x] `config/keymaster.php` (consent age, teacher domains, DB accounts, ads off)
- [x] Migrations: users (extended), identity, content, typing/ledger/audit, CHECK constraints
- [x] `keymaster:db-grants` least-privilege account (verified manually on MySQL 8.0.46: UPDATE/DELETE/DROP denied on ledgers)
- [x] Roles/permissions tables, enums and seeder; levels seeder; dev-only demo seeder
- [x] Registration with username, DOB (encrypted), timezone, terms, guardian email, teacher request
- [x] Login by email or username; suspended users blocked
- [x] Parental consent flow (email, approve/decline, expiry, resend, waiting page)
- [x] Teacher approval (admin page + domain auto-approval), audited
- [x] Role-based route groups and server-built navigation
- [x] Profile settings: username, display name, timezone (weekly limit), daily goal, privacy; anonymising deletion
- [x] Design tokens (brand, XP, typing colours), logo, public layout, landing page, About/Privacy/Terms drafts
- [x] Student, teacher and admin dashboards; admin user list; placeholder pages for later phases
- [x] Feature tests for registration, consent, login, roles, navigation, teacher approval, profile, grants, constraints
- [x] CI with MySQL 8.4: Pint, PHPStan, lint, TypeScript, migrate/rollback, tests
- [x] CI green on GitHub (146 PHP tests, PHPStan level 7, Pint, lint, TypeScript)
- [ ] Commit the CI-resolved `composer.lock`
- [ ] Legal review of Privacy Policy and Terms (before public launch)

## Phase 3 checklist

- [x] Typing engine in plain TypeScript (state machine, backspace modes, pause, time limit, stop, restart)
- [x] Input capture for physical and phone keyboards (Android composition); paste rejected; smart punctuation mapped
- [x] Scoring with integer rounding, documented in `docs/SCORING.md`
- [x] PHP log replayer identical to the TypeScript engine (17 shared fixtures; 2,000-log fuzz test with 0 differences)
- [x] Attempt validator: forged timing and malformed logs rejected; scripted typing flagged
- [x] Server-issued typing sessions storing the exact text; single use with a row lock; expiry
- [x] Practice modes: home row, top row, bottom row, words, sentences, paragraphs, numbers, punctuation, custom text
- [x] Timed tests (15 s, 30 s, 1 min, 2 min) and a public guest typing test (not saved)
- [x] Four courses, 24 lessons, versioned lesson text, 12 test passages (original content)
- [x] Lesson player with pass rules; lesson progress and lessons-completed count
- [x] Server-verified results screen, keys to practise, personal best, next lesson
- [x] Attempt history; dashboard with recommended lesson, today's goal, recent practice and live statistics
- [x] Scheduled pruning of unused sessions and 90-day keystroke logs
- [x] Vitest (35 tests) and PHPUnit tests for sessions, submissions, forgery, progress and pages
- [x] CI green on GitHub

## Phase 4 checklist

- [x] Append-only, idempotent XP ledger with configurable rules and per-day caps (user timezone)
- [x] Levels recalculated on every award; level-ups reported on the results screen
- [x] Data-driven achievements (13 seeded, incl. all from the brief); unlocked once, XP paid once
- [x] Daily practice and streaks in the learner's timezone; milestone XP at 3, 7, 14, 30 days
- [x] Daily, weekly and monthly challenges generated automatically (UTC); identical text and rules for all; XP once
- [x] Leaderboards: today, this week, this month, all time, per challenge; eligibility, privacy and tie-break rules
- [x] Rewards panel on results; challenges, leaderboard and achievements pages; live dashboard and landing preview
- [x] Tests for XP idempotency and caps, levels, streaks (incl. timezones), achievements, challenges and ranking
- [x] CI green on GitHub (176 PHP tests)

## Phase 7 checklist (monetisation)

- [x] Plans: Free (1 class, 5 students), Tutor, School Free (2 teachers, 30 students), School Standard, School Plus; prepaid 1, 3 or 12 months (prices in `database/seeders/PlanSeeder.php`)
- [x] Limits enforced on creating classes, joining, student logins and teachers; nothing deleted when a plan ends
- [x] Schools register themselves (instant; admin must be 18+ and verify email); school admins add/remove teachers; new teachers set a password from an email link
- [x] Adults can start teaching without admin approval ("I'm a teacher" at sign-up is granted on email verification)
- [x] PayPal (Orders v2: create, approve, capture; amount checked) and Paynow (initiate, result URL with hash check, poll URL as the source of truth)
- [x] Payments applied exactly once; receipts; payment emails; renewal reminder 7 days before; hourly expiry
- [x] Admin billing: payments list, manual bank-transfer/cash payments, plans ending soon
- [x] Verified certificates: 2-minute test, paid issue within 7 days, public verification page with QR code, printable
- [x] Ads only for signed-in adults without a paid plan, after cookie consent (never guests, minors or school accounts)
- [x] CI green on GitHub (259 PHP tests)
- [ ] Automatic PayPal renewals (subscriptions API) — not planned; plans are prepaid
- [ ] Admin screen to edit plan prices (Phase 6 admin portal); edit the seeder for now

## Phase 5 checklist

- [x] Classes with 8-character join codes (no look-alike letters), regenerate, disable, expiry, archive
- [x] Policies: teachers manage only classes they own or co-teach; only active members open a class, its assignments and competitions
- [x] Joining by code (rate-limited 10/hour); students removed by the teacher cannot rejoin by code; leaving
- [x] School-managed student accounts: generated usernames, one-time passwords on printable login cards (shown once), school-consent confirmation, forced password change, teacher password reset; hidden from public boards
- [x] Announcements
- [x] Assignments from a lesson, a saved text or the teacher's own text; target WPM, minimum accuracy, time limit, attempt limit, open/due dates, late work; draft/published/closed
- [x] Best submission per student; target met / late; teacher submission table
- [x] Class analytics: averages, median, improvement (last 5 vs first 5), activity, lessons, assignment completion, needs-practice flags; student detail with speed history and weakest keys
- [x] CSV reports (class progress, assignment results) with spreadsheet-formula protection
- [x] Class competitions ("best score in a time window"): identical passage and timed rules, ranking with ties by accuracy then time, automatic finishing, Competition Winner achievement (3+ ranked students)
- [x] Weekly class leaderboard (members only)
- [x] Teacher dashboard with real data; student My Classes pages
- [x] Feature tests for access control, joining, managed accounts, assignments, competitions, analytics, CSV and the class board
- [x] CI green on GitHub (214 PHP tests)
- [ ] Live real-time races (Laravel Reverb WebSockets) — needs a WebSocket server; deferred
- [ ] PDF reports — deferred (CSV covers the data)
- [ ] Co-teacher invitations UI (the data model and policies already support co-teachers)

## Known gaps carried forward

- Flagged attempts earn nothing until the admin moderation queue (Phase 6) can uphold them.
- Notifications for unlocks and level-ups arrive with the notification centre (Module K).
- "Individual keys" and "finger placement" are taught inside lessons, not yet separate free-practice modes.
- Playwright end-to-end tests start in Phase 8 (the engine is covered by Vitest).
- Dashboard streak is fixed at 0 until Phase 4.
- Inertia SSR build is not yet wired into deployment.
