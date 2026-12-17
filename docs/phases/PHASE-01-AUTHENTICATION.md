---
phase: "01"
title: "Authentication and workspaces"
status: NOT_STARTED
dependencies: ["00"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 01 — Authentication and workspaces

## Objective and deliverable
Secure private workspace. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P01-T01: Configure Fortify session login, registration policy, password reset, email verification and TOTP/recovery codes
- [ ] P01-T02: Create workspaces, memberships and preferences; automatically provision personal workspace in transaction
- [ ] P01-T03: Implement workspace context middleware and authorization policies; never trust client workspace IDs
- [ ] P01-T04: Provide profile, locale, timezone, session revocation and password change screens
- [ ] P01-T05: Implement invitation-free initial owner bootstrap and registration disabled by default in production; document recovery
- [ ] P01-T06: Test cross-workspace access, CSRF, throttling, session rotation and reset token expiry

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P01-A01: Two users cannot read or modify each other’s records even with guessed UUIDs
- [ ] P01-A02: Login rotates session; logout revokes session; recovery codes single-use
- [ ] P01-A03: Personal workspace works without household phase; unavailable mail has documented admin recovery
- [ ] P01-A04: No banking credentials collected
- [ ] P01-A05: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P01-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
