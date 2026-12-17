---
phase: "19"
title: "Household finance"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 19 — Household finance

## Objective and deliverable
Shared workspace collaboration. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P19-T01: Extend existing membership model with owner/admin/member/viewer permissions
- [ ] P19-T02: Implement expiring single-use invitations and revocation; prevent last-owner removal
- [ ] P19-T03: Provide workspace switching and audit membership changes
- [ ] P19-T04: Apply permission matrix to all enabled modules and exports; personal data remains separate
- [ ] P19-T05: Build member settings and shared accounts screens; optional module policies registered explicitly
- [ ] P19-T06: Test role escalation, revoked sessions/context and concurrent membership changes

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P19-A01: Viewer cannot mutate; member cannot manage ownership
- [ ] P19-A02: Personal workspace never implicitly shared
- [ ] P19-A03: Works with only core modules; no household tables required earlier beyond memberships
- [ ] P19-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P19-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
