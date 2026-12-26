---
phase: "17"
title: "Reports and data export"
status: COMPLETED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T10:18:20Z
completed_at: 2026-12-26T10:18:20Z
---
# Phase 17 — Reports and data export

## Objective and deliverable
Portable financial records. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P17-T01: Create export jobs with owner, filters, format, status and expiry
- [x] P17-T02: Implement streamed CSV and XLSX using compatible libraries; prevent spreadsheet formula injection
- [x] P17-T03: Generate bounded PDF financial summaries with accessible tables and explicit currency
- [x] P17-T04: Queue large exports, private authenticated download and retention cleanup
- [x] P17-T05: Provide core transaction/account reports; optional module providers registered only when available
- [x] P17-T06: Test export totals, injection, cross-workspace file access and retry

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P17-A01: Exports match filtered ledger results; CSV/XLSX preserve exact amounts
- [x] P17-A02: Unauthorized download denied; expired files removed
- [x] P17-A03: No dependency on analytics or net worth; no unbounded memory loading
- [x] P17-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-26 | P17 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 46 backend tests, 7 frontend, 34 browser [output](PHASE-17-results.txt) |

## Known issues / blockers
Static analysis initially flagged generic object properties. Typed the database rows as stdClass and the complete rerun passed.

## Implementation notes and decisions
Migration 000014 adds report_exports and indexes owner history and expiry. ReportsController validates inclusive dates, scoped accounts and confirmation, limits active requests to 30 and dispatches after commit. ExportReport locks the queued row and rechecks the verified workspace owner. A private temporary file becomes available only after completion. A replay skips finished work. The scheduler purges 100 expired reports every 15 minutes while enabled. Access stops at expiry regardless of purge timing.

ReportWriter fetches 250 rows at a time from one PostgreSQL cursor. Each account leg carries its signed native movement, including reversals. Account exports group these movements by account. Text with formula prefixes is escaped and XLSX formula detection disabled. Amounts stay decimal strings. PDF aggregates debits, credits and net by currency with a matching accessible HTML table. Optional net worth CSV/XLSX includes snapshot coverage and requires the provider. ReportsTest verifies totals, exact 18-digit amounts, filtering, formula defense, cross-owner denial, retry, duplicate execution and expiry without optional providers. Playwright exercises the queue and private download.

Verified stable [League CSV 9.31.1](https://packagist.org/packages/league/csv) and [OpenSpout 5.18.1](https://packagist.org/packages/openspout/openspout) under MIT and [Dompdf 3.1.6](https://packagist.org/packages/dompdf/dompdf) under LGPL-2.1. Added PHP ZIP with libzip. An initial dry run skipped the missing ZIP check for diagnosis. Dependency installation, lockfile validation and clean Docker builds used full PHP 8.5 platform checks. Composer audit and image scans passed.

A separate disposable Docker run seeded 100,000 entries via tests/dashboard-benchmark.php seed. Under a 256 MiB container cap, one owner exported 50,000 synthetic 2024 expenses. CSV and XLSX readback each found 50,000 amounts of -1.23 MYR. PDF summary counted 50,000 and netted -61500.00 MYR. Generation took 842, 2330 and 216 ms respectively. PHP allocator peaks were 28, 28 and 46.5 MiB. These are local observations, not server capacity estimates.

## Agent handover
Review app/Domain/Reports, ReportsController, reports.tsx, report.blade.php, config/modules.php, Dockerfile and composer.lock. Enable FEATURE_REPORTS_ENABLED on the application, worker and scheduler together. Keep the private volume shared. Expire existing files before disabling scheduled cleanup. Use the HTML table for screen readers. PDF/UA certification was not tested. Rebuild, migrate and opt in per README. Only synthetic local data tested. Next eligible phase is 18.

## Completion history
2026-12-26T10:07:07Z Started Phase 17 after verifying prerequisites.

2026-12-26T10:18:20Z Verified all acceptance criteria and completed Phase 17.
