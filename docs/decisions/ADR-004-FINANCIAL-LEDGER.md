# ADR 004 — Double entry
Status: implemented in Phase 04
Date: 2026-12-14

## Decision
Immutable posted journals, balanced lines per currency, reversal corrections.

## Rationale
Reliable balances and transfer semantics.

## Consequences
More upfront work; defer cross-currency posting until explicit design.

## Verification
See [Phase 04](../phases/PHASE-04-TRANSACTIONS.md), LedgerTest and the concurrent retry and deferred commit checks.

## Alternatives
Revisit only through documented decision and regression assessment.
