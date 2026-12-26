# FinWise
Sign in to a private workspace with English and Malay preferences. Use synthetic data only.

Self-hosted personal finance manager: Laravel + React, PostgreSQL, Redis, mobile-first PWA, MYR default. MVP phases 00–05. The roadmap has 24 phases. Optional enhancements can be selected independently once their prerequisites are met.

For Umbrel, follow the [Git-managed Portainer setup](docs/PORTAINER.md). Push to main, wait for the release, then select **Pull and redeploy**.

For Umbrel, follow the [Git-managed Portainer setup](docs/PORTAINER.md). Push to main, wait for the release, then select **Pull and redeploy**.

## Local start
Use Linux or Windows with Docker Desktop in Linux container mode and WSL2 integration. Clone inside the WSL home directory for speed. Run these commands from the directory containing `artisan` in Bash with OpenSSL, curl and Docker Compose v2 or later. Docker supplies PHP, Composer and Node. Git Bash also works with Docker Desktop.

```bash
sh docker/local-env.sh  # once, refuses to overwrite .env
docker compose build app web
docker compose up -d --wait db redis
docker compose run --rm --no-deps app php artisan migrate --force
docker compose up -d --wait
curl -fsS http://127.0.0.1:8080/ready
```

Open [FinWise](http://127.0.0.1:8080/). Both `/health` and `/ready` require a PostgreSQL query and Redis PONG. A failed dependency returns HTTP 503 without diagnostics. Check `docker compose ps` and `docker compose logs --tail=50 app web` for startup issues. Use `docker compose down` to stop while retaining volumes. Rebuild after edits and repeat startup. Keep the generated keys with their volumes. Changing initialization variables alone cannot rotate existing database passwords.

## If a local reset failed

For normal upgrades use `migrate --force`. **`migrate:fresh` deletes all tables, including logins and financial records.** If a reset already stopped at “function seed_categories already exists”, rebuild with the fixed migrations and finish the pending steps.

```bash
docker compose build app
docker compose run --rm --no-deps app php artisan migrate --force
```

This repairs the schema only. Restore a backup if you need the original data. For a new empty installation, follow the first-owner instructions below.

## First owner and upgrades

For an existing installation, retain .env, APP_KEY, database credentials and volumes. Skip the local-env command and run the build, migration and startup steps above. Encrypted sessions now use PostgreSQL even if an old .env still contains SESSION_DRIVER=redis. Redis continues to serve the cache, throttles and queue. Existing anonymous sessions expire. Migrations add identity, catalog and ledger tables in sequence. Existing workspaces receive category templates. Existing accounts retain zero balances until activity is posted. Use forward migrations and keep backups. Rolling back these migrations drops financial records.

After startup, create the first owner from a trusted local terminal.

```bash
docker compose exec app php artisan finwise:owner
```

Enter a synthetic email you control, display name and a unique 12–128 character FinWise password at the hidden prompts. The operator verifies the identity offline. This command creates a verified owner, workspace and preferences in one transaction and refuses to bootstrap again. Open [Sign in](http://127.0.0.1:8080/login). The workspace lets you edit your profile, language and time zone, change your password, revoke other sessions and manage two-factor authentication.

Registration is off in every environment by default. For opt-in registration set ALLOW_REGISTRATION=true in .env only after creating the initial owner and configuring mail. Run `docker compose up -d --force-recreate app web worker scheduler` after changing settings. New registrants must verify their address in the signed-in browser. An email change also requires your current password and reverification. Verification links last 60 minutes. Password reset links last 30 minutes, work once and invalidate existing sessions on use. The default array mailer discards messages.

For local mail capture run `docker compose --profile dev up -d mailpit` and open [Mailpit](http://127.0.0.1:8025). Set `MAIL_MAILER=smtp` and recreate the application services to use it. For local testing, open Mailpit in the same browser to follow verification or reset links. Keep APP_URL equal to the exact local origin. Do not use a logging mailer for security links. Stop with `docker compose --profile dev down`.

## Workspace navigation

Use the bottom bar on mobile or the sidebar on desktop. Home opens the dashboard. Quick actions opens the posting form or jumps to profile and security. More includes Accounts, Workspace, system, light and dark appearance and amount masking. Escape closes either menu. The browser remembers these choices locally. Masking only changes what is displayed. Save the workspace language in your profile.

## Dashboard

Sign-in opens Home for the current calendar month in the profile time zone. Choose an inclusive date range to compare active months and expense categories. Each currency has separate totals and chart tables. Only posted journal lines count.

- Income is the negative sum of signed income lines. Expenses sum signed expense lines, net of refunds. Both include reversals. Transfers, card repayments and opening equity contribute to neither.
- Cash flow here means income less expenses. It differs from movement in a cash account. Savings rate is that difference divided by income, expressed as a percentage rounded half-even to one decimal. Zero income leaves the rate undefined.
- Account balances include all postings through the end date, including earlier periods. Assets use debit-positive amounts and liabilities display credit-positive amounts owed. Hide removes an individual amount from this view. It leaves totals unchanged. More → Hide amounts also masks the charts, rates and tables.
- The dashboard shows the six latest entries in range. View activity opens the paginated history.

## Accounts, categories and tags

Choose Accounts and select a tab. Create a cash, asset, e-wallet or liability account and set its display order. MYR is selected initially. The currency table supplies ISO codes and precision. To support additional currencies, add reviewed metadata in an incremental migration and test the precision. Categories start with four editable names in each workspace. Archive preserves history and reserves the name. Accounts start at zero. Once used, currency and asset or liability nature are locked.

## Monthly budgets · optional

Budgets default to off. For an existing local installation, keep your keys and volumes, rebuild and migrate as above with the flag off. Set `FEATURE_BUDGETS_ENABLED=true` in .env and run `docker compose up -d --force-recreate --wait app web worker scheduler`. Open **More → Budgets**. To hide the feature, set the flag to false and recreate the same services. Saved limits remain in PostgreSQL.

Select a month and currency, choose View, then set one positive limit per category. The starting month follows your profile time zone. Only posted expense lines dated in that month count. Splits count once under their exact category, without rolling up to parents. Refunds and reversals reduce usage. Transfers and income do not consume limits. The ledger requires a category for expenses. Any uncategorized or unbudgeted amount stays outside these limits. Archived categories retain read-only history.

Choose **Take a new snapshot** to add unused funds from the previous calendar month for the same category and currency. The amount is capped at the previous allocation including its own snapshot. Overspending and missing limits contribute zero. Later corrections change the earlier month's usage immediately. To include them in a later snapshot, edit and refresh each affected month in order. **Keep current snapshot** preserves it and **None** clears it. This does not move money. Warnings appear on the page when spending reaches or exceeds the allocation and clear on the next read once usage drops below it.

## Optional modules

Rebuild images and run forward migrations with optional features off. Enable a listed flag by setting it to true in .env, then run `docker compose up -d --force-recreate --wait app web worker scheduler`. Use More to open the module. Recreate the same services with the flag false to disable it while retaining data.

### Recurring transactions

Set `FEATURE_RECURRING_ENABLED=true`. Under More → Recurring choose an income or expense, first date and frequency. Dates follow the owner's profile time zone. Short months use the last day and the next month returns to the original anchor where possible. The scheduler checks every minute. Each run handles up to 20 schedules and five missed dates per schedule. Confirm each occurrence unless you explicitly select automatic posting. A past start or resuming a paused schedule includes missed dates. Pause blocks new posts including pending confirmations. Edits require a future first date and a caught-up schedule. They leave generated occurrences unchanged. Failed items can be retried or skipped.

### Commitments

Set `FEATURE_COMMITMENTS_ENABLED=true`. Record a dated bill. Post a payment from an account or allocate part of an existing expense. A linked transaction is never posted again. Reversals reopen the outstanding balance. Cancel stops further payments and retains the original ledger. With recurring enabled, posted occurrences are identified in the expense picker. Overdue warnings appear locally.

### Savings

Set `FEATURE_SAVINGS_ENABLED=true`. Set a target against an asset account. Allocate existing funds or link one incoming posted transfer once. Withdraw releases the allocation only. Reversals invalidate linked contributions and can leave a negative allocation after withdrawals. The funding gap compares all positive active allocations against the designated account balance. Archive releases completed allocations while preserving history. Monthly requirements round up to a minor unit across calendar months including the current month. An expired target is due now.

### CSV imports

Set `FEATURE_IMPORTS_ENABLED=true`. Use a generic CSV up to 900 KiB or 10,000 rows. Supported encodings are UTF-8 and BOM-marked UTF-16. Map header names and choose ISO or explicit day/month order. Positive means income, negative means expense. Currency must match the account. Optional source IDs and normalized values flag likely duplicates. Review individual flagged rows before accepting them. Commit all clean rows or one reviewed row. Refresh after the Redis worker runs. Retry a failed or stalled row, or undo one posted row by reversal. Uploads are discarded after parsing. Only normalized staging records and templates persist. Re-upload with corrected mappings to replace invalid input.

### Reconciliation

Set `FEATURE_RECONCILE_ENABLED=true`. Enter the opening balance before the first statement day and closing balance after the last. Use positive amounts for liabilities owed. Mark matching postings cleared. An approved adjustment creates and clears a dated income or expense. Finalization requires zero difference. A later reversal flags the closed statement for review. Reopening creates a new linked draft with the previous selections, leaving the original closure immutable.

### Analytics

Set `FEATURE_ANALYTICS_ENABLED=true`. Select a year for monthly activity and a five-year comparison. Only periods with postings appear. Select a category to see its spending by active month. Savings rate divides income less net expenses by income. Expense ratio divides net expenses by income. Zero income leaves both undefined. Ratios use half-even rounding to one decimal percent. Scenarios apply signed absolute changes once to the selected currency and year. No conversion, forecasting or changes to actual postings occur.

### Loans

Set `FEATURE_DEBTS_ENABLED=true`. Choose an unused liability account for opening principal. Fixed nominal APR is entered in basis points (500 means 5%). Estimated equal monthly payments use APR divided by 12 and half-even rounding of interest in minor units. The final installment clears the remainder. The estimate is not a lender statement. Override an installment manually when needed. Record actual principal and charges separately and use Activity for reversals. Optionally allocate a payment to a planned commitment without a second expense.

### Investments

Set `FEATURE_INVESTMENTS_ENABLED=true`. Create an unused asset account per holding and keep it dedicated. Record buys, contributions and sales at the executed unit price. Enter fees and dividends as separate cash transactions. Add manual prices under Investments. Undo transactions in reverse chronological order from Activity.

### Net worth

Set `FEATURE_NETWORTH_ENABLED=true`. Use Net worth to add off-ledger items only. Repeat the exact name to revalue an item, or enter zero to retire it. Supply direct FX rates as reporting units per source unit. Save a snapshot to recompute a date. The scheduler fills missing local dates for today using the last reporting currency (initially MYR).

### Calendar

Set `FEATURE_CALENDAR_ENABLED=true`. Manual dates stay on their local calendar day. Timed appointments display in your profile zone. The calendar shows open bills, loan estimates and recurring dates when installed. Export the visible agenda to ICS only on a trusted device.

### Reports

Set `FEATURE_REPORTS_ENABLED=true`. Request a private report with inclusive dates and confirm the export. Refresh to see the worker result. CSV and XLSX contain signed account movements or account totals in native currencies. Transfers include both account legs unless filtered. PDF summarizes the selected rows by currency with a matching accessible HTML table. Net worth snapshots are available only with that module enabled. Files expire after 24 hours. Keep downloads private and remove local copies when finished.

## Activity and corrections

Open Quick actions → Add. Select Opening balance once per account to record its initial balance against equity. Enter a positive amount in the displayed currency, using a decimal point where appropriate. The default date uses your profile time zone. Select Expense for a purchase including a credit card purchase, Transfer to repay a card or move money between same-currency accounts, and Refund to reduce an expense. Splits must equal the total. Receipts are private PNG or JPEG images up to 768 KiB stored in PostgreSQL. Keep notes and receipts free of credentials.

Open an entry to see signed journal lines, with debits positive. Reverse asks for confirmation and cancels the posting on its original date, including in past reports. Then use Replace to post a linked correction. The original remains readable. If a posting response is lost, retry the unchanged form on the same page. After reloading, check Activity before submitting again.

## Two-factor authentication and offline recovery

In the workspace choose **Set up authenticator**, enter your current password, copy the displayed setup key into an authenticator as a time-based account, then confirm the six-digit code and password. Store the eight recovery codes privately. Each can be used once instead of a FinWise authenticator code. Replacing the codes invalidates the previous set. Never enter bank credentials or banking verification codes.

If mail is unavailable or the authenticator and recovery codes are lost, only a trusted host operator with container access should proceed. Verify ownership independently before running the following command. It bypasses mailbox verification and resets both factors.

```bash
docker compose exec app php artisan finwise:owner --recover
```

Enter the existing address, explicitly confirm the identity check, and set a new password at the hidden prompts. The command marks the address verified, clears two-factor credentials, invalidates reset links and sessions, and records an operator recovery event. Sign in and enroll two-factor authentication again. Preserve APP_KEY separately from backups. Recovery cannot decrypt data after key loss.

## Verification
From a separate clean checkout with no .env and port 18081 free, run `bash docker/check.sh`. This runs the same Docker builds, formatting, static checks, PostgreSQL migrations, audits, outage and persistence tests, browser suite and scans as CI. It generates disposable credentials and removes only its isolated Compose project and volumes at exit. Never point the check at an existing installation. See [Phase 05 evidence](docs/phases/PHASE-05-DASHBOARD.md) and [manual operations](docs/08-DEPLOYMENT-GUIDE.md).

## Documentation
- [Progress](PROGRESS.md), [changelog](CHANGELOG.md), [agent instructions](AGENTS.md)
- [Overview](docs/00-PROJECT-OVERVIEW.md), [stack](docs/01-TECH-STACK.md), [architecture](docs/02-SYSTEM-ARCHITECTURE.md), [database](docs/03-DATABASE-DESIGN.md)
- [Financial rules](docs/09-FINANCIAL-RULES.md), [security](docs/06-SECURITY-REQUIREMENTS.md), [deployment](docs/08-DEPLOYMENT-GUIDE.md), [resource limits](docs/15-RESOURCE-MANAGEMENT.md)
- [Dependency matrix](docs/14-DEPENDENCY-MATRIX.md), [phase directory](docs/phases/), [decisions](docs/decisions/README.md)

Before using real financial data, complete the security and restore gates. No production access or deployment is needed for development.
