---
phase: "21"
title: "Versioned API and integrations"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 21 — Versioned API and integrations

## Objective and deliverable
Secure external interfaces. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P21-T01: Implement /api/v1 endpoints for core resources with scoped Sanctum tokens and OpenAPI contract
- [ ] P21-T02: Add pagination, consistent errors, request IDs, rate limits and idempotency
- [ ] P21-T03: Implement optional signed outbound webhooks with timestamp, retries, replay protection and SSRF controls
- [ ] P21-T04: Design optional Pairwise adapter with external event IDs and explicit settlement mapping; no shared database
- [ ] P21-T05: Build token management and integration activity UI
- [ ] P21-T06: Test scope denial, replay, signature verification and duplicate settlement

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P21-A01: Core application works with integration disabled; Pairwise optional and separately deployed
- [ ] P21-A02: No duplicate settlement expense; ambiguous event requires review
- [ ] P21-A03: Webhook target blocks private/link-local addresses unless explicitly trusted admin policy
- [ ] P21-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P21-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
