---
phase: "13"
title: "Debt and loan management"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T06:18:39Z
completed_at: 2026-12-26T06:18:39Z
---
# Phase 13 — Debt and loan management

## Objective and deliverable
Track outstanding loans. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P13-T01: Create loan terms, principal liability mapping, interest method and repayment schedule
- [x] P13-T02: Support manual balance opening and fixed-rate amortization with explicit rounding; distinguish estimate from actual lender statement
- [x] P13-T03: Implement principal/interest/fee split posting, additional payment and reversal
- [x] P13-T04: Build outstanding principal, due dates, payment history and projected payoff
- [x] P13-T05: Provide manual schedule override and optional commitment adapter
- [x] P13-T06: Test zero-interest, final installment rounding, partial/extra payments and reversals

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P13-A01: Principal reduces liability, interest/fees are expenses; no double-count with commitment
- [x] P13-A02: Scheduled estimates never post automatically; outstanding derives from ledger
- [x] P13-A03: Works without commitments or recurring transactions
- [x] P13-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P13 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 41 backend tests, 7 frontend, 26 browser [output](PHASE-13-results.txt) |

## Known issues / blockers
Fixed a static type error and reused in-memory browser sessions after hitting login throttling. All checks passed on rerun.

## Implementation notes and decisions
Migration 000010 adds loans, installments and payment links. DebtsTest covers half-even monthly interest (annual basis points divided by 120000), month-end anchoring, zero rate and final residual, overrides without posting, partial and extra payments, overpayment rejection, reversal and isolation without optional providers. Equal payments use the smallest whole minor unit that amortizes the opening over the term. The final date reflects the original plan with manual edits, independent of actual payments. One journal debits principal to the liability and charges to expenses, with one matching asset credit. An enabled commitment receives a link to this same journal.

## Agent handover
Review DebtsController, Amortization, Post and debts.tsx. Use a fresh liability, reverse through transaction history and compare estimates to lender statements. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 14.

## Completion history
2026-12-26T06:05:20Z Started Phase 13 after verifying prerequisites.

2026-12-26T06:18:39Z Verified all acceptance criteria and completed Phase 13.
