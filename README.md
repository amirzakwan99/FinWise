# FinWise
Phase 00 provides a bilingual welcome page, local container stack and readiness probes. Use synthetic data only. Sign-in and financial features are outside this phase.

Self-hosted personal finance manager: Laravel + React, PostgreSQL, Redis, mobile-first PWA, MYR default. MVP phases 00–05. 25 phases, optional enhancements independently selectable after their listed prerequisites.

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

For local mail capture run `docker compose --profile dev up -d mailpit` and open [Mailpit](http://127.0.0.1:8025). Set `MAIL_MAILER=smtp` and recreate the application services to use it. No email flows are enabled. Stop with `docker compose --profile dev down`.

## Verification
From a separate clean checkout with no .env and port 8080 free, run `bash docker/check.sh`. This runs the same Docker builds, formatting, static checks, PostgreSQL migrations, audits, outage and persistence tests, browser suite and scans as CI. It generates disposable credentials and removes only its isolated Compose project and volumes at exit. Never point the check at an existing installation. See [Phase 00 evidence](docs/phases/PHASE-00-FOUNDATION.md) and [manual operations](docs/08-DEPLOYMENT-GUIDE.md).

## Documentation
- [Progress](PROGRESS.md), [changelog](CHANGELOG.md), [agent instructions](AGENTS.md)
- [Overview](docs/00-PROJECT-OVERVIEW.md), [stack](docs/01-TECH-STACK.md), [architecture](docs/02-SYSTEM-ARCHITECTURE.md), [database](docs/03-DATABASE-DESIGN.md)
- [Financial rules](docs/09-FINANCIAL-RULES.md), [security](docs/06-SECURITY-REQUIREMENTS.md), [deployment](docs/08-DEPLOYMENT-GUIDE.md), [resource limits](docs/15-RESOURCE-MANAGEMENT.md)
- [Dependency matrix](docs/14-DEPENDENCY-MATRIX.md), [phase directory](docs/phases/), [decisions](docs/decisions/README.md)

Before using real financial data, complete the security and restore gates. No production access or deployment is needed for development.
