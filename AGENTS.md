# Coding Agent Instructions — SRV Operation

## Mission
Improve the existing SRV Operation repository into a secure, auditable operations application for maintenance work, equipment replacement, asset tracking, inventory, approvals, and reporting.

## First rule: inspect before editing
- The repository already has working code and a running stack. Do not treat this as a greenfield rebuild.
- Preserve existing architecture and working behavior unless there is concrete evidence that a change is necessary. Do not replace the stack just because another stack is preferred.
- Run baseline tests/build where safe and record current failures separately from newly introduced failures.

## Archify extension/plugin
- Verify the installed Archify extension's actual name, publisher, permissions, version, and official/help documentation in Antigravity.
- Treat Archify as a development-time extension, not as an application runtime service.
- Use only capabilities that are actually documented and available (for example, architecture documentation or diagram workflows if verified).
- Do not invent endpoints, environment variables, APIs, automatic repository access, or integration features.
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

---

<laravel-guidelines>
## Foundational Context
This application is a Laravel application running on PHP 8.3. Always use APIs that match the installed major version of each package.

## Conventions
- Follow all existing code conventions used in this application.
- When creating or editing a file, check sibling files for structure, approach, and naming.
- Descriptive names for variables and methods.
- Check for existing components to reuse before writing new ones.

## Artisan & Database
- Run Artisan commands directly via the command line (`php artisan [command]`).
- Run database migrations via `php artisan migrate`.
- Use Eloquent models, factories, and seeders.

## Code Style & Testing
- Format PHP code with `vendor/bin/pint --dirty --format agent`.
- Test runner is PHPUnit: `php artisan test` or `vendor/bin/phpunit`.
- Write meaningful Feature tests for role boundaries, transitions, and business rules.
</laravel-guidelines>

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, code comments, or a pixel clone from a reference, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, UI, copy, or code comments: `antislop`: `.agents/skills/antislop/SKILL.md`
Before starting UI, web, copy, or code comment work, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice. For a task with no UI, copy, interface, or comment surface, do not load or apply antislop and do not ask the mode question.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->
