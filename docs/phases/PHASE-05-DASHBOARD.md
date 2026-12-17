---
phase: "05"
title: "Financial dashboard"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 05 — Financial dashboard

## Objective and deliverable
Daily usable MVP. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P05-T01: Create dashboard queries for account balances, income, expenses, cash flow and savings rate by local month
- [ ] P05-T02: Implement responsive cards, recent transactions, category and monthly charts with accessible table alternatives
- [ ] P05-T03: Add date range filter, account visibility controls and currency-separated totals
- [ ] P05-T04: Provide empty and zero-income states; hide optional widgets until capability is available
- [ ] P05-T05: Optimize queries with indexes and pagination; test against ledger fixtures
- [ ] P05-T06: Document metric formulas and manual production deploy checklist

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P05-A01: Dashboard totals match journal fixture and exclude transfers/opening equity
- [ ] P05-A02: Mixed currencies never summed without explicit conversion; savings rate undefined when income zero
- [ ] P05-A03: MVP works with all optional modules disabled; mobile quick add posts transaction
- [ ] P05-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P05-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
