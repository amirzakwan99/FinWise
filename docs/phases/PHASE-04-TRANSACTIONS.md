---
phase: "04"
title: "Financial ledger and transactions"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 04 — Financial ledger and transactions

## Objective and deliverable
Working expense tracker with accurate balances. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P04-T01: Create journal entries/lines and ledger accounts with balanced posting service, immutable posted entries and deferred database integrity checks
- [ ] P04-T02: Map accounts/categories to ledger accounts; post opening balances against opening equity; migrate existing zero-balance accounts safely
- [ ] P04-T03: Implement income, expenses, transfers, credit-card purchases/payments, refunds, reversals and replacement entries
- [ ] P04-T04: Implement single-currency posting and explicitly reject cross-currency transfers until tested FX capability; support separate currency accounts
- [ ] P04-T05: Implement idempotency, concurrent posting and account locks in deterministic order; use exact minor units and transaction boundaries
- [ ] P04-T06: Build transaction list, filters, splits, quick-add, detail, reversal UI and private attachments with validation
- [ ] P04-T07: Add balance queries and reporting read model; test double-entry examples and concurrent retries

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P04-A01: RM500 transfer changes neither income nor expense; credit card repayment is transfer
- [ ] P04-A02: Every posted journal balances per currency; direct unbalanced insert fails at commit
- [ ] P04-A03: Duplicate submission creates one entry; different payload with same key returns conflict
- [ ] P04-A04: Reversal restores balance, original immutable; opening balances excluded from income
- [ ] P04-A05: All money values are decimal strings on wire; no float arithmetic
- [ ] P04-A06: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 7 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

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
- Next action: verify prerequisites and start P04-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
