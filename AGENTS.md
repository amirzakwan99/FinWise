# FinWise — mandatory AI agent instructions
Read [README](README.md), [PROGRESS](PROGRESS.md), [workflow](docs/11-AGENT-WORKFLOW.md), [dependency matrix](docs/14-DEPENDENCY-MATRIX.md), [financial rules](docs/09-FINANCIAL-RULES.md), [security](docs/06-SECURITY-REQUIREMENTS.md), [resource management](docs/15-RESOURCE-MANAGEMENT.md) and the requested phase before coding. Other specs are linked from the phase. Follow actual repository conventions and compatible official documentation.

- Implement only requested phase; default to lowest eligible unfinished phase. No future dependency, no future implementation without approval. Keep completed phases runnable. No destructive operations, production deployment, secret exposure or changes to unrelated services without explicit authorization.
- Verify prerequisites against source and tests. Preserve uncommitted user changes. Update phase metadata and checkboxes with actual evidence, PROGRESS.md and CHANGELOG.md. Stop at phase boundary. If blocked, document exact blocker and next step. Never fabricate test results or mark incomplete work completed.
- Financial invariants are non-negotiable: integer minor units, atomic balanced immutable ledger, scoped authorization, idempotency, reversal corrections, no floating point. Follow privacy and resource budgets. No paid mandatory dependencies. No banking credentials. Use fake test data only.
- Use PHP 8.5/Laravel 13/React 19 baseline, verify latest compatible stable versions at implementation. PostgreSQL 18 dedicated. Windows/WSL2 development, Umbrel/Portainer production. Optional services disabled by default. No unrestricted Docker socket.
- If instructions conflict, user-approved scope and safety/financial invariants take precedence. Record unresolved conflicts instead of guessing; use ADR for material changes. Do not overwrite this file with generated Laravel Boost guidance; merge compatible guidance.

Completion requires [definition of done](docs/12-DEFINITION-OF-DONE.md).
