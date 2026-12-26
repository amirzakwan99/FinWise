# FinWise
Sign in to a private workspace with English and Malay preferences. Use synthetic data only.

Self-hosted personal finance manager: Laravel + React, PostgreSQL, Redis, mobile-first PWA, MYR default. MVP phases 00–05. The roadmap has 24 phases. Optional enhancements can be selected independently once their prerequisites are met.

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
