---
phase: "08"
title: "Financial commitments"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 08 — Financial commitments

## Objective and deliverable
Bills and obligations tracker. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P08-T01: Create commitments and dated payment obligations with status and currency
- [ ] P08-T02: Support rent, utilities, subscriptions, insurance and installments with manual payment entry
- [ ] P08-T03: Link or create existing ledger transaction atomically; support partial payments and explicit allocation
- [ ] P08-T04: Build upcoming/overdue list, calendar-like due dates and cost summaries
- [ ] P08-T05: Provide optional recurrence and notification adapters without mandatory dependency
- [ ] P08-T06: Test due dates, partial payments, reversals and canceled commitments

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P08-A01: Planned obligation never reduces account balance before posting
- [ ] P08-A02: Payment linkage cannot double count expense; reversal updates paid status
- [ ] P08-A03: Standalone commitments work with recurring module disabled
- [ ] P08-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P08-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
