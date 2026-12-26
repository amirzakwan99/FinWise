---
phase: "00"
title: "Project foundation"
status: COMPLETED
dependencies: []
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-26T15:00:08Z
completed_at: 2026-12-25T14:48:26Z
---
# Phase 00 — Project foundation

## Objective and deliverable
Bootable empty application with health checks. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P00-T01: Bootstrap official Laravel React starter kit; verify PHP/Composer/Node compatibility and commit lockfiles
- [x] P00-T02: Build multi-stage PHP-FPM/Nginx images, Compose PostgreSQL and Redis, worker and scheduler; private networks and persistent volumes
- [x] P00-T03: Create safe .env.example, health/readiness endpoints, development Mailpit profile and Windows/WSL2 instructions
- [x] P00-T04: Establish CI formatting, type checking, static analysis, backend/frontend smoke tests, dependency and secret scans
- [x] P00-T05: Create responsive public landing page, theme tokens, and empty authenticated shell only if starter kit supplies it
- [x] P00-T06: Document setup, resource baseline and manual deployment; run fresh install from clean checkout

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P00-A01: Fresh database boots without any future tables; health returns 200 only when required dependencies are ready
- [x] P00-A02: CI runs against PostgreSQL, not SQLite; production image has no dev tools or Node runtime
- [x] P00-A03: No secrets or published database ports; restart preserves data
- [x] P00-A04: 320px viewport has no page overflow
- [x] P00-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence

All entries below are from 2026-12-25 UTC on Windows, Docker Desktop 29.10.1 with Linux containers on WSL2. [CI](../../.github/workflows/foundation.yml) invokes [docker/check.sh](../../docker/check.sh). The script ran locally from a separate checkout exported with a temporary Git index containing the Phase 00 changes over 2c9e630. See [selected command output](PHASE-00-results.txt). No hosted Actions run or production server access.

| Check | Command or artifact | Observed result |
|---|---|---|
| T01, T04 | Composer validate --strict, audit, Pint --test, PHPStan level 7 | Exit 0, valid manifest, no advisories, 18 files passed, no analysis errors |
| T01, T04, T05 | npm ci, npm audit, npm run lint, format, typecheck, npm test, npm run build | Exit 0, zero vulnerabilities, two Vitest/Testing Library tests passed, Vite production bundle built |
| A01, A05 | php artisan migrate --force and php artisan test in [FoundationTest](../../tests/Feature/FoundationTest.php) | Exit 0, four tests and 29 assertions per run on fresh, recreated and re-migrated PostgreSQL. Only Laravel's migrations table exists. No previous phase to upgrade from, so the upgrade check reapplies the same migrations to preserved state. |
| A01, A05 | curl /health and /ready with each dependency stopped in turn | Both probes returned 200 when ready and 503 with only a false readiness flag during each outage. Normal responses resumed after service recovery. |
| T02, A02 | docker compose config -q, build app web, up -d --wait, route:list and runtime inspection | Six healthy services by default. Only /, /health and /ready registered. PHP runs as www-data, no Node, npm, Composer, PHPUnit, Git, compiler or PHP build tools. Nginx contains static public assets and no Node. |
| T03, A03 | Gitleaks dir --redact before credential generation, docker inspect, down and up without deleting volumes | Zero checkout leaks, no DB/Redis port bindings. PostgreSQL migration table, Redis marker and private file survived container recreation. Mailpit 1.35.1 started separately with --profile dev and returned HTTP 200 on loopback 8025. |
| T05, A04, A05 | [Playwright](../../e2e/preview.spec.ts) via npm run e2e | Eight passes across Chromium and WebKit at 320, 390, 768 and 1440 px. Both languages and system/light/dark checked for horizontal overflow with details expanded by keyboard. Logo loaded. |
| T04, T06, A05 | Trivy image --scanners vuln --severity HIGH,CRITICAL --exit-code 1 on local image exports | Zero high or critical findings on both application and web images. No Docker socket mount. |

## Known issues / blockers

No open Phase 00 blocker. GitHub intermittently returned HTTP 429 for the PHPStan archive. The locked Docker install succeeded on retry and now caches dependencies independently of source edits. The first Debian PHP scan reported 231 high and six critical findings. Replaced that base with official Alpine PHP and upgraded BusyBox packages in both runtime images after the initial Alpine scans. Trivy warned its EOL list lacked Alpine 3.25, but performed package and Composer scanning. Early Gitleaks results were confined to two generated, ignored local .env values. The checkout scan runs before credential generation.

The first failure simulation timed out resolving a stopped database. Bounded DNS attempts fixed it. Git Bash curl output redirection was replaced by an exact body and status assertion. Fixed the initial logo type error, Prettier indentation and Chromium HTTPS upgrade on a single-label Docker hostname by using the web container's loopback for Playwright.

## Implementation notes and decisions

- Started with [the official React starter](https://github.com/laravel/react-starter-kit/tree/f7ff694225c3bfc8de436ef1f9b5bc3cac3443ef). Kept the framework bootstrap, Inertia middleware pattern and React entry point. Removed auth, generated application migrations, dashboard, SSR, external fonts and optional features. The stripped starter layout has no route or account dependency. The supplied second PNG was copied byte-for-byte to public/finwise.png for the brand and favicon.
- Verified the [Laravel support matrix](https://laravel.com/docs/13.x/releases), [PHP releases](https://www.php.net/releases/), [Node LTS](https://nodejs.org/en/about/previous-releases), [PostgreSQL support](https://www.postgresql.org/support/versioning/), official Docker manifests, Packagist and npm metadata. Exact transitive resolutions are in composer.lock and package-lock.json. PHP 8.5.14, Composer 2.11.4, Laravel 13.49.0, Inertia Laravel 3.8.0, Predis 3.8.2, PostgreSQL 18.7, Redis 8.12.2, Nginx 1.30.9. Node 26.15.1 LTS and npm 11.21.3 build React 19.3.1, Inertia React 3.12.0, Tailwind 4.3.5 and Vite 8.4.6. TypeScript 6.0.3 satisfies typescript-eslint 8.77.0's <6.1 peer range. No platform or peer checks bypassed.
- [Dockerfile](../../Dockerfile), [Compose](../../compose.yaml) and the check script pin upstream SHA-256 digests. Verified local manifest digests for the final build were app `sha256:5fcdf9b061ed55fa3b4da3acb2232e7465e234189f6cc58b045bb2333f157918` and web `sha256:c46c8a6b473e3d72df800f5a54254c27c4d5b1f1900c236d825132f7da89efd0`. These are local evidence, not published release references.
- Redis owns sessions, queues and cache. No failed-job table or business jobs in this phase. Database initialization grants the dedicated application role schema use and creation. No financial schema or future API exists. See [setup](../../README.md), [manual handoff](../08-DEPLOYMENT-GUIDE.md) and [resource baseline](../15-RESOURCE-MANAGEMENT.md).

## Agent handover

- Changes cover app, bootstrap, config, routes, public, resources, storage placeholders, dependency manifests and locks, Docker/Compose, CI, tests, setup and tracking documents.
- Reproduce with `bash docker/check.sh` from a clean checkout. No production deployment, real data, user creation or release. Restore, HTTPS and live capacity verification remain pre-deployment gates.
- Stop here. Phase 01 requires a separate request.

## Completion history
- 2026-12-25T14:27:28Z — Started Phase 00 without prerequisites.
- 2026-12-25T14:48:26Z — All six tasks and five acceptance checks verified locally.
- 2026-12-26T15:00:08Z — Portainer follow-up in review. Docker Compose started the registry template with local images in a disposable project. All six services became healthy. Artisan migrate --force succeeded and /ready returned true before and after recreating the four application services. actionlint, ShellCheck and Bash syntax checks passed. A temporary local Git remote with simulated registry responses accepted two releases and retained the second when the third upload failed. Live Actions, GHCR and Umbrel verification remain pending. See [Portainer](../PORTAINER.md).
