---
phase: "00"
title: "Project foundation"
status: NOT_STARTED
dependencies: []
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 00 — Project foundation

## Objective and deliverable
Bootable empty application with health checks. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P00-T01: Bootstrap official Laravel React starter kit; verify PHP/Composer/Node compatibility and commit lockfiles
- [ ] P00-T02: Build multi-stage PHP-FPM/Nginx images, Compose PostgreSQL and Redis, worker and scheduler; private networks and persistent volumes
- [ ] P00-T03: Create safe .env.example, health/readiness endpoints, development Mailpit profile and Windows/WSL2 instructions
- [ ] P00-T04: Establish CI formatting, type checking, static analysis, backend/frontend smoke tests, dependency and secret scans
- [ ] P00-T05: Create responsive public landing page, theme tokens, and empty authenticated shell only if starter kit supplies it
- [ ] P00-T06: Document setup, resource baseline and manual deployment; run fresh install from clean checkout

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P00-A01: Fresh database boots without any future tables; health returns 200 only when required dependencies are ready
- [ ] P00-A02: CI runs against PostgreSQL, not SQLite; production image has no dev tools or Node runtime
- [ ] P00-A03: No secrets or published database ports; restart preserves data
- [ ] P00-A04: 320px viewport has no page overflow
- [ ] P00-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| — | — | — | Not run |

## Known issues / blockers
None recorded; implementation not started.

## Implementation notes and decisions
None recorded.

## Agent handover
- Last verified state: not started.
- Changed files: none.
- Next action: verify prerequisites and start P00-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
