---
phase: "09"
title: "Savings goals"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T05:45:14Z
completed_at: 2026-12-26T05:45:14Z
---
# Phase 09 — Savings goals

## Objective and deliverable
Track target and allocated savings. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P09-T01: Create goal target, deadline, currency and contribution allocations
- [x] P09-T02: Support manual allocation of existing cash and optional transfer-linked contributions
- [x] P09-T03: Prevent allocation beyond available designated balance or show explicit shortfall; define withdrawal handling
- [x] P09-T04: Build goal cards, progress, contribution history and projected required monthly contribution
- [x] P09-T05: Provide optional dashboard widget; archive completed goals without deleting history
- [x] P09-T06: Test contribution/reversal, currency mismatch, zero deadline and duplicate links

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P09-A01: Allocations are not expenses or new assets; linked transfers are not counted twice
- [x] P09-A02: Goal progress and remaining target match allocation history
- [x] P09-A03: Works without budgets or commitments
- [x] P09-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P09 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 34 backend tests, 7 frontend, 18 browser [output](PHASE-09-results.txt) |

## Known issues / blockers
None outstanding for this phase.

## Implementation notes and decisions
Migration 000007 creates savings goals, signed contributions and the goal_progress view. Manual allocations never post. Incoming transfers link once and their reversals are excluded. Positive allocations across active goals determine account shortfall. Required monthly contributions use exact ceiling division including the current month, with a one-month minimum. Completed goals can be archived.

## Agent handover
See SavingsController, savings.tsx, SavingsTest and e2e/modules.spec.ts. Enable FEATURE_SAVINGS_ENABLED. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 10.

## Completion history
2026-12-26T05:39:23Z Started Phase 09 after verifying prerequisites.

2026-12-26T05:45:14Z Verified all acceptance criteria and completed Phase 09.
