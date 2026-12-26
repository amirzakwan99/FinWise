# Changelog

## Unreleased · 2026-12-26 · Phase 06

Added optional monthly category budgets, exact spending net of refunds, manual carry-forward snapshots and live local warnings. Budgets default to off and use an independent rate limit. Migration 000004 adds two tables and the budget_status view. No new dependencies. The isolated suite passed 6 budget tests, 22 core tests, 7 frontend tests and 12 browser tests, including security regressions. See [verification and handover](docs/phases/PHASE-06-BUDGETS.md).

## Unreleased · 2026-12-25 · Phase 05

Added the local-month dashboard with date filters, per-currency cash flow, half-even savings rates, accessible charts, paginated balances and recent activity. Reused ledger indexes and the postings view. No schema or dependency changes. Local checks passed with 22 backend (318 assertions), 5 frontend, 12 browser plus concurrency and commit tests.

## Unreleased · 2026-12-25 · Phase 04

Added the immutable single-currency ledger, opening equity, splits, transfers, refunds, reversals and linked replacements, private receipts and activity filters. Migration 000003 creates the postings view and maps existing zero accounts on first use without generating history. Local checks passed with 21 backend, 5 frontend, 12 browser plus concurrency and commit tests.

## Unreleased · 2026-12-25 · Phase 03

Added scoped accounts, category trees, tags, ordering, archived history and searchable mobile cards. Migration 000002 adds six currencies, audit subject IDs and category templates for existing and new workspaces. No ledger dependency. Local checks passed with 17 backend, 5 frontend, 12 browser.

## Unreleased · 2026-12-25 · Phase 02

Added responsive capability navigation, keyboard dialogs, persistent appearance, masking and bilingual exact money, date, form, table and feedback components. Schema and dependencies unchanged. Local checks passed with 16 backend, 5 frontend, 12 browser.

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
