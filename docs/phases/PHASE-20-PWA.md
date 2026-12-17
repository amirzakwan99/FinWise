---
phase: "20"
title: "Installable PWA enhancement"
status: NOT_STARTED
dependencies: ["00", "01", "02"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 20 — Installable PWA enhancement

## Objective and deliverable
Installable mobile app with safe offline fallback. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P20-T01: Create manifest, icons, standalone display, safe area and install instructions for Android/iOS
- [ ] P20-T02: Implement service worker with versioned static asset cache and offline public fallback
- [ ] P20-T03: Exclude authenticated HTML, API responses, attachments and finance data from cache; purge on logout
- [ ] P20-T04: Implement update prompt and online recovery; no offline writes or background financial sync
- [ ] P20-T05: Test installation, offline fallback and logout cache behavior
- [ ] P20-T06: Document HTTPS/Tailscale origin requirements and iOS limitations

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P20-A01: Installed app opens correctly on supported mobile browsers
- [ ] P20-A02: Offline screen reveals no financial records; logout clears sensitive state
- [ ] P20-A03: Core site usable with service worker unavailable
- [ ] P20-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P20-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
