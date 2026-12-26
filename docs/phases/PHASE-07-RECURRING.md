---
phase: "07"
title: "Recurring transactions"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T05:32:12Z
completed_at: 2026-12-26T05:32:12Z
---
# Phase 07 — Recurring transactions

## Objective and deliverable
Scheduled income and expenses. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P07-T01: Create recurrence templates and occurrence records with unique schedule/date key
- [x] P07-T02: Implement daily/weekly/monthly/yearly rules, month-end clamping and timezone semantics
- [x] P07-T03: Build preview, pause/resume, edit future only and manual confirmation default; optional auto-post opt-in
- [x] P07-T04: Schedule bounded catch-up jobs with overlap locks and transactional idempotency
- [x] P07-T05: Expose occurrence failures and retry/manual skip; use core ledger posting service
- [x] P07-T06: Test leap years, missed runs, retries, concurrent workers and changed schedules

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P07-A01: 31st monthly schedules clamp without drifting anchor day
- [x] P07-A02: Same occurrence replay cannot post twice; pause prevents new posts
- [x] P07-A03: Existing posted entries not edited by schedule changes; no external notifier required
- [x] P07-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P07 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 3 + 6 + 22 backend suites, 7 frontend, 14 browser [output](PHASE-07-results.txt) |

## Known issues / blockers
Initial PHPStan errors around owner lookup, frequency handling and route keys were fixed before the successful rerun.

## Implementation notes and decisions
Migration 000005 preserves immutable occurrence payloads keyed by schedule and date. The minute task takes an overlap lock, authorizes the owner and locks the workspace before reading each schedule. Up to 20 templates and five dates each per run. Local dates clamp to the anchor. Resume includes missed dates. Existing occurrences retain original values. Post uses the occurrence UUID. Two concurrent processes verified one posting.

## Agent handover
See Domain/Recurring/Schedules, RecurringController, bootstrap/app.php, config/modules.php, recurring.tsx, tests/Modules/RecurringTest and tests/recurring-workers.php. Enable FEATURE_RECURRING_ENABLED and restart the scheduler. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 08.

## Completion history
2026-12-26T05:24:36Z Started Phase 07 after verifying prerequisites.

2026-12-26T05:32:12Z Verified all acceptance criteria and completed Phase 07.
