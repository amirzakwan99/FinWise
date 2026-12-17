---
phase: "13"
title: "Debt and loan management"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 13 — Debt and loan management

## Objective and deliverable
Track outstanding loans. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P13-T01: Create loan terms, principal liability mapping, interest method and repayment schedule
- [ ] P13-T02: Support manual balance opening and fixed-rate amortization with explicit rounding; distinguish estimate from actual lender statement
- [ ] P13-T03: Implement principal/interest/fee split posting, additional payment and reversal
- [ ] P13-T04: Build outstanding principal, due dates, payment history and projected payoff
- [ ] P13-T05: Provide manual schedule override and optional commitment adapter
- [ ] P13-T06: Test zero-interest, final installment rounding, partial/extra payments and reversals

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P13-A01: Principal reduces liability, interest/fees are expenses; no double-count with commitment
- [ ] P13-A02: Scheduled estimates never post automatically; outstanding derives from ledger
- [ ] P13-A03: Works without commitments or recurring transactions
- [ ] P13-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P13-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
