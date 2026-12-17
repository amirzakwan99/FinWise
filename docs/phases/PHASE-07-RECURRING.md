---
phase: "07"
title: "Recurring transactions"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 07 — Recurring transactions

## Objective and deliverable
Scheduled income and expenses. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P07-T01: Create recurrence templates and occurrence records with unique schedule/date key
- [ ] P07-T02: Implement daily/weekly/monthly/yearly rules, month-end clamping and timezone semantics
- [ ] P07-T03: Build preview, pause/resume, edit future only and manual confirmation default; optional auto-post opt-in
- [ ] P07-T04: Schedule bounded catch-up jobs with overlap locks and transactional idempotency
- [ ] P07-T05: Expose occurrence failures and retry/manual skip; use core ledger posting service
- [ ] P07-T06: Test leap years, missed runs, retries, concurrent workers and changed schedules

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P07-A01: 31st monthly schedules clamp without drifting anchor day
- [ ] P07-A02: Same occurrence replay cannot post twice; pause prevents new posts
- [ ] P07-A03: Existing posted entries not edited by schedule changes; no external notifier required
- [ ] P07-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| — | — | — | Not run |

## Known issues / blockers
None recorded; implementation not started.

## Implementation notes and decisions
None recorded.

## Agent handover
- Last verified state: not started.
- Changed files: none.
- Next action: verify prerequisites and start P07-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
