# Run the presentation on Render

Use the existing Render web service with a **dedicated presentation Supabase project**. Do not point Xendit Test Mode at a production database with real accounts or funds. A redeploy does not erase Supabase. The bootstrap writes an audit marker that prevents live payments, refunds, and payouts on this database, even if the provider flags are changed later. Use a separate database for live payments.

## Deploy the release

Deploy the merged Git commit if Render builds from the repository. If Render pulls from GHCR, wait for `publish-container` on the **main push**. Then deploy `ghcr.io/phertphert/iac1-enggsf2-kody:<full-main-sha>` or pin its digest. GitHub does not publish a release image for a pull request.

Keep the existing Supabase Session Pooler configuration (`DB_PORT=5432`, `DB_USERNAME=postgres.<project-ref>`, `DB_SSLMODE=verify-full` and a readable `DB_SSLROOTCERT`), database queue, and Mailgun HTTPS mailer. Leave `DB_URL` and `DB_QUEUE_CONNECTION` unset so Laravel and its workers use the same database. Set these on the Render service:

```dotenv
APP_URL=https://kody.games
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90
KODY_AUTO_MIGRATE=true
KODY_EMBEDDED_WORKER=true
KODY_PRESENTATION_SUPABASE_PROJECT_REF=<demo-project-ref>
XENDIT_SANDBOX_ENABLED=true
XENDIT_ENABLED=false
XENDIT_CONTRACT_VERIFIED=false
XENDIT_SANDBOX_RETURN_URL=https://kody.games/wallet
```

Set `XENDIT_SECRET_KEY` to the Test Mode development key and set `XENDIT_BUSINESS_ID` and `XENDIT_CALLBACK_TOKEN` from the same account in Render's Environment settings. In Xendit Test Mode, set `https://kody.games/webhooks/xendit` as the Payments API webhook endpoint for `payment.capture`, `payment.failure`, and `payment_request.expiry`. Keep the live account's webhook settings separate. See [Xendit Payments API webhook events](https://docs.xendit.co/docs/payments-api-webhooks).

If checkout reports that new provider activity is paused, check the site's provider admission and budget settings. When `KODY_BUDGET_ENFORCED=true`, the current month's cost report must exist and be below the limit.

## Store lesson files and instructor credentials

Create a **private** bucket in the same Supabase project's Storage section. Under Storage settings, enable [S3 access](https://supabase.com/docs/guides/storage/s3/authentication) and generate a server access key pair. Copy the exact endpoint and region from that project's S3 connection details. These credentials are for the server only and are separate from the database password and Supabase API keys. Configure Render and the local presentation profile with:

```dotenv
MODULE_MEDIA_DISK=s3
INSTRUCTOR_CREDENTIAL_DISK=s3
AWS_ENDPOINT=<Supabase Storage S3 endpoint>
AWS_DEFAULT_REGION=<region from Supabase>
AWS_BUCKET=<private bucket name>
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_ACCESS_KEY_ID=<Supabase S3 access key id>
AWS_SECRET_ACCESS_KEY=<Supabase S3 secret key>
```

This keeps lesson attachments and verification files through a redeploy. Container-local storage on Render Free is ephemeral. Do not make the bucket public for the demonstration.

## Seed the site from Windows

After the new container is deployed and `/ready` succeeds, use the same source revision in your local checkout. In `main/`, create an ignored `.env.production` with the presentation service's `APP_ENV=production`, `APP_KEY`, `APP_URL`, `DB_*`, private-storage settings, and presentation project ref. Use a local filesystem path for the Supabase CA. Check that your shell has no exported values overriding this profile. Run `php artisan --env=production migrate:status` first to confirm the intended migrated database. Then run:

```powershell
php artisan --env=production kody:bootstrap-launch --presentation --with-catalog `
  --admin-email=support@kody.games --admin-username=kody_admin `
  --curator-email=20244042@s.ubaguio.edu --curator-username=kody_instructor `
  --moderator-email=20244549@s.ubaguio.edu `
  --contributor-email=20244548@s.ubaguio.edu `
  --learner-email=20240821@s.ubaguio.edu
```

The command verifies or seeds the five accounts and publishes the Tower, starter courses, modules, challenges, FAQs, and **Practice: Put instructions in order**, a 25 KB module. The included lesson attachments are written to private storage. Role or username conflicts stop the command without overwriting an account. On an existing demo install, supply the existing Administrator and Instructor usernames if they differ. The first run refuses databases containing unrelated accounts or prior wallet activity. Do not delete accounts to force it through; use a clean presentation project if necessary.

New users get random, undisclosed passwords. Claim only the accounts whose mailboxes you control using **Forgot password?** at `/recover`. The command does not send emails or reset existing passwords. The Instructor role can publish the seeded content, but it does not imply a verified badge. To demonstrate a badge, have a separate Learner or Contributor submit valid credentials via the Instructor application, then have the Moderator review and approve the application. The seeded Instructor has no credential application to review. Never upload a real credential document during screen sharing.

## Judge0 worker

Copy the working `JUDGE0_URL`, `JUDGE0_RAPIDAPI_HOST`, `JUDGE0_RAPIDAPI_KEY`, `JUDGE0_PYTHON_ID`, `JUDGE0_JAVA_ID`, and `JUDGE0_CPP_ID` values into the service's Environment settings. Keep the key private. Set `JUDGE0_ENABLED=true`. With `KODY_EMBEDDED_WORKER=true`, the new image starts a separate `code-execution` worker along with the general worker and scheduler. No second worker service is needed for this demo.

With the same Judge0 values in your local `.env.production`, run:

```powershell
php artisan --env=production kody:judge0-check
php artisan --env=production kody:queue-check
```

The first checks the provider's compiler IDs and limits and stores the verified profile in the shared database. It sends no code. After the scheduler has run, the second should report a recent probe for `code-execution`, `payments`, `notifications`, and `default`. Then submit one normal solution to a seeded challenge to verify the path from browser to worker to result.

If the Render image has not yet been updated or you deliberately run the evaluator on a separate host, use the same app revision and private production profile there:

```powershell
php artisan --env=production queue:work database --queue=code-execution --sleep=3 --tries=3 --timeout=60
```

The general worker is still needed for payments and queued notifications such as receipts. Free web services spin down after 15 minutes without inbound traffic; embedded workers stop with the web process. Open `/ready` and check the queues before the demonstration. See [Render Free service limits](https://render.com/docs/free).

## Rehearse the purchase

1. Sign in as the Learner. In Wallet, choose **Starter** (PHP 100 simulated for 105 KB). Review the total, confirm once, and opt into the email receipt if you want to show Mailgun delivery.
2. Select **Continue to Xendit** when checkout is ready and use the Test Mode payment flow. Returning to Kody does not credit KodeBits. Wait for verified confirmation before showing the balance and receipt.
3. Unlock **Practice: Put instructions in order** for 25 KB. From a zero starting balance, Wallet should now show 80 KB. Sign in as the Instructor and open Earnings to see the sale and pending creator share.
4. Explain that cash earnings mature after 14 days and the minimum payout is PHP 500. Cash payouts and provider refunds are disabled in this presentation mode. The virtual balance, receipt, and displayed earnings represent simulated activity; no money is collected or paid out.
