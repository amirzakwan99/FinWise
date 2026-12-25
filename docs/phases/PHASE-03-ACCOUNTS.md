---
phase: "03"
title: "Accounts and categories"
status: COMPLETED
dependencies: ["00", "01", "02"]
future_dependencies: []
progress_percentage: 100
last_updated: 2026-12-25T15:48:43Z
completed_at: 2026-12-25T15:48:43Z
---
# Phase 03 — Accounts and categories

## Objective and deliverable
Manage zero-balance accounts and categories. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [x] P03-T01: Create accounts and categories with workspace-scoped constraints; currency and account nature immutable after financial activity
- [x] P03-T02: Seed configurable MYR and ISO currency metadata; seed category templates per workspace
- [x] P03-T03: Build account CRUD, archive, ordering, type labels and category hierarchy with cycle prevention
- [x] P03-T04: Implement tags and account/category search; prevent destructive deletion of referenced records
- [x] P03-T05: Show zero balance for new accounts; defer nonzero opening balance posting to Phase 04 explicitly
- [x] P03-T06: Add policies, validation, pagination, mobile account cards and tests

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [x] P03-A01: Assets, cash, e-wallet and liability account types supported
- [x] P03-A02: No account requires ledger tables yet; nonzero opening balance unavailable until Phase 04
- [x] P03-A03: Archived records remain readable; cross-workspace parent IDs rejected
- [x] P03-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

## Completion gate
Apply [definition of done](../12-DEFINITION-OF-DONE.md). Progress = verified implementation tasks / 6 × 100, rounded down; COMPLETED additionally requires all acceptance checks and evidence. A 100% task count alone is not completion.

## Test evidence
| Date UTC | Check ID / command | Environment | Result / evidence |
|---|---|---|---|
| 2026-12-25 | All P03 tasks and acceptance checks via bash docker/check.sh | Isolated Docker Desktop, PostgreSQL, Redis, Chromium and WebKit | Exit 0, 17 backend, 5 frontend, 12 browser [output](PHASE-03-results.txt) |

## Known issues / blockers
None outstanding.

## Implementation notes and decisions
Added scoped accounts, category trees, tags, ordering, archived history and searchable mobile cards. Migration 000002 adds six currencies, audit subject IDs and category templates for existing and new workspaces. No ledger dependency.

## Agent handover
See Domain/Catalog, CatalogRequest, CatalogController, routes, catalog.tsx and CatalogTest. WorkspacePolicy and scoped writes protect records. Delete archives. Balances are zero until Phase 04. Rebuild from source using README steps and retain existing keys and volumes. Only synthetic local data tested. Next eligible phase is 04.

## Completion history
2026-12-25T15:43:43Z Started Phase 03 after reviewing prerequisites.

2026-12-25T15:48:43Z Verified and completed Phase 03.
