---
phase: "10"
title: "Bank statement CSV import"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T05:52:51Z
completed_at: 2026-12-26T05:52:51Z
---
# Phase 10 — Bank statement CSV import

## Objective and deliverable
Preview and safely import statements. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P10-T01: Create import batches, staged rows and reusable column-mapping templates
- [x] P10-T02: Stream CSV with encoding/BOM/delimiter detection, size and row limits; validate dates, signs and currency explicitly
- [x] P10-T03: Provide preview, editable mapping, account selection and row errors; generic CSV plus fixture-based bank templates only
- [x] P10-T04: Use source identifiers and normalized fingerprints as duplicate candidates; never silently discard identical legitimate transactions
- [x] P10-T05: Commit confirmed rows through ledger service with per-row idempotency and bounded queued chunks
- [x] P10-T06: Provide import status, retry, failure details and safe undo via reversals; delete raw files per retention policy

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P10-A01: Preview posts nothing; repeated commit does not duplicate rows
- [x] P10-A02: Ambiguous dates and duplicates require explicit review; legitimate equal transactions supported
- [x] P10-A03: Large fixture processes within memory budget; malformed input isolated
- [x] P10-A04: No real bank credentials or statements in repository
- [x] P10-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P10 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 37 backend tests, 7 frontend, 20 browser [output](PHASE-10-results.txt) |

## Known issues / blockers
Early fixture check ran before the page existed. PHPStan stream and integer types corrected. Set synchronous job execution for database assertion tests after a Redis timing failure.

## Implementation notes and decisions
Migration 000008 stores normalized rows, templates and batch metadata. PHP fgetcsv streams UTF-8 or BOM-tagged UTF-16 with delimiter detection. Raw temporary uploads expire after request completion. No bank-specific formats assumed. Individual review required for duplicate fingerprints, source IDs and ambiguous dates. 10,000 generated rows staged in 250-row inserts under the 128 MiB growth guard and produced 200 fake queue jobs. Browser tests used the real Redis worker. The large fixture did not post 10,000 journals.

## Agent handover
See ImportsController, Domain/Imports, imports.tsx, ImportsTest and modules.spec.ts. Enable FEATURE_IMPORTS_ENABLED on app and worker. Retry stalled rows after checking the worker. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 11.

## Completion history
2026-12-26T05:45:30Z Started Phase 10 after verifying prerequisites.

2026-12-26T05:52:51Z Verified all acceptance criteria and completed Phase 10.
