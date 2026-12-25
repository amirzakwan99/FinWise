---
phase: "04"
title: "Financial ledger and transactions"
status: COMPLETED
dependencies: ["00", "01", "02", "03"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-25T15:56:57Z
completed_at: 2026-12-25T15:56:57Z
---
# Phase 04 — Financial ledger and transactions

## Objective and deliverable
Working expense tracker with accurate balances. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P04-T01: Create journal entries/lines and ledger accounts with balanced posting service, immutable posted entries and deferred database integrity checks
- [x] P04-T02: Map accounts/categories to ledger accounts; post opening balances against opening equity; migrate existing zero-balance accounts safely
- [x] P04-T03: Implement income, expenses, transfers, credit-card purchases/payments, refunds, reversals and replacement entries
- [x] P04-T04: Implement single-currency posting and explicitly reject cross-currency transfers until tested FX capability; support separate currency accounts
- [x] P04-T05: Implement idempotency, concurrent posting and account locks in deterministic order; use exact minor units and transaction boundaries
- [x] P04-T06: Build transaction list, filters, splits, quick-add, detail, reversal UI and private attachments with validation
- [x] P04-T07: Add balance queries and reporting read model; test double-entry examples and concurrent retries

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P04-A01: RM500 transfer changes neither income nor expense; credit card repayment is transfer
- [x] P04-A02: Every posted journal balances per currency; direct unbalanced insert fails at commit
- [x] P04-A03: Duplicate submission creates one entry; different payload with same key returns conflict
- [x] P04-A04: Reversal restores balance, original immutable; opening balances excluded from income
- [x] P04-A05: All money values are decimal strings on wire; no float arithmetic
- [x] P04-A06: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 7 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-25 | All P04 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 21 backend, 5 frontend, 12 browser plus concurrency and commit tests [output](PHASE-04-results.txt) |

## Known issues / blockers
Gitleaks initially flagged a synthetic UUID literal. Switched to a runtime fixture ID and reran all checks with no exclusions.

## Implementation notes and decisions
Added the immutable single-currency ledger, opening equity, splits, transfers, refunds, reversals and linked replacements, private receipts and activity filters. Migration 000003 creates the postings view and maps existing zero accounts on first use without generating history.

## Agent handover
See Domain/Ledger, JournalController, PostRequest, journal.tsx, LedgerTest and tests/concurrent.php. Workspace locks serialize writes with account locks in ID order. Amounts use up to 18 minor digits. Reversals use the original date. Attachments are private database records. Preserve PostgreSQL backups. Rebuild from source using README steps and retain existing keys and volumes. Only synthetic local data tested. Next eligible phase is 05.

## Completion history
2026-12-25T15:48:44Z Started Phase 04 after reviewing prerequisites.

2026-12-25T15:56:57Z Verified and completed Phase 04.
