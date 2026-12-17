---
phase: "11"
title: "Account reconciliation"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 11 — Account reconciliation

## Objective and deliverable
Match records to statement balances. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P11-T01: Create reconciliation sessions with opening/closing statement dates and balances
- [ ] P11-T02: List eligible transactions with cleared status; manual matching and optional import adapter
- [ ] P11-T03: Calculate discrepancy in exact minor units and allow explicit adjustment via ledger
- [ ] P11-T04: Finalize immutable reconciliation record with actor and timestamp; reopen through audited workflow
- [ ] P11-T05: Build mobile reconciliation UI and historical summaries
- [ ] P11-T06: Test mismatch, duplicate clear, reversal of reconciled transaction and timezone boundaries

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P11-A01: Closing balance matches statement before finalization or approved explicit adjustment
- [ ] P11-A02: No silent balance overwrite; works with no CSV imports
- [ ] P11-A03: Changes to reconciled records flagged and require review
- [ ] P11-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P11-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
