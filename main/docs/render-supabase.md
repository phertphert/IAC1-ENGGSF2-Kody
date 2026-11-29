# Deploy Kody on Render and Supabase

One live Kody deployment: Render runs the web service and Laravel worker processes;
Supabase hosts the PostgreSQL database. Laravel still owns accounts and authentication.
The local presentation Compose project is separate and is never run on Render.

## Prepare the database

1. Create a dedicated Supabase project. Choose a region near the Render services
   (Singapore when available on both). Disable the Supabase Data API for this
   Laravel-only project **before** migrating. Keep PostgreSQL SSL enforcement on.
2. In **Connect**, copy the **Session pooler** fields (port `5432`). Use the
   username exactly as shown, including the project suffix. Do not use the
   transaction pooler on port `6543` for this setup. Enter the database password
   directly in Render; no Supabase Auth key or service-role API key is needed.
3. Use `DB_SSLMODE=verify-full` and `DB_SSLROOTCERT` pointing to the Supabase CA
   saved as a Render Secret File. Verify TLS from the deployed environment.
   Keep the project and database dedicated to Kody. Review least-privilege
   runtime access and verify migration/backup/restore before inviting people.

See the official [Laravel connection guide](https://supabase.com/docs/guides/getting-started/quickstarts/laravel)
and [SSL setup](https://supabase.com/docs/guides/platform/ssl-enforcement).

## Create Render services

Use **Existing Image** and pin `ghcr.io/phertphert/iac1-enggsf2-kody@sha256:<verified-digest>`.
Use the same digest for all processes and review the registry package access if
it is private. Image publication by GitHub Actions does not trigger a Render
rollout; update the digest on Render after verifying a release.

| Service | Command | Notes |
| --- | --- | --- |
| Web service | Image default (Apache) | `PORT=8000` or use Render's injected port. Health check path `/ready`. |
| General worker | `php artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60` | Run continuously. |
| Evaluation worker | `php artisan queue:work database --queue=code-execution --sleep=3 --tries=3 --timeout=60` | Provision and verify before enabling Judge0. |
| Scheduler | `php artisan schedule:run` | A single Render cron job, `* * * * *` in UTC. |

Use `php artisan migrate --force` as the web service's pre-deploy
command, and run it from **one** service only. After the initial migration,
run `php artisan db:seed --class=TowerLevelSeeder --force` separately to install
baseline curriculum. Never run `migrate:fresh`, `DockerDemoSeeder`, or an
unqualified `db:seed` for the live database. Seed no accounts. Approve and
verify first-administrator provisioning and recovery before public signups.

Render supports pre-deploy commands on paid web services. Budget for background
workers and cron separately. Do not assume a free web service can replace the
live setup; its filesystem is ephemeral and it blocks SMTP port 587.
See Render's [image deployment](https://render.com/docs/deploying-an-image),
[deploy commands](https://render.com/docs/deploys) and [free plan limits](https://render.com/docs/free).

## Shared environment

Use an environment group for values shared across web, workers and scheduler.
Create a new `APP_KEY` for a fresh database using `php artisan key:generate --show`
in a trusted shell. Set it once and retain a protected backup. If moving an
existing database with encrypted records, preserve its existing key securely.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<the-live-render-hostname>
APP_ALLOWED_HOSTS=<the-live-render-hostname>
LOG_CHANNEL=stderr
DB_CONNECTION=pgsql
DB_HOST=<session-pooler-host>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=<session-pooler-username>
DB_SSLMODE=verify-full
DB_SSLROOTCERT=/etc/secrets/supabase-ca.crt
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
JUDGE0_ENABLED=false
XENDIT_ENABLED=false
XENDIT_SANDBOX_ENABLED=false
GOOGLE_AUTH_ENABLED=false
```

Supply `APP_KEY` and `DB_PASSWORD` privately as Render environment variables.
Do not set `DB_URL` when using these separate fields. Add the exact live host
and any required health-check host to `APP_ALLOWED_HOSTS`. Set `TRUSTED_PROXIES`
only after confirming the actual ingress peers and forwarded-header handling;
never use a wildcard or substitute Render outbound IPs for ingress addresses.
Test HTTPS links, redirects, cookies and client-IP rate limiting before launch.

## Gate the public launch

- Use shared private object storage for credentials, module media, and profile
  pictures. Kody's existing S3 disk expects AWS ACL and encryption options.
  Do not assume that changing the endpoint to Supabase Storage is compatible.
  Use a verified private AWS S3 bucket with `INSTRUCTOR_CREDENTIAL_DISK=s3`,
  `MODULE_MEDIA_DISK=s3`, and `PROFILE_PICTURE_DISK=s3`, or verify a compatible
  adapter separately. A local Render disk is not shared with workers or cron.
- Check `/up`, `/ready`, the login page, asset loading, `migrate:status`,
  `schedule:list`, and the worker heartbeat and queue coverage commands. Verify
  that private files survive redeploy and remain inaccessible to other users.
- Configure and validate Mailgun separately before opening registration and
  account recovery. Turn on payments, payouts, and code execution only after
  their own acceptance checks. Do not import local demo records or credentials.
- Record the digest, migration result and backup plan in the existing
  [release evidence index](release-evidence-index.md). On rollback, check schema
  compatibility before redeploying the prior digest; do not automatically roll
  back database migrations.
