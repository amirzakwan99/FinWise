# ADR 003 — Exact monetary representation
Status: baseline proposed for implementation
Date: 2026-12-14

## Decision
Integer minor units, decimal strings on API, fixed precision quantities and rates.

## Rationale
Avoid floating point errors.

## Consequences
Currency exponent and bounds required; use explicit rounding.

## Verification
Implement and verify in applicable phase; record actual evidence.

## Alternatives
Revisit only through documented decision and regression assessment.
