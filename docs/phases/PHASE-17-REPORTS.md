---
phase: "17"
title: "Reports and data export"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 17 — Reports and data export

## Objective and deliverable
Portable financial records. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P17-T01: Create export jobs with owner, filters, format, status and expiry
- [ ] P17-T02: Implement streamed CSV and XLSX using compatible libraries; prevent spreadsheet formula injection
- [ ] P17-T03: Generate bounded PDF financial summaries with accessible tables and explicit currency
- [ ] P17-T04: Queue large exports, private authenticated download and retention cleanup
- [ ] P17-T05: Provide core transaction/account reports; optional module providers registered only when available
- [ ] P17-T06: Test export totals, injection, cross-workspace file access and retry

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P17-A01: Exports match filtered ledger results; CSV/XLSX preserve exact amounts
- [ ] P17-A02: Unauthorized download denied; expired files removed
- [ ] P17-A03: No dependency on analytics or net worth; no unbounded memory loading
- [ ] P17-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P17-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
