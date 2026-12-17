---
phase: "16"
title: "Financial calendar"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 16 — Financial calendar

## Objective and deliverable
Central schedule of financial events. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P16-T01: Create manual financial events with timezone and all-day dates
- [ ] P16-T02: Build month/agenda views with filters and mobile navigation
- [ ] P16-T03: Define optional read-only providers for commitments, debt and recurring schedules
- [ ] P16-T04: Deduplicate provider events using stable source IDs; avoid copying financial postings
- [ ] P16-T05: Support manual event editing and optional ICS export with privacy warning
- [ ] P16-T06: Test month boundaries, disabled providers and timezone changes

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P16-A01: Manual events work without any optional module
- [ ] P16-A02: Provider events disappear gracefully when module disabled
- [ ] P16-A03: Calendar never creates ledger entries
- [ ] P16-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P16-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
