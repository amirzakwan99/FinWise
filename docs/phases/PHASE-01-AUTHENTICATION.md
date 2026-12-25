---
phase: "01"
title: "Authentication and workspaces"
status: COMPLETED
dependencies: ["00"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-25T15:20:05Z
completed_at: 2026-12-25T15:20:05Z
---
# Phase 01 — Authentication and workspaces

## Objective and deliverable
Secure private workspace. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P01-T01: Configure Fortify session login, registration policy, password reset, email verification and TOTP/recovery codes
- [x] P01-T02: Create workspaces, memberships and preferences; automatically provision personal workspace in transaction
- [x] P01-T03: Implement workspace context middleware and authorization policies; never trust client workspace IDs
- [x] P01-T04: Provide profile, locale, timezone, session revocation and password change screens
- [x] P01-T05: Implement invitation-free initial owner bootstrap and registration disabled by default in production; document recovery
- [x] P01-T06: Test cross-workspace access, CSRF, throttling, session rotation and reset token expiry

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P01-A01: Two users cannot read or modify each other’s records even with guessed UUIDs
- [x] P01-A02: Login rotates session; logout revokes session; recovery codes single-use
- [x] P01-A03: Personal workspace works without household phase; unavailable mail has documented admin recovery
- [x] P01-A04: No banking credentials collected
- [x] P01-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence

2026-12-25 UTC. Ran [docker/check.sh](../../docker/check.sh) from a clean temporary Git index checkout of the Phase 01 changes on top of `dde2203`. Docker Desktop 29.10.1, WSL2 Linux containers, PHP 8.5.14, PostgreSQL 18 and Redis. Port 18081 and generated test volumes isolated this run from the existing Phase 00 project on 8080. [Selected command output and image IDs](PHASE-01-results.txt).

| Coverage | Check | Result |
|---|---|---|
| T01, T06, A02 | [PHPUnit identity tests](../../tests/Feature/IdentityTest.php) via php artisan test | Login rotates the session and logout removes it. Invalid credentials trigger throttling. TOTP requires confirmation. Replay of the same authenticator code and recovery code failed. Changing the password invalidated a pending challenge. Tampered and expired verification links and expired or used reset tokens failed. |
| T02, T03, A01 | PostgreSQL transactions, scoped policy and HTTP tests | Forced provisioning failure rolled back. Another owner's UUID returned 404 on read and update, forged ownership fields failed validation and lost owner membership returned 403. Session deletion was scoped to the acting user. |
| T04, T05, A03 | Preferences, owner command and mail tests | Name, locale, timezone, email reverification and password validation passed. Initial owner creation succeeded once. Offline recovery cleared MFA. An unavailable SMTP transport produced a generic response and a redacted log. Production route inspection with the registration flag unset found no registration, passkey or development routes. |
| A04 | [Vitest](../../resources/js/pages/identity.test.tsx) and form review | Only a FinWise email and password on the login form. Authenticator and recovery inputs are separate. No bank access fields or integrations. |
| T04, T06, A05 | [Playwright](../../e2e/identity.spec.ts), [foundation regression](../../e2e/preview.spec.ts) | 12 passes in Chromium and WebKit. Cross-site login without CSRF returned 419. Separate browsers exercised sign-in, settings, revocation, password change and logout. Registration required verification. Checked overflow at 320, 390, 768 and 1440 px in light and dark modes. |
| A05 | Compose build, migration, rollback, upgrade and restart | Fresh migration passed. Rollback in the empty disposable DB left the Phase 00 migrations table. Reapplying the migration, recreating services and repeating migrate passed. Both probes returned 503 during PostgreSQL and Redis outages and recovered. Named-volume checks passed. No future tables or module routes. |
| A05 | Local CI, exit 0 | Three runs of 16 backend tests with 157 assertions each. Four Vitest tests. Composer validate/audit, Pint, PHPStan level 7, npm ci/audit, ESLint, Prettier, TypeScript and Vite passed. Gitleaks found no checkout leaks. Trivy found no high or critical findings in either runtime image. |

## Known issues / blockers

No Phase 01 blockers. Trivy reported that Alpine 3.25 was missing from its EOL list and still scanned the packages. Initial failures included rate-limit state shared across tests, a test client omitting session cookies, a database mock intercepting session initialization, and a browser assertion racing logout navigation. The suite now isolates cache counters, carries cookies across session requests, isolates the mocked probe and waits for navigation. Production still uses Redis counters and encrypted database sessions. The mail tests use synthetic notifications and an unavailable local transport. No external mail delivery, hosted CI, real data or production deployment was attempted.

## Implementation notes and decisions

- Verified [Fortify 1.45.0](https://packagist.org/packages/laravel/fortify#v1.45.0) from stable Packagist metadata (MIT, PHP ^8.2, Illuminate 12/13) against the existing Laravel 13.49 lock. Composer added 22 packages without updating existing versions. Fortify requires the passkeys library transitively. Its routes, migrations and features remain disabled. No new frontend package.
- [Identity migration](../../database/migrations/2026_12_25_000001_create_identity_tables.php) adds users, workspaces, workspace_members, user_settings, sessions, password_reset_tokens and security_events. User and workspace IDs are UUIDs. The server derives one personal workspace from the authenticated owner, checks owner membership and rejects mismatched route IDs. The audit table uses a composite membership reference and stores actor type, IDs, action and UTC timestamp.
- Fortify supplies session authentication, registration, verification, reset handling and TOTP actions. Only selected routes are exposed. Argon2id hashes passwords. Pending challenges last five minutes and bind to the password hash. A PostgreSQL row lock serializes recovery attempts. Recovery codes and setup keys are presented only during setup or replacement and never shared through general page props.
- Session data is encrypted in PostgreSQL to support user-scoped revocation. The old SESSION_DRIVER value is ignored. Redis remains required for rate limits, cache and queue. Registration defaults off. Mail defaults to the non-delivering array transport. Verification and reset links use APP_URL. Verification signatures cover path and query so TLS termination does not change the signed data.
- The original resource limits remain in force. No new long-running services. No household, invitations, financial records, dashboard, design-system work or API.

## Agent handover

- Changed authentication configuration, providers and routes, identity services and models, migration, policies and middleware, operator CLI, React forms, tests, Compose verification and [setup and recovery instructions](../../README.md).
- Existing installations retain .env, APP_KEY and volumes. Rebuild both images, run `docker compose run --rm --no-deps app php artisan migrate --force` with the DB and Redis healthy, then `docker compose up -d --wait`. Create the first verified owner interactively using `docker compose exec app php artisan finwise:owner`. The migration rollback drops identity data and is suitable only for empty test fixtures.
- The existing local stack and credentials were left unchanged. Configure mail before enabling registration or changing email. Keep real data out until the separate security and restore gates pass. Stop here. Phase 02 is eligible on a separate request.

## Completion history

- 2026-12-25T15:01:20Z — Verified Phase 00 source, recorded tests and running services. Started Phase 01.
- 2026-12-25T15:20:05Z — All six tasks and five acceptance checks verified locally.
