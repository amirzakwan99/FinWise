# ADR 002 — Dedicated PostgreSQL
Status: baseline proposed for implementation
Date: 2026-12-14

## Decision
PostgreSQL 18 dedicated container, Redis for queues/cache.

## Rationale
Isolation from Immich, relational constraints, learning value.

## Consequences
Extra RAM; monitor and back up separately.

## Verification
Implement and verify in applicable phase; record actual evidence.

## Alternatives
Revisit only through documented decision and regression assessment.
