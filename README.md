# Kody — Gamified Programming Learning Platform & Course Management System

**Live site:** [https://kody.games](https://kody.games) *(deployed on Render + Supabase PostgreSQL)*

Kody is a game-first programming education platform built as a **Laravel 13 modular monolith** backed by **PostgreSQL 17**, combining an 80-level progression Tower, 7 interactive coding arcade engines, timed quizzes, a full coding-challenge IDE, and a moderated Creator Studio & Course Management System.

## Live Deployment & Integration Status

| Service | Status on `kody.games` | Notes |
| --- | --- | --- |
| **Hosting & Database** | Active | Containerized Laravel app on Render (`render.yaml`) backed by Supabase PostgreSQL (`main/docs/render-supabase.md`) |
| **Judge0 Code Execution** | Active | Live Python, Java, and C++ sandboxed challenge evaluation |
| **Google OAuth & YouTube Verification** | Active | Account linking, sign-in, and creator YouTube embed ownership checks |
| **Transactional Email (SMTP)** | Active | Verification OTP/links, account recovery, and notification delivery |
| **Xendit (GCash Payments)** | Paused (Code Ready) | Full FIFO ledger, receipts, and webhook/reconciliation flows are implemented; live checkout remains paused pending business permit / merchant onboarding |

## Core Capabilities

- **80-Level Kody Tower (3 Skill Tracks):** Independent Beginner, Intermediate, and Expert tracks with guest trials (levels 1–3), server-validated sequential unlocks, immutable level revisions, and Manila-timezone daily streaks.
- **Interactive Coding Games & Timed Quizzes:** Logic Garden plus 7 Arcade templates (`pixel-studio`, `number-machine`, `sort-lab`, `terminal-quest`, `logic-switchboard`, `string-forge`, `memory-trail`) and mixed multi-question quizzes (multiple choice, short answer, matching) featuring:
  - Live **Pseudocode / Java / PHP / C++** syntax style switching over shared deterministic interpreters
  - **Speed-bonus XP timers**, **Quiz Sprint countdowns**, tab-focus awareness, and **S / A / B Pace Ranks**
  - Focused play surfaces, step-by-step trace/prediction/repair modes, and accessible light & dark themes
- **Coding Challenges & Weekly Quests:** Problem workbench with pixel-aligned line-numbered code editor (smart auto-indent, bracket/quote pairing, comment toggling, line duplication, keyboard-safe `Esc` + `Tab`), difficulty-scaled **Challenge Pace Timer**, attempt budgets, and weekly published podium archives.
- **Creator Studio, Moderation & Credentials:**
  - Module, Course (with optional beginner course templates and Grid/List views), and Coding Challenge authoring with private PDF/DOCX/PPTX resources and YouTube ownership verification
  - **Instructor Verification Guidelines**, self-service private credential uploads/reuploads, and the **Instructor Content Validator** program with audited KodeBit review perks
  - **Coursera-style Public Creator Profiles**, verified learner ratings, and downloadable/verifiable **PDF Certificates** (`KODY-CERT-...`)
- **Governance, Economy & Reporting:** Role-based access control (`Learner`, `Contributor`, `Instructor`, `Moderator`, `Administrator`), Transaction-owned KodeBit/cash ledger, private transaction registers, and PDF/XLSX financial & business reports.
- **Studio Craft Design System & State UI:** Consistent tactile UI across light and dark modes with dedicated custom UI for empty states, semantic status/alert/locked/pending banners, offline detection, form submission spinners, and branded HTTP error pages (`403`, `404`, `419`, `429`, `500`, `503`).

## Repository Structure

| Path | Purpose |
| --- | --- |
| [`main/`](main/) | Laravel 13 application (`app/`, `database/`, `resources/`, `routes/`, `tests/`, `docs/`) |
| [`main/README.md`](main/README.md) | Detailed developer setup, queues, testing, health probes, and operations guide |
| [`main/docs/README.md`](main/docs/README.md) | Categorized index of architecture, policy, security, and implementation documentation |
| [`.github/workflows/ci.yml`](.github/workflows/ci.yml) | Full CI pipeline (PHP 8.4, Node 22, PostgreSQL 17, Pint, PHPStan, Pest, Playwright, restore rehearsal) |
| [`render.yaml`](render.yaml) | Container deployment blueprint |
| [`Kody-SRS-V1.4-APPROVED.docx`](Kody-SRS-V1.4-APPROVED.docx) | Approved Software Requirements Specification (canonical copy) |

## Quickstart

All application commands run inside `main/`. Requirements: **PHP 8.4.1+** (`pdo_pgsql`, `gd`, `intl`, `zip`, `mbstring`, `openssl`), **Composer 2**, **Node 22.12+**, and **PostgreSQL 17**.

```sh
cd main
composer install
cp .env.example .env
cp .env.testing.example .env.testing
php artisan key:generate
php artisan key:generate --env=testing
php artisan migrate
php artisan db:seed --class=TowerLevelSeeder
npm ci
npm run build
```

Run the local development servers and background workers:

```sh
php artisan serve
npm run dev
php artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60
php artisan schedule:work
```

## Verification Suite

```sh
cd main
composer validate --strict
composer lint                 # Laravel Pint formatting check
composer analyse              # PHPStan / Larastan static analysis
composer test                 # Full Pest backend suite (PostgreSQL)
npm run lint:js               # JavaScript syntax validation
npm run test:games            # Frontend unit & interpreter parity tests
npm run build                 # Production Vite & Office-preview bundles
npm run test:browser          # Playwright Chromium journeys & Axe WCAG AA audits
npm run test:browser:engines  # Cross-engine Chromium / Firefox / WebKit checks
npm run test:restore          # 90-table PostgreSQL upgrade & restore rehearsal
```

See [`main/README.md`](main/README.md) for Windows-specific test configuration (`KODY_TEST_PHP`), local role fixtures, and production operations, and [`main/docs/README.md`](main/docs/README.md) for the full documentation map.
