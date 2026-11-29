# November 29, 2026 policy and container handoff

Registration now links to the November 29 terms and privacy notice. The November 18 URLs still serve their matching historical versions. Prior acceptance records stay intact; this change does not require existing users to accept again on their next visit.

Before a public or live-payment launch, confirm the responsible entity and privacy contact, document credential and backup retention periods, review shopping disclosures and remedies against applicable Philippine rules, and confirm invoicing and merchant obligations. Kody's payment acknowledgment is separate from any invoice the operator must issue. Confirm notices and agreements for the providers enabled in the target environment.

## Instructor proof that is no longer current

- Notify the instructor privately of the reason. Request only the current proof needed and use an approved private submission process. Do not request proof in public profile fields, comments or ordinary email attachments.
- Use **Staff tools > Moderation** to withdraw affected modules, courses and challenges individually. Track which items were withdrawn for this reason separately from any other restrictions. If a learner loses paid access, review their purchase and available remedies; preserve the ledger.
- Once updated proof is accepted, restore only material withdrawn for this issue that has no remaining restriction. Keep the review and withdrawal history.

The app does not give current instructors an in-app resubmission flow or automatically hide all publications for stale credentials. Before automating, define which evidence expires and when. The next workflow should support private resubmission, a dedicated review state and a separate visibility restriction so reverification cannot undo unrelated moderation.

## GitHub container publication

CI publishes to GitHub Packages after `verify` passes for a push to `main`. Pull requests build and smoke-test the container without publishing it. Manual runs do not publish. CI builds and smoke-tests the image before signing in to GHCR, then pushes the full Git commit SHA tag and advances `main`. The job uses GitHub's built-in token with package write permission. If a package of the same name already exists separately, check repository access in its settings. Review package visibility and grant pull access to intended consumers.

```sh
docker pull ghcr.io/<owner>/<repo>:main
docker pull ghcr.io/<owner>/<repo>:<full-commit-sha>
```

Use the digest from the publish logs (`ghcr.io/<owner>/<repo>@sha256:<digest>`) to pin a release or rollback. Publication does not deploy to Render, migrate a database or connect to Supabase. Review the web runtime, worker and scheduler layout, health checks, persistent private storage, secrets and migration procedure separately during staging.
