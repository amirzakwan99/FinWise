---
phase: "15"
title: "Net worth tracking"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 15 — Net worth tracking

## Objective and deliverable
Assets minus liabilities over time. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P15-T01: Create manual non-ledger asset/liability valuations and dated snapshot records
- [ ] P15-T02: Aggregate account assets and liabilities; add optional debt/investment adapters with explicit deduplication
- [ ] P15-T03: Support reporting currency conversion using user-entered dated FX rates; expose missing rates and coverage
- [ ] P15-T04: Build historical net worth chart, manual valuation forms and breakdown
- [ ] P15-T05: Schedule snapshots with unique workspace/date key; define recompute/version policy
- [ ] P15-T06: Test mixed currencies, duplicate linked assets, stale values and reversals

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P15-A01: Same investment or debt counted once; manual asset works without investment module
- [ ] P15-A02: Missing FX produces partial labeled total, not fabricated value
- [ ] P15-A03: Snapshots have as-of date, valuation source and deterministic calculation
- [ ] P15-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P15-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
