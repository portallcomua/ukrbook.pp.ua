# UKRBook UAPM HumHub Agent Bridge — implementation plan

Target: HumHub 1.19.6 at https://ukrbook.pp.ua/
Repository: portallcomua/ukrbook.pp.ua
Implementation branch: feature/uapm-humhub-agent-bridge

## Goal
Provide UA Project Manager / UA Cloud Agent with a narrowly scoped, auditable HTTPS interface to this HumHub installation. Do not expose arbitrary SSH, shell, PHP eval, unrestricted filesystem access, database queries, user passwords, OAuth secrets, or the whole hosting account.

## Deployment model
Install this as a dedicated HumHub module (suggested module ID: uapmbridge). It registers authenticated REST endpoints under /api/v1/uapm-bridge. UAPM stores a dedicated random bridge token encrypted at rest and sends it as a Bearer token over HTTPS. Token is generated in the HumHub admin UI and can be rotated/revoked there. Use constant-time token comparison, hashed token storage, rate limiting, CSRF-safe REST auth, and audit records.

## Capabilities
### Read-only (automatic)
- health/version/module inventory and configured locale list;
- read files only from explicit allowlisted roots: custom modules, themes, application language packs, and the dedicated module's own config metadata;
- list/read recent HumHub application and PHP error logs with strict size/line caps and secret redaction;
- inspect Google auth provider registration and non-secret OAuth configuration status (enabled, client ID present, secret present boolean, redirect URI); never return client secret;
- inspect UABonus module status, migrations/schema version, settings with secret fields redacted, reward catalog, transaction totals and recent errors;
- localization coverage report for Ukrainian and English based on translation files and missing message keys.

### Approval-gated writes
- write/create files only inside the allowlisted custom module/theme/language roots; deny traversal, symlinks, core/vendor/runtime config and .env files;
- each write requires expected SHA-256 of current file, creates a private backup outside web root, runs PHP syntax check when applicable, and returns backup ID + resulting hash;
- rollback only by backup ID tied to original path;
- update allowlisted module settings through explicit typed operations, not arbitrary DB writes;
- enable/configure language switcher and Ukrainian default only after a preview and approval;
- Google OAuth changes may only enable/disable provider and set public client ID/redirect metadata; secret is entered directly by administrator in HumHub UI and never transmitted to UAPM;
- UABonus settings/reward CRUD only through module service methods, preserving transaction and idempotency rules.

## Security boundaries
- HTTPS only; exact registered target URL; one target token per site.
- Scopes: humhub:read and humhub:write. Read and write separately revocable.
- All write operations are queued in UAPM for administrator approval; destructive actions require a second explicit confirmation.
- Strict per-operation allowlist; no arbitrary command execution, no SSH proxy, no arbitrary URL fetch, no database console.
- Audit every request: actor, operation, path/resource, before/after hashes, backup ID, result, timestamp. Never log tokens or secrets.
- Rate/size/time limits; redact cookies, authorization headers, passwords, OAuth client secrets, email tokens and session data.
- Automatic rollback if PHP syntax validation fails or configured health check returns HTTP 5xx.

## Workstreams after bridge validation
1. Google OAuth: inspect live error logs, fix duplicate providers and callback failure based on exact exception; preserve local username/password login; test new and existing account flows.
2. Ukrainian localization: make Ukrainian the default, install/complete official HumHub Ukrainian message catalogue, cover custom modules (UABonus, Google login, bridge), add visible UA/EN switcher, verify guest/login/admin/member views and email notifications. Do not overwrite vendor/core files.
3. UABonus: inspect currently deployed module against repo package; validate migrations, transaction locking/idempotency, earning rules, caps, reward redemption, partner/reward admin UI, user wallet/history, duplicate-event protection, and localized strings. Run tests and a staged smoke test before enabling earning rules.
4. Acceptance: backup/rollback test, PHP syntax test, auth smoke tests, locale coverage report, bonus transaction tests, audit log verification.

## Current known state
- HumHub 1.19.6 and Updater 2.5.0 were reported installed.
- Google login duplicate-provider fix is separately in draft PR #3; it only addresses duplicate external provider buttons and does NOT yet prove the HTTP 500 callback is fixed.
- UABonus package exists in this repository under incoming-modules/unpacked/humhub-module-uabonus; inspect this source before modifying it.
- Do not deploy or change live settings automatically from this branch.
