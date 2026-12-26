# Deployment guide

For the Git-managed Docker Standalone stack, use the [Portainer setup](PORTAINER.md) and the same backup and readiness gates below. The manual image handoff is an alternative.

## MVP release checklist

This checklist is pending operator approval and execution. No production deployment is part of Phase 05.

- [ ] Verify the exact image digests, local regression and scan evidence and host headroom. Keep optional services and registration off.
- [ ] Restore an encrypted PostgreSQL backup into isolation. Verify account totals, posted journal balance per currency, linked corrections and receipt access. Verify separate recovery of APP_KEY and private volumes.
- [ ] Follow the approved release procedure below. Pause writes while upgrading, apply pending migrations in order and confirm health, private HTTPS, secure sessions and blocked public access.
- [ ] Check login, workspace isolation, quick add, transfer exclusion, reversal, dashboard dates and mobile masking with a synthetic owner in staging. Verify production readiness without writing synthetic entries into real ledgers.
- [ ] Record the operator, time, release digests and rollback point. On failure keep writes paused, preserve all new records and follow the rollback rules. Never roll back ledger migrations on a populated system.

## Manual handoff for an approved release

No release has been published. The following is an operator procedure. Use the [local instructions](../README.md) for development.

1. Review the exact source revision and run `bash docker/check.sh` in an isolated checkout. Build off-server with `docker compose build app web` using approved registry tags in APP_IMAGE and WEB_IMAGE. Scan and publish only after authorization. Record the registry manifest digests for both artifacts. Local image IDs cannot substitute for registry digests.
2. On the intended host, review `free -h`, `uptime`, `df -h` and `docker stats --no-stream` during competing workloads. Follow [the capacity gates](15-RESOURCE-MANAGEMENT.md). Review migrations and verify an encrypted backup and isolated restore before changing any existing installation.
3. In a private operator directory outside the source tree, keep compose.yaml, docker/01-role.sh and a mode-0600 .env. Generate unique values as in docker/local-env.sh once. Retain the role and database names from .env.example. Use APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true and APP_URL equal to the exact HTTPS origin without a trailing slash. Set APP_IMAGE and WEB_IMAGE to the approved digest references. Keep Mailpit disabled. Back up APP_KEY separately. Never paste resolved Compose configuration into logs.
4. Use a dedicated Portainer stack with these same files and variables, or run the equivalent commands below from that directory. Supply the init script as a file config and preserve the project name across upgrades. Remove build sections for a registry-only Portainer stack. Keep the sole HTTP binding on loopback. The private TLS proxy must preserve Host, strip client forwarding headers and restrict access to the authorized tailnet. Laravel generates HTTPS links in production and accepts only the configured host. No forwarding proxies are trusted by default.

```bash
docker compose config -q
docker compose pull app web db redis
docker compose up -d --no-build --wait db redis
docker compose run --rm --no-build --no-deps app php artisan migrate --force
docker compose up -d --no-build --wait
docker compose ps
curl -fsS "https://${APPROVED_HOST}/ready"
```

5. Set APPROVED_HOST to the private DNS name for the final check. Verify the welcome page, secure cookies, asset loading, probe responses and absence of dev routes. Stop on failure and use the rollback rules below. Never run the disposable CI script in the operator directory.

## Backup and rollback requirements
Phase 00 agent implements runnable Compose and documents exact commands. Windows development via Docker Desktop/WSL2 or Linux; keep code in WSL filesystem for performance. Production on UmbrelOS via Portainer stack, dedicated network and persistent named volumes, no database ports. PostgreSQL 18 official image volume mount /var/lib/postgresql (verify selected image PGDATA); application attachments private volume. Pin release images, restart policies, healthchecks and worker shutdown grace period. Build frontend in multi-stage image; no Node service. Configure APP_URL to actual HTTPS origin, trusted proxy, secure cookies; Tailscale Serve or approved HTTPS reverse proxy, no public exposure by default. Create secrets outside repo, generate APP_KEY once, back it up securely. Before deploy: backup, migration review, test restore, check resource headroom, user approval. Migrate with explicit authorized command, then health/smoke checks. Roll back image only if schema compatible; restore only with approval and data-loss assessment. Backup DB with pg_dump plus attachments and manifest at consistent point; encrypt and keep independent copy beyond external ADATA drive. Restore to isolated stack and verify balances/file hashes. Do not deploy automatically from agent tasks.
