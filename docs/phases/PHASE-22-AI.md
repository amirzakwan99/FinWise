---
phase: "22"
title: "Optional AI assistant and OCR"
status: NOT_STARTED
dependencies: ["00", "01", "02", "03", "04"]
future_dependencies: []
progress_percentage: 0
last_updated: null
completed_at: null
---
# Phase 22 — Optional AI assistant and OCR

## Objective and deliverable
Opt-in suggestions, not autonomous accounting. This phase must run against only its completed prerequisites; unrelated earlier optional modules may be absent.

## Scope and implementation checklist
- [ ] P22-T01: Define provider interface for optional local Ollama or external compatible API; disabled default
- [ ] P22-T02: Implement explicit consent, redacted data selection, timeouts and request budgets
- [ ] P22-T03: Build read-only spending summaries, category suggestions and receipt OCR review
- [ ] P22-T04: Treat imported text as untrusted; no agent tool access to secrets or ledger writes
- [ ] P22-T05: Provide confirmation workflow for suggestions through normal validated UI; retain minimal logs
- [ ] P22-T06: Test provider outage, prompt injection, privacy settings and output validation

## Out of scope
Any functionality assigned to another phase; mandatory future tables, routes, providers or packages. Do not create placeholder financial records or mark unimplemented capabilities available.

## Implementation contracts
Follow [architecture](../02-SYSTEM-ARCHITECTURE.md), [database design](../03-DATABASE-DESIGN.md), [financial rules](../09-FINANCIAL-RULES.md), [security](../06-SECURITY-REQUIREMENTS.md), [UI](../05-UI-UX-GUIDELINES.md), [resource limits](../15-RESOURCE-MANAGEMENT.md) and [API standards](../10-API-STANDARDS.md). Add only phase-specific schema and indexes, scoped policies and validated server actions; mobile UI where applicable. Use core services rather than duplicating monetary rules. If optional providers are present, integration must be capability-gated. Document exact implementation choices and migration paths in handover.

## Acceptance criteria / test cases
- [ ] P22-A01: AI disabled or unavailable does not affect core
- [ ] P22-A02: No financial record changed without explicit user confirmation
- [ ] P22-A03: External processing opt-in; no credentials or raw statements sent by default
- [ ] P22-A04: Fresh/upgrade smoke and relevant regression suite pass with future and unrelated optional modules absent or disabled; applicable security and responsive checks pass.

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
- Next action: verify prerequisites and start P22-T01.
- Risks / outstanding tests: all pending.

## Completion history
No entries.
