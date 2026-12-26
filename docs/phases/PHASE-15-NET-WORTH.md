---
phase: "15"
title: "Net worth tracking"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T06:31:08Z
completed_at: 2026-12-26T06:31:08Z
---
# Phase 15 — Net worth tracking

## Objective and deliverable
Assets minus liabilities over time. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P15-T01: Create manual non-ledger asset/liability valuations and dated snapshot records
- [x] P15-T02: Aggregate account assets and liabilities; add optional debt/investment adapters with explicit deduplication
- [x] P15-T03: Support reporting currency conversion using user-entered dated FX rates; expose missing rates and coverage
- [x] P15-T04: Build historical net worth chart, manual valuation forms and breakdown
- [x] P15-T05: Schedule snapshots with unique workspace/date key; define recompute/version policy
- [x] P15-T06: Test mixed currencies, duplicate linked assets, stale values and reversals

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P15-A01: Same investment or debt counted once; manual asset works without investment module
- [x] P15-A02: Missing FX produces partial labeled total, not fabricated value
- [x] P15-A03: Snapshots have as-of date, valuation source and deterministic calculation
- [x] P15-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P15 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 43 backend tests, 7 frontend, 30 browser [output](PHASE-15-results.txt) |

## Known issues / blockers
None outstanding for this phase.

## Implementation notes and decisions
Migration 000012 creates manual_values, worth_rates and worth_snapshots. Snapshots uses one SQL statement with dated ledger balances and signed manual values. It labels debt in place and substitutes market value once for a linked account. Convert each line half-even using currency exponents. Missing values or rates reduce coverage, dates over 30 days old flag stale. NetworthTest covers mixed currencies, duplicate name rejection, rates, stale data, reversal and scheduler replay. Browser coverage verifies both enabled adapters and partial states.

## Agent handover
NetworthController and networth.tsx support recomputing a chosen date. Each save replaces that date and increments its version. Hourly scheduler fills up to ten missing snapshots for today per run. Recompute after late corrections or enabling adapters. Manual names identify off-ledger items and cannot detect duplicates under aliases. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 16.

## Completion history
2026-12-26T06:24:55Z Started Phase 15 after verifying prerequisites.

2026-12-26T06:31:08Z Verified all acceptance criteria and completed Phase 15.
