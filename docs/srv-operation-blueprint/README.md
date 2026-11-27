# SRV Operation — Documentation Index

## Active sources of truth

| Purpose | Canonical document | Authority |
|---|---|---|
| Product scope and consolidated requirements | [`../MASTER-SPECIFICATION.md`](../MASTER-SPECIFICATION.md) | Master requirements; status statements must be checked against code. |
| Department ownership and independent workflows | [`../12-DECISIONS.md`](../12-DECISIONS.md#adr-008-department-ownership-and-independent-workflows) | Approved direction from 2026-10-30. |
| Role, department, team, and record scopes | [`RBAC-MATRIX.md`](RBAC-MATRIX.md) | Target authorization model; not a claim of complete implementation. |
| Incident and cross-domain processing rules | [`WORKFLOWS.md`](WORKFLOWS.md) | Target workflow behavior and identified policy gaps. |
| KPI formulas and dashboard requirements | [`KPI-REPORTING.md`](KPI-REPORTING.md) | Definitions and reporting requirements; targets remain open. |
| UI visual and interaction rules | [`../02-DESIGN-SYSTEM.md`](../02-DESIGN-SYSTEM.md) | Canonical design system for all product modules. |
| Unresolved business policy | [`OPEN-DECISIONS.md`](OPEN-DECISIONS.md) | Decisions that require owner input. |
| Phase acceptance scenarios | [`ACCEPTANCE-TESTS.md`](ACCEPTANCE-TESTS.md) | Verification criteria; passing is not implied. |
| Proposed implementation task plan | [`../change-requests/CR-2026-003.md`](../change-requests/CR-2026-003.md) | Gated work plan; implementation has not started or been approved by this document. |

## Superseded and historical material

- The role taxonomy and sequential, blocking workflow assumptions in the master specification's earlier sections are superseded by ADR-008 where they conflict. Preserve those passages as implementation/history context until the implementation is migrated; do not use them as current authorization or workflow guidance.
- [`../archive/legacy/PRD-blueprint-baseline-2026-10-27.md`](../archive/legacy/PRD-blueprint-baseline-2026-10-27.md) and [`../archive/legacy/01-PRD-inventory-baseline.md`](../archive/legacy/01-PRD-inventory-baseline.md) are historical baselines, not active requirements.
- Audit reports under [`../audit/`](../audit/) document repository state at their stated audit dates. They are snapshots and may be stale; verify every implementation claim against current code.

## Implementation status rule

This documentation separates approved target behavior from present code. Words such as “implemented”, “active”, and “confirmed” apply only where supported by current code and tests. This package is not itself evidence that a workflow is fully implemented.

---

# Historical Antigravity Vibe Coding Kit Notes

> The material below is retained as historical project context. Where it conflicts with the active documents above or ADR-008, follow ADR-008. In particular, the old role taxonomy, linear implementation order, and “automatic” cross-module workflow examples are not current architecture decisions.

This package is the implementation brief and project context for SRV Operation. The application repository already contains working code and a running stack. **Inspect first; preserve what works.** Do not silently invent business rules; use `OPEN-DECISIONS.md` when a decision is missing.

## Recommended use in Antigravity
1. Open the existing SRV Operation repository.
2. Verify the installed Archify extension/plugin and review its actual description, permissions, and documented capabilities. Treat it as an Antigravity development aid, not an application runtime dependency.
3. Copy this kit into the repository under `docs/srv-operation-blueprint/` (or keep it in a planning folder).
4. Ask the coding agent to inspect the existing framework, database, authentication, conventions, migrations, tests, and deployment setup before proposing changes.
5. Run baseline tests/build and record current behavior before editing.
6. For current requirements, start with `../MASTER-SPECIFICATION.md` and this index; consult the active supporting documents listed above.
7. Implement incrementally; review diffs and run targeted tests after every milestone.

## Updated implementation order
1. **Reconnaissance and baseline:** map repository structure, stack, modules, routes, data model, auth/RBAC, test/build commands, deployment, and existing known issues. Do not refactor during discovery.
2. **Archify setup:** verify what the installed extension actually supports. Use it only for verified repository/documentation/diagram workflows; do not assume APIs, code access, or automatic integration.
3. **Gap analysis:** compare current implementation against `../MASTER-SPECIFICATION.md`, `WORKFLOWS.md`, and `RBAC-MATRIX.md`; create a prioritized gap list and decision log.
4. **Protect the foundation:** add or repair tests for existing critical paths; establish migrations and environment conventions without replacing the stack.
5. **Close critical security gaps:** server-side RBAC, object-level permissions, audit history, secrets handling, and direct-route/API permission tests.
6. **Implement missing workflow slices:** CM Work Orders, approvals, replacement, damaged-goods receipt/inspection/disposition, and inventory ledger, fitting existing architecture.
7. **Kanban and UI consistency:** preserve Notion + Enterprise visual direction, Light/Dark themes, Balanced density, and restricted Kanban access.
8. **Assets, KPI/reporting, and exports:** use authoritative domain records and documented formulas.
9. **Release readiness:** automated tests, dependency/security review, backup restore, staging deployment, rollback plan, and runbook.

## Important
- Never trust client-side role checks alone. Enforce authorization in backend/API.
- Never update stock balances without a corresponding immutable ledger transaction.
- Never hard-delete operational records; use status/soft-delete where appropriate and retain audit history.
- Treat replacement, approval, and stock operations as transactional and idempotent.
- Do not add a new framework, database, auth provider, or runtime dependency without a documented reason and explicit approval.
- Archify is an Antigravity extension/plugin. Do not add Archify runtime environment variables or application dependencies unless its actual documentation proves they are required.
