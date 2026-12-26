# Database design
PostgreSQL 18; UUID/ULID public IDs, workspace_id on all scoped records, composite foreign keys (workspace_id,id) to prevent cross-tenant links, timestamps UTC, local effective date where appropriate. Index workspace/date, workspace/account/date, foreign keys and unique business keys. Use bigint minor units with explicit bounds; numeric for quantity/rate. No floating-point amounts. Avoid soft-delete for posted journals; archive accounts and categories. Migrations incremental and tested against PostgreSQL.

| Phase | Tables and key relationships |
|---|---|
|01|users, workspaces, workspace_members (unique workspace/user), user_settings, sessions; owner membership|
|03|currencies(code, exponent), accounts(workspace, currency, nature, archived_at), categories(parent), tags|
|04|ledger_accounts(account/category mapping, nature, currency), journal_entries(workspace, effective_date, status, idempotency_key, reversal_of), journal_lines(entry, ledger_account, currency, signed_minor), transactions(entry), transaction_tags, attachments|
|06|budgets (unique workspace/period/currency), budget_categories (unique workspace/budget/category, revision, carry snapshot), budget_status view (posted spending and live warnings)|
|07|recurring_transactions, recurring_occurrences (unique template/scheduled date)|
|08–09|commitments, commitment_payments, savings_goals, goal_contributions|
|10–11|import_batches, import_rows, import_templates, reconciliations, reconciliation_items|
|13–15|debts, debt_payments, repayment_schedules, investments, investment_transactions, investment_valuations, asset_valuations, fx_rates, net_worth_snapshots|
|16–19|financial_events, report_exports, notifications, notification_preferences, invitations|
|21|personal_access_tokens, webhooks, webhook_deliveries|

Audit records introduced with security-sensitive features starting 01. Ledger constraints: posted entries immutable; nonzero lines; same workspace/currency as ledger account; sum signed_minor=0 per entry/currency enforced by deferred constraint trigger checking final state and posting transition; prevent empty posted entry; transactional application checks as defense in depth. Lock accounts in stable order. Unique workspace/idempotency key with payload hash; reversal unique where applicable. Test direct SQL violations. Use query plans before adding indexes. Future schema names are proposals; phase agent records actual migration details.
