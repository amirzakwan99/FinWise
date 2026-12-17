---
phase: "18"
title: "Notification system"
status: NOT_STARTED
dependencies: ["00", "01"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 18 — Notification system

## Objective and deliverable
Configurable alerts. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P18-T01: Create notification preferences and durable event delivery records
- [ ] P18-T02: Implement in-app inbox and read/unread state, email and optional Telegram channels
- [ ] P18-T03: Provide generic publisher contract and optional module event subscriptions; no hard reference to future modules
- [ ] P18-T04: Implement deduplication, retry/backoff, quiet hours and redacted message content
- [ ] P18-T05: Add polling by default; optional Reverb/Echo only if measured justified
- [ ] P18-T06: Test delivery failure, missing credentials, preference opt-out and ownership

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P18-A01: In-app notifications work without email/Telegram/Reverb
- [ ] P18-A02: Duplicate event does not send duplicate notification
- [ ] P18-A03: No sensitive balances in external notifications by default
- [ ] P18-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P18-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
