# Kody (`main/`)

Laravel 13 modular monolith with PostgreSQL 17 as the canonical database.

Start with [`AGENTS.md`](AGENTS.md), [`docs/README.md`](docs/README.md), and [`docs/architecture.md`](docs/architecture.md). The [`docs/implementation-status.md`](docs/implementation-status.md) map indexes feature scope and traceability, while owner-deferred integrations remain tracked in [`docs/deferred-features.md`](docs/deferred-features.md).

## Platform Highlights

- **Tower & Learning Games:** Editable 80-level Tower across Beginner, Intermediate, and Expert tracks; Logic Garden + 7 Arcade engines + mixed multi-question quizzes; Pseudocode / Java / PHP / C++ syntax switcher; timed speed-bonus XP, Quiz Sprint countdowns, tab-focus awareness, and S/A/B Pace Ranks.
- **Coding Challenges:** Dual-pane problem workbench with pixel-aligned line numbers, IDE typing QoL (smart Enter auto-indent, bracket/quote pairing, closing-brace outdent, smart Backspace, `Ctrl+/` comments, `Ctrl+D` line duplication, `Esc` + `Tab` keyboard exit), and difficulty-scaled Challenge Pace Timers.
- **Creator Studio & Credentials:** Module/Course/Challenge authoring (with optional beginner course templates inside Create Course and Grid/List view toggles), private PDF/DOCX/PPTX document attachments, YouTube ownership verification, Instructor Verification Guidelines with self-service credential uploads, Content Validator program with KodeBit perks, Coursera-style Creator Profiles with verified learner ratings, and downloadable/verifiable PDF Certificates.
- **Studio Craft UI & Application States:** Shared light/dark design system in [`resources/css/design-system.css`](resources/css/design-system.css) with custom UI for empty states (`<x-empty-state>`), semantic status/alert/locked/pending banners (`<x-state-banner>`), offline/online banners, form submission spinners, and branded error pages (`403`, `404`, `419`, `429`, `500`, `503`).
- **Live Deployment & Provider Status:** Hosted live at **[https://kody.games](https://kody.games)** on Render + Supabase ([`docs/render-supabase.md`](docs/render-supabase.md)) with **Judge0**, **Google OAuth**, and **transactional SMTP** active. **Xendit** live GCash payments remain paused pending business permit / merchant onboarding while its full ledger, receipt, and sandbox adapter code stays ready; `php artisan kody:setup-status` performs sanitized read-only checks without network calls. See [`docs/integration-setup.md`](docs/integration-setup.md).

## Development Setup

Commands below run from `main/`.

**Requirements:** PHP 8.4.1+ (`ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `tokenizer`, `xml`, `zip`), Composer 2, Node 22.12+ with npm, and PostgreSQL 17. Verify platform requirements with `composer check-platform-reqs`.

Create dedicated local PostgreSQL roles and databases `kody` and `kody_test` (never point tests at a non-disposable database).

```sh
composer install
cp .env.example .env
cp .env.testing.example .env.testing
# Configure DB host/port/login/password in .env and .env.testing
php artisan key:generate
php artisan key:generate --env=testing
php artisan migrate
php artisan db:seed --class=TowerLevelSeeder
php artisan migrate --env=testing
npm ci
npm run build
php artisan about
php artisan migrate:status
```

> **Windows (PowerShell):** Use `Copy-Item` instead of `cp`, and set `$env:KODY_TEST_PHP = 'C:\path\to\php.exe'` (full PHP binary with `pdo_pgsql`, not a `.bat` wrapper) before running Node/Playwright PHP-backed fixtures.

### Optional Local Development Accounts

- **Local Administrator:** `php artisan kody:admin-create-local admin@kody.local` (add `--generate` to write credentials to ignored private storage). See [`docs/local-administrator-setup.md`](docs/local-administrator-setup.md).
- **Five Verified Local Role Accounts:** `php artisan db:seed` (requires `APP_ENV=local` and loopback PostgreSQL; reruns preserve existing accounts and passwords). Production/staging seeds create no development accounts.

### Running Locally

Run in separate terminals:

```sh
php artisan serve
npm run dev
php artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60
php artisan queue:work database --queue=code-execution --sleep=1 --tries=3 --timeout=60
php artisan schedule:work
```

## Testing & Quality Checks

```sh
composer validate --strict
composer check-platform-reqs
composer lint                  # Pint formatting check (use `composer format` to auto-fix)
composer analyse               # PHPStan / Larastan static analysis (0 errors)
composer audit                 # PHP dependency advisory check
composer test                  # Full Pest test suite against PostgreSQL `kody_test`
npm audit --audit-level=high   # Frontend dependency advisory check
npm run lint:js                # JavaScript syntax check across all modules
npm run test:games             # Frontend unit & interpreter parity tests
npm run build                  # Vite app + Office preview production build
```

### Browser & Recovery Verification

```sh
npx playwright install chromium
npm run test:browser           # Full Chromium journeys & Axe WCAG AA light/dark audits

npx playwright install firefox webkit
npm run test:browser:engines   # Cross-engine Chromium / Firefox / WebKit checks

npm run test:restore           # Isolated PostgreSQL upgrade & 90-table restore rehearsal
```

Notes:
- `phpunit.xml` enforces `APP_ENV=testing`, `DB_CONNECTION=pgsql`, and database `kody_test`. Run `php artisan config:clear` before switching environments or running browser tests.
- GitHub Actions runs the complete pipeline from [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) on pull requests and `main` pushes.

## Health Probes & Environment Conventions

- `GET /up` returns `200 {"status":"ok"}` after boot without touching the database.
- `GET /ready` runs `SELECT 1` and returns `200 {"status":"ok"}` or `503 {"status":"unavailable"}` with `no-store` caching and no web/session middleware.
- Use `config()` in application code and `env()` only in `config/*.php`. UTC is canonical in storage (`Asia/Manila` for user-facing daily streaks and weekly schedules).
- Use `HASH_DRIVER=argon2id` outside disposable tests; set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, and verified RDS TLS (`DB_SSLMODE=verify-full`) in production. See [`docs/deployment-operations.md`](docs/deployment-operations.md) for full release, worker, cron, and backup guidance.
