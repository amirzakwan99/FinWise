---
phase: "09"
title: "Savings goals"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 09 — Savings goals

## Objective and deliverable
Track target and allocated savings. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P09-T01: Create goal target, deadline, currency and contribution allocations
- [ ] P09-T02: Support manual allocation of existing cash and optional transfer-linked contributions
- [ ] P09-T03: Prevent allocation beyond available designated balance or show explicit shortfall; define withdrawal handling
- [ ] P09-T04: Build goal cards, progress, contribution history and projected required monthly contribution
- [ ] P09-T05: Provide optional dashboard widget; archive completed goals without deleting history
- [ ] P09-T06: Test contribution/reversal, currency mismatch, zero deadline and duplicate links

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P09-A01: Allocations are not expenses or new assets; linked transfers are not counted twice
- [ ] P09-A02: Goal progress and remaining target match allocation history
- [ ] P09-A03: Works without budgets or commitments
- [ ] P09-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P09-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
