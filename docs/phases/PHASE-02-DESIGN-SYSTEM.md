---
phase: "02"
title: "Responsive design system"
status: NOT_STARTED
dependencies: ["00", "01"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 02 — Responsive design system

## Objective and deliverable
Accessible navigation and reusable UI. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P02-T01: Build responsive app shell with desktop sidebar, mobile bottom navigation and More menu
- [ ] P02-T02: Create design tokens, light/dark/system theme, accessible forms, dialogs, tables and empty/error/loading states
- [ ] P02-T03: Provide locale dictionaries English/Malay, MYR formatting, date filters and privacy balance masking
- [ ] P02-T04: Create capability-based navigation registry; only implemented routes shown
- [ ] P02-T05: Build mobile quick-action pattern without linking unfinished features
- [ ] P02-T06: Add Playwright mobile/desktop and keyboard tests; optionally Storybook dev profile

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P02-A01: 320/390/768/1440px layouts work; 44px touch targets for primary controls
- [ ] P02-A02: Keyboard navigation, focus restoration and reduced motion work
- [ ] P02-A03: No missing route or unfinished module navigation; locale and theme persist
- [ ] P02-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P02-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
