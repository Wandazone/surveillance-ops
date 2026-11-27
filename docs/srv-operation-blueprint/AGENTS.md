# Coding Agent Instructions — SRV Operation

## Mission
Improve the existing SRV Operation repository into a secure, auditable operations application for maintenance work, equipment replacement, asset tracking, inventory, approvals, and reporting.

## First rule: inspect before editing
- The repository already has working code and a running stack. Do not treat this as a greenfield rebuild.
- Inspect project structure, package/dependency manifests, framework/runtime versions, database/schema/migrations, auth/session model, routes, component conventions, tests, build/lint commands, CI, and deployment configuration.
- Run baseline tests/build where safe and record current failures separately from newly introduced failures.
- Summarize the existing architecture and identify gaps before substantial edits.
- Preserve existing architecture and working behavior unless there is concrete evidence that a change is necessary. Do not replace the stack just because another stack is preferred.

## Archify extension/plugin
- Verify the installed Archify extension's actual name, publisher, permissions, version, and official/help documentation in Antigravity.
- Treat Archify as a development-time extension, not as an application runtime service.
- Use only capabilities that are actually documented and available (for example, architecture documentation or diagram workflows if verified).
- Do not invent endpoints, environment variables, APIs, automatic repository access, or integration features.
- Do not expose secrets, customer data, production logs, or sensitive infrastructure details to the extension without explicit approval.
- Keep source-of-truth requirements, diagrams, migrations, and tests in version control. Review generated outputs and test them.
- If its purpose or capabilities remain unclear, continue without depending on it and record the uncertainty in `OPEN-DECISIONS.md`.

## Required behavior
- Use small, reviewable increments. For each increment: explain scope, implement, inspect diff, run targeted tests/build/lint, and report files changed and remaining risks.
- Before implementation, convert ambiguous requirements into entries in `OPEN-DECISIONS.md`. Use safe defaults only when reversible and clearly marked.
- Keep domain logic out of UI components. Put state transitions and authorization in a service/domain layer consistent with the existing architecture.
- Use database transactions for approval decisions, replacement completion, inventory issues/returns, and asset state changes.
- Add tests for role boundaries, invalid state transitions, duplicate requests, concurrent stock changes, and audit events.
- Validate input server-side; use parameterized queries/ORM safely; encode output; protect against CSRF where relevant; rate-limit authentication and sensitive endpoints.
- Do not log passwords, tokens, session secrets, sensitive attachment contents, or unnecessary personal data.
- Use migrations, not manual-only schema changes. Never run destructive production migrations without explicit approval and backup/rollback plan.
- Keep secrets in environment/secret manager; `.env.example` contains placeholders only.
- Do not claim an integration works until configured and verified with evidence.

## Product baseline
- UI direction: Notion-inspired + enterprise operations; Light and Dark themes; Balanced density.
- Modules: Dashboard, Work Orders, Kanban, Equipment Replacement, Inventory, Assets, Approval, Reports.
- Kanban is accessible only to Supervisor and SRV Engineer. Enforce in navigation and backend.
- Equipment replacement covers switches, adapters, cameras, and other equipment types.
- Replaced/failed old equipment must be received into a damaged-goods warehouse/area and inspected before repair or disposal.
- Integrate replacement with corrective-maintenance work order (CM), Supervisor approval, asset tracking, inventory ledger, and KPIs.
- Maintain immutable audit/activity records for meaningful business actions.

## Definition of done
- Requirements and role access map to automated tests.
- Migrations are reproducible from a clean database using the existing stack.
- No secrets or real customer data are committed.
- Empty/loading/error/permission-denied states exist for key screens.
- Accessibility: keyboard navigation, visible focus, semantic labels, sufficient contrast.
- Security checklist and deployment runbook are updated.
- All unresolved assumptions are documented.
