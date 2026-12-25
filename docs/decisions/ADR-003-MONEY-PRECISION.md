# ADR 003 — Exact monetary representation
Status: implemented in Phase 04
Date: 2026-12-14

## Decision
Integer minor units, decimal strings on API, fixed precision quantities and rates.

## Rationale
Avoid floating point errors.

## Consequences
Currency exponent and bounds required; use explicit rounding.

## Verification
See [Phase 04](../phases/PHASE-04-TRANSACTIONS.md), LedgerTest and the concurrent retry and deferred commit checks.

## Alternatives
Revisit only through documented decision and regression assessment.
