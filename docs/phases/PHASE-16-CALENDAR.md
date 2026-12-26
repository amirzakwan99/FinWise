---
phase: "16"
title: "Financial calendar"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T10:06:24Z
completed_at: 2026-12-26T10:06:24Z
---
# Phase 16 — Financial calendar

## Objective and deliverable
Central schedule of financial events. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P16-T01: Create manual financial events with timezone and all-day dates
- [x] P16-T02: Build month/agenda views with filters and mobile navigation
- [x] P16-T03: Define optional read-only providers for commitments, debt and recurring schedules
- [x] P16-T04: Deduplicate provider events using stable source IDs; avoid copying financial postings
- [x] P16-T05: Support manual event editing and optional ICS export with privacy warning
- [x] P16-T06: Test month boundaries, disabled providers and timezone changes

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P16-A01: Manual events work without any optional module
- [x] P16-A02: Provider events disappear gracefully when module disabled
- [x] P16-A03: Calendar never creates ledger entries
- [x] P16-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P16 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 44 backend tests, 7 frontend, 32 browser [output](PHASE-16-results.txt) |

## Known issues / blockers
None outstanding for this phase.

## Implementation notes and decisions
Migration 000013 adds indexed calendar_events. CalendarTest covers all-day dates, a leap-day timezone crossing, editing, ownership, disabled providers and no journal writes. The browser suite exercised enabled providers, manual entry, the month view and ICS download. Source and row identifiers distinguish bills, installments and manual events. Recurrence uses schedule plus local date for both pending and projected occurrences. Export includes only filtered events and folds lines by UTF-8 byte length.

## Agent handover
Review CalendarController, calendar.tsx, app.css and CalendarTest. The agenda shows up to 500 events per month with a truncation notice. Timed entries retain their original zone and local time for editing. Exported files contain event titles and times. Keep them private. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 17.

## Completion history
2026-12-26T06:31:10Z Started Phase 16 after verifying prerequisites.

2026-12-26T10:06:24Z Verified all acceptance criteria and completed Phase 16.
