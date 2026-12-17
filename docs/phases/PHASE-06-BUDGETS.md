---
phase: "06"
title: "Monthly budgets"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 06 — Monthly budgets

## Objective and deliverable
Category limits and spending tracking. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P06-T01: Create budget periods and category limits scoped by currency/workspace; unique active limit per category/period
- [ ] P06-T02: Implement actual spending net of refunds using ledger categories; define uncategorized and split handling
- [ ] P06-T03: Implement optional carry-forward with explicit snapshot and recomputation rules
- [ ] P06-T04: Build budget overview, editing, progress and overspend indicators
- [ ] P06-T05: Provide local warning records; optional notification adapter only when available
- [ ] P06-T06: Test month boundaries, refund effects, rollover and category archive

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P06-A01: RM100 budget with RM120 expense and RM30 refund shows RM90 used
- [ ] P06-A02: No notification module required; overspend visible in budget UI
- [ ] P06-A03: No double-count of parent/child categories; explicit non-overlapping limits
- [ ] P06-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P06-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
