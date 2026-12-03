# Testing Strategy

All PHP tests run on **MySQL** (`keymaster_test`) because constraints and grants are part of the design.

| Area                   | Tests                                                                                                                                                                                     | Type                 |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------- |
| Registration           | `Auth/RegistrationTest` — complete account creation, DOB encrypted, under-age guardian flow, teacher request, username rules, terms, DOB validation                                       | Feature              |
| Consent                | `Identity/ParentalConsentTest` — waiting page, approve, decline, expiry, single use, resend                                                                                               | Feature              |
| Login                  | `Identity/LoginTest`, `Auth/AuthenticationTest` — username/email login, school-managed login, suspension, rate limit, 2FA                                                                 | Feature              |
| Permissions            | `Identity/RoleAccessTest` — guest/student/teacher/admin access, role home redirect, navigation per role, every nav link reachable, no sensitive shared props                              | Feature              |
| Admin                  | `Admin/TeacherApprovalTest` — approve/reject audited, unverified blocked, domain auto-approval, user search                                                                               | Feature              |
| Profile                | `Settings/ProfileUpdateTest` — updates, privacy for minors, timezone cooldown, anonymised deletion                                                                                        | Feature              |
| Database               | `Database/AppAccountGrantsTest` (runtime account cannot UPDATE/DELETE ledgers or DROP), `Database/CheckConstraintsTest`                                                                   | Feature              |
| Domain units           | `Unit/Identity/DatabaseGrantPlannerTest`, `Identity/AgeGateTest`                                                                                                                          | Unit / light feature |
| Kit tests              | Email verification, password reset/confirmation, 2FA, security settings                                                                                                                   | Feature              |
| Typing engine (Vitest) | `engine.test.ts`, `input.test.ts`, `fixtures.test.ts`: clock, timer, pause, stop, restart, subscriptions, input normalisation, shared fixtures                                            | Unit (`npm test`)    |
| Scoring parity         | `Unit/Typing/ScoringFixturesTest` runs the same `tests/fixtures/scoring` as Vitest                                                                                                        | Unit                 |
| Anti-cheat             | `Unit/Typing/AttemptValidatorTest`, `Unit/Typing/TextNormaliserTest`                                                                                                                      | Unit                 |
| Sessions               | `Typing/TypingSessionTest`: all modes, tests, lessons, custom text, validation, guests and pending children                                                                               | Feature              |
| Submissions            | `Typing/SubmitAttemptTest`: server scoring, ignored client numbers, single use, ownership, expiry, forged timing, malformed logs, flagged bots, statistics, lesson pass/fail, time limits | Feature              |
| Pages                  | `Typing/TypingPagesTest`: practice, courses, lessons, guest test, history, dashboard, catalog versioning                                                                                  | Feature              |
| XP and levels          | `Gamification/XpAndLevelsTest`: idempotency, daily caps, inactive rules, level-ups, practice and lesson XP                                                                                | Feature              |
| Streaks                | `Gamification/StreaksTest`: daily goal, consecutive days, gaps, timezones, dashboard                                                                                                      | Feature              |
| Achievements           | `Gamification/AchievementsTest`: unlock once with XP, accuracy conditions, page                                                                                                           | Feature              |
| Challenges             | `Gamification/ChallengesTest`: generation, identical text, XP once, qualification, closed challenges, pages                                                                               | Feature              |
| Leaderboards           | `Gamification/LeaderboardsTest`: eligibility, better-only updates, tie-breaks, privacy, pages                                                                                             | Feature              |

Playwright end-to-end tests are planned for Phase 8.

CI also runs Pint, PHPStan (level 7), the frontend linter/formatter, `tsc`, and a migrate → rollback → migrate cycle.
