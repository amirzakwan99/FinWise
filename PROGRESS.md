# Global progress

```yaml
project: FinWise
overall_status: IN_PROGRESS
current_phase: null
next_recommended_phase: "18"
last_updated: 2026-12-26T15:00:08Z
completed_phases: ["00", "01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12", "13", "14", "15", "16", "17"]
blocked_phases: []
current_release: null
```

Phase files are canonical; update this derived index after each work session. Statuses: NOT_STARTED, IN_PROGRESS, BLOCKED, IN_REVIEW, COMPLETED, DEFERRED. Overall completion is completed phases / selected scope, not an invented estimate. MVP = 00–05.

| Phase | Status | Tasks | Tests | Prerequisites |
|---|---|---|---|---|
| [00 Project foundation](docs/phases/PHASE-00-FOUNDATION.md) | COMPLETED | 6/6 | 4 backend, 2 frontend, 8 browser and all gates passed | None |
| [01 Authentication and workspaces](docs/phases/PHASE-01-AUTHENTICATION.md) | COMPLETED | 6/6 | 16 backend, 4 frontend, 12 browser and all local gates passed | 00 |
| [02 Responsive design system](docs/phases/PHASE-02-DESIGN-SYSTEM.md) | COMPLETED | 6/6 | 16 backend, 5 frontend, 12 browser | 00, 01 |
| [03 Accounts and categories](docs/phases/PHASE-03-ACCOUNTS.md) | COMPLETED | 6/6 | 17 backend, 5 frontend, 12 browser | 00, 01, 02 |
| [04 Financial ledger and transactions](docs/phases/PHASE-04-TRANSACTIONS.md) | COMPLETED | 7/7 | 21 backend, 5 frontend, 12 browser plus concurrency and commit tests | 00, 01, 02, 03 |
| [05 Financial dashboard](docs/phases/PHASE-05-DASHBOARD.md) | COMPLETED | 6/6 | 22 backend (318 assertions), 5 frontend, 12 browser plus concurrency and commit tests | 00, 01, 02, 03, 04 |
| [06 Monthly budgets](docs/phases/PHASE-06-BUDGETS.md) | COMPLETED | 6/6 | 6 budget and 22 core backend, 7 frontend, 12 browser and all local gates passed | 00, 01, 02, 03, 04 |
| [07 Recurring transactions](docs/phases/PHASE-07-RECURRING.md) | COMPLETED | 6/6 | 3 + 6 + 22 backend suites, 7 frontend, 14 browser | 00, 01, 02, 03, 04 |
| [08 Financial commitments](docs/phases/PHASE-08-COMMITMENTS.md) | COMPLETED | 6/6 | 33 backend tests, 7 frontend, 16 browser | 00, 01, 02, 03, 04 |
| [09 Savings goals](docs/phases/PHASE-09-SAVINGS.md) | COMPLETED | 6/6 | 34 backend tests, 7 frontend, 18 browser | 00, 01, 02, 03, 04 |
| [10 Bank statement CSV import](docs/phases/PHASE-10-IMPORTS.md) | COMPLETED | 6/6 | 37 backend tests, 7 frontend, 20 browser | 00, 01, 02, 03, 04 |
| [11 Account reconciliation](docs/phases/PHASE-11-RECONCILIATION.md) | COMPLETED | 6/6 | 38 backend tests, 7 frontend, 22 browser | 00, 01, 02, 03, 04 |
| [12 Advanced financial analytics](docs/phases/PHASE-12-ANALYTICS.md) | COMPLETED | 6/6 | 39 backend tests, 7 frontend, 24 browser | 00, 01, 02, 03, 04 |
| [13 Debt and loan management](docs/phases/PHASE-13-DEBTS.md) | COMPLETED | 6/6 | 41 backend tests, 7 frontend, 26 browser | 00, 01, 02, 03, 04 |
| [14 Investment tracking](docs/phases/PHASE-14-INVESTMENTS.md) | COMPLETED | 6/6 | 42 backend tests, 7 frontend, 28 browser | 00, 01, 02, 03, 04 |
| [15 Net worth tracking](docs/phases/PHASE-15-NET-WORTH.md) | COMPLETED | 6/6 | 43 backend tests, 7 frontend, 30 browser | 00, 01, 02, 03, 04 |
| [16 Financial calendar](docs/phases/PHASE-16-CALENDAR.md) | COMPLETED | 6/6 | 44 backend tests, 7 frontend, 32 browser | 00, 01, 02, 03, 04 |
| [17 Reports and data export](docs/phases/PHASE-17-REPORTS.md) | COMPLETED | 6/6 | 46 backend tests, 7 frontend, 34 browser | 00, 01, 02, 03, 04 |
| [18 Notification system](docs/phases/PHASE-18-NOTIFICATIONS.md) | NOT_STARTED | 0/6 | Not run | 00, 01 |
| [19 Household finance](docs/phases/PHASE-19-HOUSEHOLD.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [20 Installable PWA enhancement](docs/phases/PHASE-20-PWA.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02 |
| [21 Versioned API and integrations](docs/phases/PHASE-21-INTEGRATIONS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [23 Infrastructure and observability](docs/phases/PHASE-23-DEVOPS.md) | NOT_STARTED | 0/6 | Not run | 00 |
| [24 Production hardening](docs/phases/PHASE-24-HARDENING.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04, 05 |

## Current blockers
None for Phase 17. Production and real data remain outside the verified scope.

## Local migration repair · 2026-12-26

Catalog, ledger, reconciliation and investment migrations now replace retained PostgreSQL functions. Verified migration, fresh reset, rollback and rebuild on a disposable database. All 25 backend tests, Pint and PHPStan passed. The earlier local reset removed the previous practice data and owner. Resumed 13 pending migrations with ordinary migrate and verified 14 applied, zero owners and readiness. Restore a backup or bootstrap a new owner before using examples again.

## Dashboard alignment · 2026-12-26

Phase 05 alignment verified. The built dashboard passed 16 Playwright scenarios with synthetic data. All nine frontend tests, type checking, lint and formatting passed.

## Portainer release follow-up · 2026-12-26

Local Docker startup, migrations, service recreation and readiness passed. Workflow and shell lint passed. A file-only Git simulation verified release creation, update and failure handling. First GitHub publication and Umbrel setup remain pending. See [operator steps](docs/PORTAINER.md).

## Handover
Completed 6 of 6 MVP phases and 18 of 24 listed phases. See [Phase 17](docs/phases/PHASE-17-REPORTS.md) and [results](docs/phases/PHASE-17-results.txt). Added owner-only queued CSV, XLSX and PDF reporting with date and account filters, retry, confirmed downloads and 24-hour expiry. Rebuild and migrate locally per README. Phase 18 is eligible.
