# Functional Requirements

Status key: ✅ built · 🟡 partial · ⏳ planned (phase)

## A. Public website

| Requirement                                                                                                                                                                                                             | Status                                                 |
| ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------ |
| Landing page: hero, value proposition, Start Practising CTA, How It Works, courses, features, statistics showcase ("What we measure"), leaderboard preview ("Fair leaderboards" rules), classroom features, FAQ, footer | ✅                                                     |
| About, Privacy Policy, Terms pages                                                                                                                                                                                      | ✅ (legal pages marked as drafts pending legal review) |
| Courses and Typing Test public pages                                                                                                                                                                                    | ✅                                                     |
| Leaderboard public page                                                                                                                                                                                                 | ✅                                                     |
| Login, Registration                                                                                                                                                                                                     | ✅                                                     |
| SEO: server-rendered titles and meta descriptions                                                                                                                                                                       | 🟡 meta tags done; Inertia SSR enabled at deployment   |

## B. Authentication

| Requirement                                                                               | Status                                                    |
| ----------------------------------------------------------------------------------------- | --------------------------------------------------------- |
| Registration with username, email, date of birth, timezone, terms acceptance              | ✅                                                        |
| Login with email **or** username                                                          | ✅                                                        |
| Logout, email verification, password reset, session management                            | ✅ (Fortify)                                              |
| Two-factor authentication and passkeys                                                    | ✅ (from the starter kit)                                 |
| Profile created with the account (profile, statistics, student role) in one transaction   | ✅                                                        |
| Age gate: under the consent age → guardian email required, account pending until approved | ✅                                                        |
| School-managed accounts (no email, username login, no email verification)                 | 🟡 model + login support; creation by teachers in Phase 5 |
| Teacher access request + admin approval + domain auto-approval                            | ✅                                                        |
| Suspended accounts cannot sign in and are signed out mid-session                          | ✅                                                        |
| Account deletion anonymises personal data                                                 | ✅                                                        |

## C. Roles and navigation

| Requirement                                                           | Status |
| --------------------------------------------------------------------- | ------ |
| Roles Student, Teacher, Admin stored in the database with permissions | ✅     |
| Permissions enforced on the server (route middleware `can:` + Gate)   | ✅     |
| Role-based navigation built on the server, exactly as in the brief    | ✅     |
| Guests limited to public pages                                        | ✅     |

## D. Typing engine

| Requirement                                                                                               | Status                                     |
| --------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| Practice modes: home, top and bottom row, words, sentences, paragraphs, numbers, punctuation, custom text | ✅                                         |
| Individual keys / finger placement                                                                        | 🟡 taught in Keyboard Fundamentals lessons |
| Target text, cursor, correct/incorrect/remaining highlighting, progress, timer, WPM, accuracy, restart    | ✅                                         |
| Physical keyboard capture, phone keyboards, paste blocked                                                 | ✅                                         |
| Configurable backspace rules (allowed, blocked, errors only)                                              | ✅                                         |
| Punctuation and capitals compared exactly                                                                 | ✅                                         |
| Focus handling (pause on blur where allowed, overlay to resume)                                           | ✅                                         |
| Pause and restart                                                                                         | ✅                                         |
| No request per keystroke                                                                                  | ✅ one request to start, one to submit     |
| Engine independent of React, with TypeScript interfaces                                                   | ✅                                         |
| Scoring on elapsed time; zero-duration and incomplete attempts handled                                    | ✅ see `docs/SCORING.md`                   |
| Server-side validation before storing; numbers sent by the browser ignored                                | ✅                                         |

## E. Courses and lessons

| Requirement                                                                                                           | Status                   |
| --------------------------------------------------------------------------------------------------------------------- | ------------------------ |
| Four starter courses with multiple lessons                                                                            | ✅ 4 courses × 6 lessons |
| Lesson fields: title, description, difficulty, instructions, text, duration, passing accuracy, target WPM, XP, status | ✅                       |
| Reusable lesson player; completion and progress tracking                                                              | ✅                       |
| Admin management of content                                                                                           | ⏳ Phase 6               |

## F. Gamification

| Requirement                                                                                                                  | Status                                       |
| ---------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------- |
| XP for qualifying activities with configurable rules                                                                         | ✅ `xp_rules`, daily caps                    |
| Configurable levels                                                                                                          | ✅ `levels` (15 seeded)                      |
| Achievements: First Lesson, First 10/20 WPM, 95% Accuracy, Perfect Lesson, Seven-Day Streak, 100 Lessons, Competition Winner | ✅ (Competition Winner activates in Phase 5) |
| Streaks using the user's timezone, no duplicate rewards                                                                      | ✅                                           |
| XP history auditable; users cannot change their balance                                                                      | ✅ append-only ledger + DB grants            |

## G. Daily challenges

| Requirement                                                                                      | Status                     |
| ------------------------------------------------------------------------------------------------ | -------------------------- |
| Title, description, content, difficulty, duration, minimum accuracy, XP, active and expiry dates | ✅                         |
| Identical content and rules for every participant                                                | ✅                         |
| Daily, weekly and monthly categories                                                             | ✅ generated automatically |
| Repeat submissions cannot repeat rewards                                                         | ✅                         |

## H. Leaderboards

| Requirement                                                              | Status |
| ------------------------------------------------------------------------ | ------ |
| Daily, weekly, monthly, global and challenge boards                      | ✅     |
| Class leaderboard                                                        | ✅     |
| Validated attempts only; pagination; no private data; defined tie-breaks | ✅     |

## J. Classrooms

| Requirement                                                                                          | Status                            |
| ---------------------------------------------------------------------------------------------------- | --------------------------------- |
| Create, edit, archive classes; join codes (regenerate, disable, expiry)                              | ✅                                |
| Students join with a code; removal; leaving                                                          | ✅                                |
| School-managed accounts with login cards and forced password change                                  | ✅                                |
| Announcements                                                                                        | ✅                                |
| Assignments: lesson or text, target WPM, minimum accuracy, time limit, attempts, due date, late work | ✅                                |
| Submission tracking (best attempt, target met, late)                                                 | ✅                                |
| Class analytics, improvement, needs-practice flags, weakest keys                                     | ✅                                |
| CSV reports                                                                                          | ✅                                |
| PDF reports                                                                                          | ⏳ deferred                       |
| Class competitions (best score in a window) and winner achievement                                   | ✅                                |
| Live real-time races (WebSockets)                                                                    | ⏳ deferred                       |
| Co-teacher invitations UI                                                                            | ⏳ (policies support co-teachers) |

## I, K–M. Profiles, notifications, admin portal, monetisation

Planned for Phases 6–7.
