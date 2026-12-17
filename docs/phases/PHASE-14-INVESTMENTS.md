---
phase: "14"
title: "Investment tracking"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 14 — Investment tracking

## Objective and deliverable
Manual portfolio and valuations. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P14-T01: Create instruments, holdings, quantity precision and dated valuations; support EPF, ASNB, Tabung Haji, gold and shares
- [ ] P14-T02: Record contributions, buys, sells, dividends and fees through documented ledger mappings
- [ ] P14-T03: Use decimal quantity and price, explicit cost basis method (weighted average initially), rounding and realized gain rules
- [ ] P14-T04: Build holdings, valuation history and return display with stale/missing price states
- [ ] P14-T05: Allow manual valuations without external price APIs; distinguish market valuation from posted cash balance
- [ ] P14-T06: Test partial sale, fees, dividends, quantity precision and valuation dates

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P14-A01: Investment purchase is asset transfer, not expense except explicit fees
- [ ] P14-A02: Missing market price never treated as zero; valuation separate from cost basis
- [ ] P14-A03: No live trading or brokerage credentials; standalone without net worth module
- [ ] P14-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P14-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
