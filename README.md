# FinWise
Phase 01 adds private sign-in, a personal workspace, English and Malay preferences, and account security. Use synthetic data only. Financial features are outside this phase.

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

For an existing Phase 00 checkout, retain .env, APP_KEY, database credentials and volumes. Skip the local-env command and run the build, migration and startup steps above. Encrypted sessions now use PostgreSQL even if an old .env still contains SESSION_DRIVER=redis. Redis continues to serve the cache, throttles and queue. Existing anonymous sessions expire. The migration adds identity tables only.

After startup, create the first owner from a trusted local terminal.

```bash
docker compose exec app php artisan finwise:owner
```

Enter a synthetic email you control, display name and a unique 12–128 character FinWise password at the hidden prompts. The operator verifies the identity offline. This command creates a verified owner, workspace and preferences in one transaction and refuses to bootstrap again. Open [Sign in](http://127.0.0.1:8080/login). The workspace lets you edit your profile, language and time zone, change your password, revoke other sessions and manage two-factor authentication.

Registration is off in every environment by default. For opt-in registration set ALLOW_REGISTRATION=true in .env only after creating the initial owner and configuring mail. Run `docker compose up -d --force-recreate app web worker scheduler` after changing settings. New registrants must verify their address in the signed-in browser. An email change also requires your current password and reverification. Verification links last 60 minutes. Password reset links last 30 minutes, work once and invalidate existing sessions on use. The default array mailer discards messages.

For local mail capture run `docker compose --profile dev up -d mailpit` and open [Mailpit](http://127.0.0.1:8025). Set `MAIL_MAILER=smtp` and recreate the application services to use it. For local testing, open Mailpit in the same browser to follow verification or reset links. Keep APP_URL equal to the exact local origin. Do not use a logging mailer for security links. Stop with `docker compose --profile dev down`.

## Two-factor authentication and offline recovery

In the workspace choose **Set up authenticator**, enter your current password, copy the displayed setup key into an authenticator as a time-based account, then confirm the six-digit code and password. Store the eight recovery codes privately. Each can be used once instead of a FinWise authenticator code. Replacing the codes invalidates the previous set. Never enter bank credentials or banking verification codes.

If mail is unavailable or the authenticator and recovery codes are lost, only a trusted host operator with container access should proceed. Verify ownership independently before running the following command. It bypasses mailbox verification and resets both factors.

```bash
docker compose exec app php artisan finwise:owner --recover
```

Enter the existing address, explicitly confirm the identity check, and set a new password at the hidden prompts. The command marks the address verified, clears two-factor credentials, invalidates reset links and sessions, and records an operator recovery event. Sign in and enroll two-factor authentication again. Preserve APP_KEY separately from backups. Recovery cannot decrypt data after key loss.

## Verification
From a separate clean checkout with no .env and port 18081 free, run `bash docker/check.sh`. This runs the same Docker builds, formatting, static checks, PostgreSQL migrations, audits, outage and persistence tests, browser suite and scans as CI. It generates disposable credentials and removes only its isolated Compose project and volumes at exit. Never point the check at an existing installation. See [Phase 01 evidence](docs/phases/PHASE-01-AUTHENTICATION.md) and [manual operations](docs/08-DEPLOYMENT-GUIDE.md).

## Documentation
- [Progress](PROGRESS.md), [changelog](CHANGELOG.md), [agent instructions](AGENTS.md)
- [Overview](docs/00-PROJECT-OVERVIEW.md), [stack](docs/01-TECH-STACK.md), [architecture](docs/02-SYSTEM-ARCHITECTURE.md), [database](docs/03-DATABASE-DESIGN.md)
- [Financial rules](docs/09-FINANCIAL-RULES.md), [security](docs/06-SECURITY-REQUIREMENTS.md), [deployment](docs/08-DEPLOYMENT-GUIDE.md), [resource limits](docs/15-RESOURCE-MANAGEMENT.md)
- [Dependency matrix](docs/14-DEPENDENCY-MATRIX.md), [phase directory](docs/phases/), [decisions](docs/decisions/README.md)

Before using real financial data, complete the security and restore gates. No production access or deployment is needed for development.
