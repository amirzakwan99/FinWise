# Global progress

```yaml
project: FinWise
overall_status: IN_PROGRESS
current_phase: null
next_recommended_phase: "07"
last_updated: 2026-12-26T04:16:09Z
completed_phases: ["00", "01", "02", "03", "04", "05", "06"]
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
| [07 Recurring transactions](docs/phases/PHASE-07-RECURRING.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [08 Financial commitments](docs/phases/PHASE-08-COMMITMENTS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [09 Savings goals](docs/phases/PHASE-09-SAVINGS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [10 Bank statement CSV import](docs/phases/PHASE-10-IMPORTS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [11 Account reconciliation](docs/phases/PHASE-11-RECONCILIATION.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [12 Advanced financial analytics](docs/phases/PHASE-12-ANALYTICS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [13 Debt and loan management](docs/phases/PHASE-13-DEBTS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [14 Investment tracking](docs/phases/PHASE-14-INVESTMENTS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [15 Net worth tracking](docs/phases/PHASE-15-NET-WORTH.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [16 Financial calendar](docs/phases/PHASE-16-CALENDAR.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [17 Reports and data export](docs/phases/PHASE-17-REPORTS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [18 Notification system](docs/phases/PHASE-18-NOTIFICATIONS.md) | NOT_STARTED | 0/6 | Not run | 00, 01 |
| [19 Household finance](docs/phases/PHASE-19-HOUSEHOLD.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [20 Installable PWA enhancement](docs/phases/PHASE-20-PWA.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02 |
| [21 Versioned API and integrations](docs/phases/PHASE-21-INTEGRATIONS.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04 |
| [23 Infrastructure and observability](docs/phases/PHASE-23-DEVOPS.md) | NOT_STARTED | 0/6 | Not run | 00 |
| [24 Production hardening](docs/phases/PHASE-24-HARDENING.md) | NOT_STARTED | 0/6 | Not run | 00, 01, 02, 03, 04, 05 |

## Current blockers
None for Phase 06. Production and real data remain outside the verified scope.

## Handover
Completed 6 of 6 MVP phases and 7 of 24 listed phases. See [Phase 06](docs/phases/PHASE-06-BUDGETS.md) and [test evidence](docs/phases/PHASE-06-results.txt). The clean suite passed with budgets disabled and enabled. Rebuild and migrate locally, then opt in with FEATURE_BUDGETS_ENABLED=true and recreate application services as documented in [README](README.md). Carry-forward is a manual snapshot. Phase 07 is eligible and remains unstarted.
