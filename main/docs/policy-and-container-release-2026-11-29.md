# November 29, 2026 policy and container handoff

Registration now links to the November 29 terms and privacy notice. The November 18 URLs still serve their matching historical versions. Prior acceptance records stay intact; this change does not require existing users to accept again on their next visit.

Before a public or live-payment launch, confirm the responsible entity and privacy contact, document credential and backup retention periods, review shopping disclosures and remedies against applicable Philippine rules, and confirm invoicing and merchant obligations. Kody's payment acknowledgment is separate from any invoice the operator must issue. Confirm notices and agreements for the providers enabled in the target environment.

## Instructor proof that is no longer current

1. In **Staff tools > Instructor applications**, open an approved instructor and select **Require updated credentials**. Choose an immediate hold, or set a deadline. You can also set the next deadline when approving an application. Dates take effect at the start of the given day in UTC.
2. The instructor sees the requirement in their profile. Staff-scheduled changes also create an in-app notification. The instructor can submit private replacement proof before or after the deadline and see the current decision. An early submission does not postpone the hold if it remains unapproved.
3. The hold automatically blocks learner access at the deadline, with no scheduled job required. A later approval clears the hold. Existing moderation restrictions, learning records and financial records remain intact. A rejection does not clear the hold. Review paid access complaints through the existing support/refund workflow.

New and renewed approvals do not assign a default expiry. Reviewers should use the actual expiry or their documented review policy. Avoid asking for proof in ordinary email, profile fields, or comments. Credential retention and backup rules still need an operator decision.

## GitHub container publication

CI publishes to GitHub Packages after `verify` passes for a push to `main`. Pull requests build and smoke-test the container without publishing it. Manual runs do not publish. CI builds and smoke-tests the image before signing in to GHCR, then pushes the full Git commit SHA tag and advances `main`. The job uses GitHub's built-in token with package write permission. If a package of the same name already exists separately, check repository access in its settings. Review package visibility and grant pull access to intended consumers.

```sh
docker pull ghcr.io/<owner>/<repo>:main
docker pull ghcr.io/<owner>/<repo>:<full-commit-sha>
```

Use the digest from the publish logs (`ghcr.io/<owner>/<repo>@sha256:<digest>`) to pin a release or rollback. Publication does not deploy to Render, migrate a database or connect to Supabase. Review the web runtime, worker and scheduler layout, health checks, persistent private storage, secrets and migration procedure separately during rollout using the [Render and Supabase runbook](render-supabase.md).

## Start or reset the local Docker demo

From `main/`, copy `.env.demo.example` to `.env.demo` and `demo-accounts.example.json` to `demo-accounts.local.json`. Set a new `KODY_DEMO_APP_KEY` (a Laravel `base64:` key; generate with `php artisan key:generate --show`) and a demo-only `KODY_DEMO_DB_PASSWORD` in `.env.demo`. In the manifest, set each chosen email and a distinct password of 16?72 bytes. The example addresses are placeholders. Use accounts dedicated to the demo and do not reuse production passwords. The files are ignored by Git, and the account manifest is mounted only into the setup service. You can set `KODY_DEMO_ACCOUNTS_PATH` to keep it outside the checkout.

```sh
docker compose --env-file .env.demo -f compose.demo.yaml up --build -d
```

Open `http://localhost:8010` (or the port from `.env.demo`). On first startup, Compose migrates the isolated database and automatically loads 80 Tower floors, 3 published courses, 14 sample modules, and the seven verified demo logins. To run setup yourself, use `docker compose --env-file .env.demo -f compose.demo.yaml run --rm seed`. Repeating setup with the same accounts leaves state alone; it never changes existing passwords. Payment, external mail, Google sign-in and code execution stay disabled. To use a published image, set `KODY_DEMO_IMAGE` to its tag or digest, then use `pull` and `up --no-build -d` with the same Compose options.

A rebuild or redeploy leaves data on the two demo volumes. To erase **only the local demo database and demo files**, verify you are using the `kody-demo` project and run:

```sh
docker compose --project-name kody-demo --env-file .env.demo -f compose.demo.yaml down --volumes
```

Remove the local secret files when the demo is finished. Render and Supabase are separate: do not seed a shared or production database, and explicitly retire any separate hosted demo database or storage later under its own cleanup procedure.
