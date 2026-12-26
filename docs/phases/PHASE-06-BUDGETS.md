---
phase: "06"
title: "Monthly budgets"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T04:16:09Z
completed_at: 2026-12-26T04:16:09Z
---
# Phase 06 — Monthly budgets

## Objective and deliverable
Category limits and spending tracking. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P06-T01: Create budget periods and category limits scoped by currency/workspace; unique active limit per category/period
- [x] P06-T02: Implement actual spending net of refunds using ledger categories; define uncategorized and split handling
- [x] P06-T03: Implement optional carry-forward with explicit snapshot and recomputation rules
- [x] P06-T04: Build budget overview, editing, progress and overspend indicators
- [x] P06-T05: Provide local warning records; optional notification adapter only when available
- [x] P06-T06: Test month boundaries, refund effects, rollover and category archive

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P06-A01: RM100 budget with RM120 expense and RM30 refund shows RM90 used
- [x] P06-A02: No notification module required; overspend visible in budget UI
- [x] P06-A03: No double-count of parent/child categories; explicit non-overlapping limits
- [x] P06-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P06-T01–03, T05–06, A01 and A03 · php artisan test tests/Budgets | Isolated PostgreSQL 18 and Redis, budgets enabled | 6 passed, 134 assertions. RM120 less RM30 used RM90 of RM100. Covered split attribution, archived categories, rollover, tenant isolation and rate limits. |
| 2026-12-26 | P06-T04, A02 · npm test and npm run e2e | Vitest, Chromium and WebKit | 7 unit and 12 browser tests passed. Included mobile creation, overspend, editing, masking and width checks at 320, 390, 768 and 1440 px. No notification service installed. |
| 2026-12-26 | P06-A04 · bash docker/check.sh | Docker Desktop, clean checkout with local changes | Exit 0. Fresh, rollback and incremental migration from Phase 05 passed. Routes absent before migration and with flag off. Core suite passed three times with 22 tests and 328 assertions per run. Production builds, audits, static analysis, concurrency, outages, persistence and scans passed. [Results](PHASE-06-results.txt) |

## Known issues / blockers
The first clean run stopped on Pint argument spacing. The next run exposed a test helper named status that collided with a final PHPUnit method. Renamed it budgetStatus, formatted the test and reran in isolation. The initial four focused tests passed 108 assertions before adding the year-boundary case.

The third run passed five budget tests but timed out at password change in both browsers. A targeted regression test against the previous image reproduced HTTP 429 for session revocation after repeated budget writes. A dedicated budgets throttle prefix isolated these requests without raising the security limits. The same test now receives HTTP 204.

## Implementation notes and decisions
Migration 000004 adds budgets and budget_categories with composite workspace keys. A period is the first local calendar day and is unique per workspace and currency. Each category has a single editable limit per period. Writes use ResolveWorkspace and WorkspacePolicy, the shared workspace lock, revision checks and an audit subject ID. A duplicate or stale revision returns 409.

The budget_status view groups posted expense lines by exact category for the half-open month. Each split contributes once. Refunds and reversals retain their signed effect. Parent limits exclude child spending. The ledger requires expense categories. Any uncategorized or unbudgeted activity is excluded. Archived limits remain readable. Live local warning records use reached at exact equality and over above the allocation. They clear on the next read after a correction. There is no notification dependency.

Snapshot refresh copies the prior month's remaining amount clamped between zero and its full allocation including any earlier snapshot. Missing or overspent sources contribute zero. An excess refund cannot generate extra funds. Carry is bounded to 18 minor digits and stored with a timestamp. Keep leaves the snapshot frozen, refresh recalculates one month and off clears it. Recompute affected months in chronological order. No budget operation posts money.

## Agent handover
- Backend files include config/features.php, app/Support/Capabilities, the budget migration, Domain/Budgets/Limits, BudgetRequest, BudgetController, web routes and shared Inertia props.
- Frontend files include pages/budgets.tsx, the app resolver, layout, dictionary and app.css. Tests live in tests/Budgets, FoundationTest, budgets.test.ts and e2e/identity.spec.ts. docker/check.sh exercises both feature states.
- Rebuild and migrate with the flag off. Follow [local activation instructions](../../README.md) to enable More → Budgets. Disable by recreating services with the flag off. Keep stored data and avoid rolling back populated tables.
- Last verified state is the local Phase 06 implementation. Phase 07 is eligible and unstarted. No open Phase 06 blockers.
- No new dependencies, background jobs, notifications or production changes. Use synthetic data pending the project security and restore gates.

## Completion history
2026-12-26T04:02:52Z Started monthly budgets after verifying prerequisites at 8a18f81.

2026-12-26T04:16:09Z Completed Phase 06 after the clean suite exited 0.
