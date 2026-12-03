# TypingLeague

> Formerly KeyMaster. Internal names (`config/keymaster.php`, `KEYMASTER_*` variables, `keymaster:*` commands, database names) keep the old name so existing installs keep working.

A keyboard-learning and typing competition platform for individual learners and schools.

**Stack:** Laravel 13 (PHP 8.3+, 8.4 recommended) · MySQL 8.0.16+ (8.4 LTS recommended) · React 19 + TypeScript via Inertia.js · Tailwind CSS 4 · Laravel Fortify · PHPUnit · Vitest/Playwright (from Phase 3).

> Status: **Phase 3 (Core typing experience)** code complete. See [`docs/IMPLEMENTATION_ROADMAP.md`](docs/IMPLEMENTATION_ROADMAP.md) for what exists and what is next.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `intl`, `mbstring`
- Composer 2
- Node 22+ and npm
- MySQL 8.0.16+ (CHECK constraints are enforced from this version)

## Local setup

```bash
git clone git@github.com:kaliyatilee/keymaster.git && cd keymaster
composer install
cp .env.example .env
php artisan key:generate

# Create the database and a migrator account (once):
#   CREATE DATABASE keymaster; CREATE DATABASE keymaster_test;
#   CREATE USER 'keymaster_migrator'@'localhost' IDENTIFIED BY '...';
#   GRANT ALL PRIVILEGES ON keymaster.* TO 'keymaster_migrator'@'localhost';
#   GRANT ALL PRIVILEGES ON keymaster_test.* TO 'keymaster_migrator'@'localhost';
#   GRANT CREATE USER ON *.* TO 'keymaster_migrator'@'localhost' WITH GRANT OPTION;  -- only needed to run keymaster:db-grants
# Then set DB_USERNAME / DB_PASSWORD / DB_APP_PASSWORD in .env

php artisan migrate --seed          # reference data + demo accounts (non-production only)
php artisan keymaster:db-grants     # least-privilege runtime account (see below)
npm install
composer dev                        # server, queue, logs and Vite together
```

After pulling new code, update an existing database with:

```bash
composer install && npm install
php artisan migrate
php artisan db:seed --class=ReferenceDataSeeder   # roles, levels, courses, achievements, leaderboards (safe to re-run)
npm run build                                       # or composer dev
```

Demo accounts (local only, password `password`):

| Role                            | Login                                |
| ------------------------------- | ------------------------------------ |
| Admin                           | `ada_admin` / admin@keymaster.test   |
| Teacher                         | `mr_tendai` / teacher@keymaster.test |
| Student                         | `sam_types` / student@keymaster.test |
| Teacher applicant               | `rudo_m`                             |
| Child awaiting parental consent | `kid_learner`                        |

Create the first real administrator in any environment with:

```bash
php artisan keymaster:create-admin you@example.com your_username --name="Your Name"
```

## Testing

Tests run against MySQL (database `keymaster_test`), because CHECK constraints and table-level grants are part of the security model.

```bash
php artisan test            # PHP feature + unit tests
vendor/bin/pint --test      # code style
vendor/bin/phpstan analyse  # static analysis (level 7)
npm run check               # lint + format
npm run types:check         # TypeScript
npm test                    # typing engine (Vitest, no PHP needed)
```

CI (`.github/workflows/tests.yml`) runs all of the above on every push, plus a migrate → rollback → migrate cycle.

## Security model in one paragraph

MySQL has no row-level security, so the browser never talks to the database: every request goes through Laravel policies and permission gates. The application runs as a **least-privilege MySQL account** created by `php artisan keymaster:db-grants`, which has `SELECT, INSERT` only on append-only tables (`xp_transactions`, `typing_attempts`, `typing_attempt_logs`, `attempt_moderations`, `audit_logs`). Even a bug or SQL injection cannot rewrite XP history or scores. Run the command after every migration. Details: [`docs/AUTHENTICATION_AND_SECURITY.md`](docs/AUTHENTICATION_AND_SECURITY.md).

## Documentation

| Document                                                                          | Contents                                  |
| --------------------------------------------------------------------------------- | ----------------------------------------- |
| [PRODUCT_REQUIREMENTS](docs/PRODUCT_REQUIREMENTS.md)                              | Vision, audiences, business model         |
| [FUNCTIONAL_REQUIREMENTS](docs/FUNCTIONAL_REQUIREMENTS.md)                        | Modules and rules, with phase status      |
| [SYSTEM_ARCHITECTURE](docs/SYSTEM_ARCHITECTURE.md)                                | Layers, folders, key decisions            |
| [DATABASE_SCHEMA](docs/DATABASE_SCHEMA.md) / [DATABASE_ERD](docs/DATABASE_ERD.md) | Tables, constraints, relationships        |
| [AUTHENTICATION_AND_SECURITY](docs/AUTHENTICATION_AND_SECURITY.md)                | Auth, roles, consent, grants              |
| [API_DOCUMENTATION](docs/API_DOCUMENTATION.md)                                    | Routes and their protection               |
| [IMPLEMENTATION_ROADMAP](docs/IMPLEMENTATION_ROADMAP.md)                          | Phases and the implementation checklist   |
| [TESTING_STRATEGY](docs/TESTING_STRATEGY.md)                                      | What is tested and how                    |
| [SCORING](docs/SCORING.md)                                                        | WPM and accuracy rules, anti-cheat checks |
| [DEPLOYMENT_GUIDE](docs/DEPLOYMENT_GUIDE.md)                                      | Production setup                          |
| [CHANGELOG](docs/CHANGELOG.md)                                                    | Changes by phase                          |
