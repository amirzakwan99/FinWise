# Dependency matrix
Numeric order is suggested, not a mandatory chain. Prerequisites below are the only hard dependencies; transitive prerequisites must also pass. Phase 24 additionally verifies every selected enabled module. Phase 03 deliberately supports zero balances only until 04 posts opening equity. Phase 20 is enhancement, responsive UI is mandatory earlier.

| Phase | Required prerequisites | Optional integration rule |
|---|---|---|
| 00 Project foundation | None | No future dependency; capability-gated only |
| 01 Authentication and workspaces | 00 | No future dependency; capability-gated only |
| 02 Responsive design system | 00, 01 | No future dependency; capability-gated only |
| 03 Accounts and categories | 00, 01, 02 | No future dependency; capability-gated only |
| 04 Financial ledger and transactions | 00, 01, 02, 03 | No future dependency; capability-gated only |
| 05 Financial dashboard | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 06 Monthly budgets | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 07 Recurring transactions | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 08 Financial commitments | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 09 Savings goals | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 10 Bank statement CSV import | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 11 Account reconciliation | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 12 Advanced financial analytics | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 13 Debt and loan management | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 14 Investment tracking | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 15 Net worth tracking | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 16 Financial calendar | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 17 Reports and data export | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 18 Notification system | 00, 01 | No future dependency; capability-gated only |
| 19 Household finance | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 20 Installable PWA enhancement | 00, 01, 02 | No future dependency; capability-gated only |
| 21 Versioned API and integrations | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 22 Optional AI assistant and OCR | 00, 01, 02, 03, 04 | No future dependency; capability-gated only |
| 23 Infrastructure and observability | 00 | No future dependency; capability-gated only |
| 24 Production hardening | 00, 01, 02, 03, 04, 05 | No future dependency; capability-gated only |
