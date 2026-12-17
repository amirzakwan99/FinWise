# FinWise
AI-agent implementation specification package — no application code yet.

Self-hosted personal finance manager: Laravel + React, PostgreSQL, Redis, mobile-first PWA, MYR default. MVP phases 00–05. 25 phases, optional enhancements independently selectable after their listed prerequisites.

## Start here
1. Extract archive into an empty Git project directory (or merge documentation carefully into existing project).
2. Open folder in Codex, Claude Code, Cursor or another coding agent. Keep AGENTS.md at repository root.
3. Use this prompt: **Read AGENTS.md and PROGRESS.md. Implement Phase 00 only, verify all acceptance criteria, update progress and handover, then stop. Do not deploy to production.**
4. Review actual diffs and evidence. For next session request the next eligible phase or a specific phase with satisfied prerequisites.

## Documentation
- [Progress](PROGRESS.md), [changelog](CHANGELOG.md), [agent instructions](AGENTS.md)
- [Overview](docs/00-PROJECT-OVERVIEW.md), [stack](docs/01-TECH-STACK.md), [architecture](docs/02-SYSTEM-ARCHITECTURE.md), [database](docs/03-DATABASE-DESIGN.md)
- [Financial rules](docs/09-FINANCIAL-RULES.md), [security](docs/06-SECURITY-REQUIREMENTS.md), [deployment](docs/08-DEPLOYMENT-GUIDE.md), [resource limits](docs/15-RESOURCE-MANAGEMENT.md)
- [Dependency matrix](docs/14-DEPENDENCY-MATRIX.md), [phase directory](docs/phases/), [decisions](docs/decisions/README.md)

Application setup commands will be implemented and documented by Phase 00. Do not assume this documentation ZIP is a runnable application. Before using real financial data, complete security and restore gates. Default private access through Tailscale HTTPS; no cloud cost required. No live server measurements or implementation tests performed.
