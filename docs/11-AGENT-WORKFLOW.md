# Agent workflow
1. Read AGENTS.md, PROGRESS.md, financial/security rules and target phase plus prerequisite status. Inspect git status and existing implementation; preserve user changes.
2. Select requested phase or lowest eligible not-started phase. Verify actual prerequisite tests and artifacts, not just status. If blocked, document why and stop; do not implement later phases to unblock.
3. Set phase IN_PROGRESS, update index, record start and scope. Work in small reviewable changes. Only current phase migrations/routes/packages; optional contracts only where needed now.
4. Run acceptance checks and regression tests in isolated environment. Record evidence including failures. Fix current scope or mark BLOCKED/IN_REVIEW. Do not fake results or deploy without authorization.
5. Update checkbox IDs only for verified tasks, derive percentage from mandatory checks, sync PROGRESS.md, append CHANGELOG and handover. Record files changed, commands, decisions, risks and next action. Stop at phase boundary unless explicitly authorized.

Phase file is canonical for task status; PROGRESS is derived index. On mismatch inspect evidence and reconcile conservatively. Never reset progress wholesale. Use ISO UTC timestamps, actual commit SHA if available. Do not claim git commit unless made with permission. Update ADR for deviations and dependency matrix if approved; future dependencies prohibited.
