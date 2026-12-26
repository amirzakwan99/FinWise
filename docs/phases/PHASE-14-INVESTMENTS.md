---
phase: "14"
title: "Investment tracking"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T06:24:54Z
completed_at: 2026-12-26T06:24:54Z
---
# Phase 14 — Investment tracking

## Objective and deliverable
Manual portfolio and valuations. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P14-T01: Create instruments, holdings, quantity precision and dated valuations; support EPF, ASNB, Tabung Haji, gold and shares
- [x] P14-T02: Record contributions, buys, sells, dividends and fees through documented ledger mappings
- [x] P14-T03: Use decimal quantity and price, explicit cost basis method (weighted average initially), rounding and realized gain rules
- [x] P14-T04: Build holdings, valuation history and return display with stale/missing price states
- [x] P14-T05: Allow manual valuations without external price APIs; distinguish market valuation from posted cash balance
- [x] P14-T06: Test partial sale, fees, dividends, quantity precision and valuation dates

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P14-A01: Investment purchase is asset transfer, not expense except explicit fees
- [x] P14-A02: Missing market price never treated as zero; valuation separate from cost basis
- [x] P14-A03: No live trading or brokerage credentials; standalone without net worth module
- [x] P14-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P14 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 42 backend tests, 7 frontend, 28 browser [output](PHASE-14-results.txt) |

## Known issues / blockers
None outstanding for this phase.

## Implementation notes and decisions
Migration 000011 adds instruments, prices and trades. PostgreSQL holding replays unreversed trades by effective date and sequence. Positive prices and units have eight decimals. Trade totals, proportional basis released and market values round half-even to minor units. Buys and contributions transfer cash to the dedicated asset, sales return proceeds and calculate realized gain separately. Fees and dividends post independently as expense and income. Missing prices stay unknown for open positions, prices older than 30 days are stale. InvestmentsTest covers precision, mixed buys, partial sale and oversale rollback, missing and dated prices, income, fees, reversal and isolation. Both browsers tested manual purchases without live services.

## Agent handover
Review InvestmentsController, SQL holding function and investments.tsx. Reserve each asset account for a single instrument. If reversal removes units needed by a sale, the position flags review until the dependent sale is reversed. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 15.

## Completion history
2026-12-26T06:18:41Z Started Phase 14 after verifying prerequisites.

2026-12-26T06:24:54Z Verified all acceptance criteria and completed Phase 14.
