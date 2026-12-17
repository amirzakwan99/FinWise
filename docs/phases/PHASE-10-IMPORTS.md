---
phase: "10"
title: "Bank statement CSV import"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 10 — Bank statement CSV import

## Objective and deliverable
Preview and safely import statements. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P10-T01: Create import batches, staged rows and reusable column-mapping templates
- [ ] P10-T02: Stream CSV with encoding/BOM/delimiter detection, size and row limits; validate dates, signs and currency explicitly
- [ ] P10-T03: Provide preview, editable mapping, account selection and row errors; generic CSV plus fixture-based bank templates only
- [ ] P10-T04: Use source identifiers and normalized fingerprints as duplicate candidates; never silently discard identical legitimate transactions
- [ ] P10-T05: Commit confirmed rows through ledger service with per-row idempotency and bounded queued chunks
- [ ] P10-T06: Provide import status, retry, failure details and safe undo via reversals; delete raw files per retention policy

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P10-A01: Preview posts nothing; repeated commit does not duplicate rows
- [ ] P10-A02: Ambiguous dates and duplicates require explicit review; legitimate equal transactions supported
- [ ] P10-A03: Large fixture processes within memory budget; malformed input isolated
- [ ] P10-A04: No real bank credentials or statements in repository
- [ ] P10-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P10-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
