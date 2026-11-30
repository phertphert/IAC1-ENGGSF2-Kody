# Deploy Kody on Render and Supabase (`kody.games`)

One live Kody deployment: Render runs the web service and Laravel background delivery;
Supabase hosts the PostgreSQL database; Name.com manages `kody.games` DNS; Mailgun sends
transactional emails from `support@kody.games`. Laravel still owns accounts and authentication.
The local presentation Compose project is separate and is never run on Render. For a hosted classroom demonstration, follow the [Render presentation runbook](render-presentation.md).

## 1. Prepare Supabase PostgreSQL

1. Create a dedicated Supabase project in **Singapore (`ap-southeast-1`)** to match Render Singapore.
2. Disable the Supabase Data API for this Laravel-only project **before** migrating. Keep PostgreSQL SSL enforcement enabled.
3. In **Connect → Session pooler** (port `5432`), copy:
   - `DB_HOST` (e.g. `aws-0-ap-southeast-1.pooler.supabase.com`)
   - `DB_PORT=5432`
   - `DB_DATABASE=postgres`
   - `DB_USERNAME` (exact string including project ref, e.g. `postgres.<project-ref>`)
   - `DB_PASSWORD` (enter privately in Render)
   Do not use the transaction pooler on port `6543`, and do not set `DB_URL`.
4. Download the **Supabase SSL Root CA certificate** from **Project Settings → Database → SSL Configuration** and save it as a Render **Secret File** mounted at `/etc/secrets/supabase-ca.crt` with `DB_SSLMODE=verify-full`.

## 2. Deploy on Render (Free Web Service Blueprint or Paid Multi-Service)

### Option A — Render Free Web Service (Quick Pilot via `render.yaml`)

This repository includes a root [`render.yaml`](../../render.yaml) Blueprint pre-configured for `kody.games`:
- **Runtime:** Docker (`main/Dockerfile`, `PORT` auto-injected, health check `/ready`)
- **Mail transport:** `mailgun-api` (HTTPS port `443` — avoids Render Free's outbound SMTP port `587` block)
- **Migrations & background queue:** `KODY_AUTO_MIGRATE=true` runs idempotent `migrate --force` and `TowerLevelSeeder` on container boot; `KODY_EMBEDDED_WORKER=true` runs the database queue consumer (`payments,notifications,default`) and minute scheduler inside the web container. When `JUDGE0_ENABLED=true`, it also starts a separate `code-execution` worker.
- **HTTPS:** `APP_FORCE_HTTPS=true` ensures generated URLs, verification links, and sandboxed Office preview bundles always use `https://kody.games`.
- **Storage note:** Render Free uses ephemeral container storage (`local` disk). Private uploaded files (profile pictures, credentials, lesson attachments) work during a live container lifecycle but reset on redeploy until a private S3-compatible bucket is attached.

### Option B — Paid Multi-Service Production Layout

For sustained traffic or persistent queues without Free-tier spin-down, leave `KODY_AUTO_MIGRATE=false` and `KODY_EMBEDDED_WORKER=false`, pin `ghcr.io/phertphert/iac1-enggsf2-kody@sha256:<verified-digest>`, and run separate Render services:

| Service | Command | Notes |
| --- | --- | --- |
| Web service | Image default (`kody-entrypoint`) | Health check path `/ready`; pre-deploy `php artisan migrate --force`. |
| General worker | `php artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60` | Run continuously. |
| Evaluation worker | `php artisan queue:work database --queue=code-execution --sleep=3 --tries=3 --timeout=60` | Provision before enabling Judge0. |
| Scheduler | `php artisan schedule:run` | Single Render cron job, `* * * * *` UTC. |

## 3. Configure Mailgun (`support@kody.games`) & Name.com DNS (`kody.games`)

1. **Mailgun (`Sending → Domains → kody.games`):**
   - Confirm SPF, DKIM (`<selector>._domainkey.kody.games`), and DMARC (`_dmarc.kody.games`) are all **Verified**.
   - Keep **MX records on Titan Email (`mx1.titan.email`, `mx2.titan.email`)** so inbound mail to `support@kody.games` continues reaching your inbox.
   - Under **Sending → Domain Settings → Tracking**, turn **Click Tracking OFF** so Mailgun never rewrites Kody's fragment-based verification or recovery links.
   - Generate a **Domain Sending API Key** (Mailgun → **Sending → Domain Settings → Sending API Keys**) and save it in Render as `MAILGUN_API_KEY` (with `MAILGUN_DOMAIN=kody.games`, `MAILGUN_ENDPOINT=api.mailgun.net` for US or `api.eu.mailgun.net` for EU).
2. **Name.com DNS (`kody.games`):**
   - In Render Web Service → **Settings → Custom Domains**, add `kody.games` and `www.kody.games`.
   - Add the exact **A / ALIAS** record for `@` (`kody.games`) and **CNAME** record for `www` shown by Render in Name.com's **Manage DNS Records** panel.
   - Keep `APP_ALLOWED_HOSTS=kody.games,www.kody.games,<your-service>.onrender.com`.

## 4. Seed Production Data & First Administrator

Never run `migrate:fresh`, `DockerDemoSeeder`, or `LocalRoleAccountsSeeder` against Supabase.
Once the web service is live and migrated, run the audited bootstrap command once (from Render Shell or a local shell connected temporarily to Supabase with the same `DB_*` & `APP_KEY` values):

```sh
php artisan kody:bootstrap-launch \
  --admin-email=your-real-admin@kody.games \
  --admin-username=your_admin_username \
  --with-catalog
```

This idempotently:
1. Creates your real verified Administrator account (prompting for a strong 12–32 character password without printing or storing it in plaintext, or reading `KODY_BOOTSTRAP_ADMIN_PASSWORD`).
2. Installs all **80 Tower floors** (`TowerLevelSeeder`).
3. With `--with-catalog`, publishes the curated starter courses, modules, coding challenges, and Help/FAQ articles using Kody's real publishing and review services under a dedicated editorial curator (`kody_curriculum`) reviewed by your Administrator.

## 5. Enable Google Sign-In & Registration on `kody.games` (Optional)

1. In **Google Cloud Console → APIs & Services → OAuth consent screen**, configure your External app (`Kody`, support email `support@kody.games`, scopes `openid` and `email`, privacy URL `https://kody.games/privacy/2026-11-30`, terms URL `https://kody.games/terms/2026-11-30`).
2. Under **Credentials → Create Credentials → OAuth client ID → Web application**:
   - **Authorized JavaScript origins:** `https://kody.games`
   - **Authorized redirect URIs:** `https://kody.games/auth/google/callback`
3. In Render `kody-web` → **Environment**, set:
   - `GOOGLE_AUTH_ENABLED=true`
   - `GOOGLE_CLIENT_ID=<your-client-id>`
   - `GOOGLE_CLIENT_SECRET=<your-client-secret>`
   - `GOOGLE_REDIRECT_URI=https://kody.games/auth/google/callback` (must match `APP_URL` scheme & host exactly)
4. New users can click **Continue with Google** on `/register` (chooses a username, backup Kody password, and accepts Terms). Existing email-only users sign in with their Kody password and open **Your profile → Manage Google sign-in** (`/account/google`) to connect Google safely without automatic email takeover.

## 6. Verify Before Opening Signups

1. Run `php artisan kody:setup-status` — confirms Mailgun HTTPS API, HTTPS URL, and disabled deferred providers without making external calls.
2. Check `https://kody.games/up`, `https://kody.games/ready`, `https://kody.games/login`, `https://kody.games/terms/2026-11-30`, and `https://kody.games/privacy/2026-11-30`.
3. Register a test Learner account, verify the 6-digit code / link arrives from `support@kody.games`, complete the 2-step coding proficiency onboarding, and test profile picture upload & preview.
4. Record the verified digest, migration status, and backup plan in [release-evidence-index.md](release-evidence-index.md).
