# Changelog

## Unreleased

### Skeleton

- Fixed: the skeleton required `ubixsys/ubixcore: ^0.2`, which in Composer means 0.2.x, so
  `composer create-project ubixsys/ubixcore-skeleton` installed framework **v0.2.1** instead of
  the current release. It now requires `^0.47`. Projects created from the skeleton before this
  should run `composer require 'ubixsys/ubixcore:^0.47'` (v0.2.1 is also one of the tags the
  history-scrub runbook lists for the hardcoded bearer token).
- New: `tests/SkeletonComposerTest.php` fails when the skeleton's requirement does not allow the
  newest `## x.y.z` release in this changelog, so each release MR has to move it too.

### Media

- **New (breaking for implementers):** `MediaStorageServiceInterface::deleteObjectsUnderPrefix(string $prefix): int`
  removes every object under a "directory" prefix (non-empty, relative, ending in `/`, no `..`),
  listing with ListObjectsV2 and deleting each 1,000-key page with one DeleteObjects call; per-key
  errors S3 returns inside a 200 are treated as failures, as are a page marked truncated with no
  continuation token and a listed object without a key, so a partial delete never reports success. For outputs written as a family whose file
  names the caller does not track, such as a versioned HLS package. Any class implementing the
  interface outside uBixCore must add the method.

### CI

- New: the build jobs pass `--build-arg APP_VERSION=$CI_COMMIT_SHORT_SHA` to the runtime image
  and to each `app/*Js` / `app/*Go` runtime image. A host Dockerfile that declares
  `ARG APP_VERSION` and `ENV APP_VERSION=${APP_VERSION}` now knows at runtime which commit it
  was built from; before, such an image always said its default (for example `unknown`).
  Dockerfiles that do not declare it are unaffected. See `ci/README.md`.
- **Notifications by purpose.** The pipeline and the deploy and promote scripts post to
  Discord by what happened, not to one `ops` channel: deploys and promotions to `deploys`;
  migrations applied or held, and destructive-migration acknowledgements, to `database`;
  scheduled maintenance to `maintenance`; a failed deploy and failed migrations to `alerts`
  (they used to go to `ops` with the routine news). Each reads `<channel>_webhook_url` as
  before and falls back to `ops_webhook_url` when its own key is missing, `alerts` included (a
  failure in the routine channel beats a silent one), so nothing goes quiet. The skeleton's
  `vault-ci-setup.sh` seeds whichever Discord keys are set, `ops` included, and leaves out empty
  ones. The unused `reviews` channel is gone from the docs.
- **Changed (security):** the merge sign-off gate (`ci/require-approval.yml`,
  `ci/bin/require-approval.sh` and `bin/ubix ci:requireApproval`) now counts an Approve or 👍
  only from users listed in `UBIX_APPROVAL_OWNERS` / `MERGE_APPROVAL_OWNERS`. Before, any user
  other than the author passed it, so a bot or agent token, or anyone able to 👍 a public MR,
  could satisfy the gate. Other sign-offs are logged as "not counted". `ci:requireApproval`
  now fails when no owners are set (the shell gate already did). Hosts: make sure every person
  whose sign-off should count is in the owners list.

### Agents

- **Approval checklist on every agent MR.** `docs/standards/branching-and-git-workflow.md`
  § Approval checklist (v0.15): an agent posts a comment pairing each commit's claim with its
  evidence and a one-step check, before asking for sign-off and after every push. The new
  `approval-checklist` skill in `.claude/skills/` has the steps and format.

- `CLAUDE.md` and the branching standard: agents now resolve review threads themselves once
  they have replied with a `Fixed:` / `Dismissed:` / `Deferred:` marker, posting as their own
  bot account; they still never approve, 👍, press merge or arm auto-merge.

### Database

- New: optional `MYSQL_TIME_ZONE`. When set, every new MySQL connection (read, write and
  migration) runs `SET time_zone = ?` with the value bound. Accepts `SYSTEM`, an offset such
  as `+00:00`, or a named zone. Unset, behaviour is unchanged. A malformed value, or one the
  server refuses, fails loudly with an error naming `MYSQL_TIME_ZONE`; named zones need the
  server's time-zone tables loaded, so use `SYSTEM` or an offset where they are not. See
  `docs/standards/database.md` and `.env.example`.

### uBixVault

- `VAULT_AUTH_PATH` names the auth mount the service-account login uses (default
  `kubernetes`, so nothing changes when it is unset). A role on a `jwt` mount, or on a
  mount enabled under another name, could not log in before: the path was hard-coded.
  The value must be one path segment (letters, digits, `-`, `_`); anything else, such
  as `jwt/x` or `../sys`, fails the login before the vault is contacted. Only the
  service-account login reads it: with a static `VAULT_TOKEN` it is ignored. New
  `VaultService::loginWithServiceAccountJwt()`; `loginKubernetes()` is unchanged.
- Fix: `VAULT_DB_STRATEGY` is an allowlist. Unset, `kv`, `dynamic` and `none` work as
  before; any other value (`Dynamic`, `dynmic`, `kv2`) used to run the `kv` strategy
  silently and now fails at startup with an error naming it, before the cache or the
  vault is consulted.
- Fix: a 2xx Vault response whose body is not a JSON object or array (an HTML page from
  a proxy, a truncated body, a bare `"ok"`) now fails as a `RuntimeException` naming the
  path and status. It escaped as `DtoException` or `TypeError` before, past every
  `@throws RuntimeException` on `VaultService` and the resolver's fail-closed contract.
  The decode error is not chained, only its class is named: its `JsonError` holds the
  whole body, which a truncated KV response could make a secret. An empty body is still
  an empty response.

### Docs

- New: `docs/ci.md` — the CI pipeline doc (stages, jobs, the Kelpie include, and how
  host repos consume the shared `ci/ubixcore-pipeline.yml` template). Linked from
  `README.md`.

## 0.47.0 - 2026-10-17

### CI template

- New: `ci/ubixcore-pipeline.yml`, the shared GitLab CI pipeline for uBixCore apps (build,
  test, migrate, deploy, promote, notify, approval, maintenance), tuned with `UBIX_*`
  variables. Include it pinned to this tag. Design: `docs/design/ci-pipeline-template.md`.
- `ci/bin/`: the deploy, promote and notify scripts apps used to copy now ship with uBixCore,
  one version combining the copies' fixes: promote refuses when it cannot check the batch for
  destructive migrations, deploy also applies `-cronjob*.yaml` and waits for each rollout,
  `vault_kv` reads `secret/<prefix>/` (the skeleton's copy ignored the prefix). Also
  `ci/bin/vault-set-key.sh` (from kitg) for writing one secret key safely.
- The template runs those scripts by default, fetched at the uBixCore version in the app's
  `composer.lock`. Set `UBIX_NOTIFY_SCRIPT`, `UBIX_DEPLOY_SCRIPT` or `UBIX_PROMOTE_SCRIPT` to a
  path to use an app's own script instead.
- `UBIX_STAGING_VAULT` (`prod` default, or `dev`): which uBixVault the staging branch reads.
- uBixCore's own pipeline runs shellcheck, the script tests and yamllint (`ci-template`).

### Console

- Fix: `code:review` no longer crashes when PHPStan's result cache is missing or unreadable.

## 0.46.1 - 2026-10-13

### uBixOps

- Fix: a 👍 on a merge request is now recognised as a sign-off. GitLab 19.4.2 sends the
  emoji verb as top-level `event_type` (`award`/`revoke`), not `object_attributes.action`,
  so every emoji event was answered "not an approval event". `event_type` is read first,
  with `object_attributes.action` as the fallback.

## 0.46.0 - 2026-10-12

### uBixVault

- `VAULT_DB_STRATEGY=none` opts an app with no database out of the `MYSQL_*` credential
  read, so its app secrets (`VAULT_APP_KV_PATH(S)`) still hydrate. Unset, `kv` and
  `dynamic` behave exactly as before: a missing database secret still fails loudly.

### uBixOps

- A fallback token, `GITLAB_API_TOKEN` (chart value `apiToken`), is used for any project
  with no `GITLAB_PROJECT_TOKENS` entry, so a new repo needs only the webhook.
- A sign-off job that is `manual` and not yet run is played (`/jobs/:id/play`) instead of
  retried.
- An approval no longer retries a sign-off job that already passed; an un-approve still
  does, so the verdict can turn red.
- Emoji events: a `thumbsup` awarded to or revoked from a merge request re-runs the job.
- Chart `ubix-ops` 0.2.0.
