---
phase: "23"
title: "Infrastructure and observability"
status: NOT_STARTED
dependencies: ["00"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 23 — Infrastructure and observability

## Objective and deliverable
Measured, maintainable deployment. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P23-T01: Add image publishing, immutable tags, manual protected deployment and migration compatibility checks
- [ ] P23-T02: Implement backup automation with pg_dump, attachment backup, encrypted independent copy and isolated restore drill
- [ ] P23-T03: Add resource metrics and structured redacted logs; optional Prometheus/Grafana/Loki/Alloy profiles
- [ ] P23-T04: Configure health alerts via existing Uptime Kuma and optional Pulse; document resource measurements
- [ ] P23-T05: Implement vulnerability scanning, SBOM and rollback runbook; no automatic destructive rollback
- [ ] P23-T06: Test clean deploy, container restart, backup restore and optional service absence

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P23-A01: Core runs without observability profiles; no unrestricted Docker socket in app
- [ ] P23-A02: Restore proves database and attachment consistency
- [ ] P23-A03: Measured memory under representative workload documented; deployment requires user authorization
- [ ] P23-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P23-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
