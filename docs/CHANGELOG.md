# Changelog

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
