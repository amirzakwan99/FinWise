# Changelog

## Unreleased — 2026-12-25 · Roadmap

- Removed Phase 22 (AI assistant and receipt OCR) from the implementation plan. The remaining 24 phases retain their original IDs. No runtime changes were needed.

## Unreleased — 2026-12-25 · Phase 01

- P01-T01–T03 introduced Fortify 1.45.0, Argon2id, signed email verification, password reset, TOTP, single-use recovery codes and owner-scoped personal workspaces. The additive PostgreSQL migration creates users, workspaces, memberships, preferences, encrypted sessions, reset tokens and security events. No household or financial tables.
- P01-T04–T05 added English and Malay profile and security forms, session revocation and interactive owner setup and recovery. Registration defaults off. Rebuild and migrate before [first sign-in](README.md#first-owner-and-upgrades).
- P01-T06 passed 16 backend tests (157 assertions per run), four frontend tests and 12 browser cases. Fresh installation, upgrade, rollback, restart, outage probes, production route policy, audits, image and secret scans, formatting, typing, static analysis and production build passed locally. [Test record](docs/phases/PHASE-01-results.txt). No deployment.

## Unreleased — 2026-12-25

- P00-T01–T03 added the locked Laravel 13 and React 19 foundation, PostgreSQL 18, Redis, bounded PHP-FPM, worker, scheduler, Nginx, optional Mailpit and dependency-aware probes. Only the framework migration repository is created. No business migrations or authentication routes.
- P00-T04–T05 added CI, the English/Malay welcome page, supplied logo and unmounted empty starter layout. Four backend tests with 29 assertions, two component tests and eight Playwright cases passed.
- P00-T06 verified clean installation, persisted state after recreation, repeated migration, dependency failures and recovery. Both runtime images passed high/critical scans after base-image fixes. Formatting, static checks, audits and clean-checkout Gitleaks passed. See [Phase 00 evidence](docs/phases/PHASE-00-FOUNDATION.md) and [local resource measurements](docs/15-RESOURCE-MANAGEMENT.md). No deployment.

## Unreleased — 2026-12-14
- Initial specification and progress tracking package.
- All implementation phases NOT_STARTED; no application tests run.
- Baseline PHP 8.5, Laravel 13, React 19 and PostgreSQL 18.

Append actual changes with phase/task IDs, date, migration impact and verification evidence. Do not fabricate releases.
