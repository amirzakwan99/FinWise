---
phase: "03"
title: "Accounts and categories"
status: NOT_STARTED
dependencies: ["00", "01", "02"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 03 — Accounts and categories

## Objective and deliverable
Manage zero-balance accounts and categories. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P03-T01: Create accounts and categories with workspace-scoped constraints; currency and account nature immutable after financial activity
- [ ] P03-T02: Seed configurable MYR and ISO currency metadata; seed category templates per workspace
- [ ] P03-T03: Build account CRUD, archive, ordering, type labels and category hierarchy with cycle prevention
- [ ] P03-T04: Implement tags and account/category search; prevent destructive deletion of referenced records
- [ ] P03-T05: Show zero balance for new accounts; defer nonzero opening balance posting to Phase 04 explicitly
- [ ] P03-T06: Add policies, validation, pagination, mobile account cards and tests

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P03-A01: Assets, cash, e-wallet and liability account types supported
- [ ] P03-A02: No account requires ledger tables yet; nonzero opening balance unavailable until Phase 04
- [ ] P03-A03: Archived records remain readable; cross-workspace parent IDs rejected
- [ ] P03-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P03-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
