---
phase: "08"
title: "Financial commitments"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T05:39:11Z
completed_at: 2026-12-26T05:39:11Z
---
# Phase 08 — Financial commitments

## Objective and deliverable
Bills and obligations tracker. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P08-T01: Create commitments and dated payment obligations with status and currency
- [x] P08-T02: Support rent, utilities, subscriptions, insurance and installments with manual payment entry
- [x] P08-T03: Link or create existing ledger transaction atomically; support partial payments and explicit allocation
- [x] P08-T04: Build upcoming/overdue list, calendar-like due dates and cost summaries
- [x] P08-T05: Provide optional recurrence and notification adapters without mandatory dependency
- [x] P08-T06: Test due dates, partial payments, reversals and canceled commitments

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P08-A01: Planned obligation never reduces account balance before posting
- [x] P08-A02: Payment linkage cannot double count expense; reversal updates paid status
- [x] P08-A03: Standalone commitments work with recurring module disabled
- [x] P08-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P08 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 33 backend tests, 7 frontend, 16 browser [output](PHASE-08-results.txt) |

## Known issues / blockers
An initial missing UUID import in ModuleCase was fixed and all checks rerun.

## Implementation notes and decisions
Migration 000006 creates commitments, allocation links and a live status view. Each bill stores one dated obligation. The picker shows the latest 100 available expenses, marking recurring entries only when enabled. Posted reversals remove paid credit. Local overdue notices are the fallback with no external notification provider. Canceled obligations retain history but leave totals.

## Agent handover
See CommitmentsController, ModuleController, commitments.tsx, CommitmentsTest and e2e/modules.spec.ts. Enable FEATURE_COMMITMENTS_ENABLED. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 09.

## Completion history
2026-12-26T05:32:21Z Started Phase 08 after verifying prerequisites.

2026-12-26T05:39:11Z Verified all acceptance criteria and completed Phase 08.
