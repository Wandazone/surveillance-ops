# Product Requirements — SRV Operation

## 1. Purpose
Provide a single operational system to track maintenance work, equipment replacement, assets, inventory movements, supervisor approvals, and performance KPIs with reliable auditability.

## 2. Users and roles
- **Admin**: manage system configuration, users/roles, master data, and operational access as granted.
- **Supervisor**: review/approve eligible requests, oversee work, and access Kanban.
- **SRV Engineer**: execute assigned work, update work orders, record replacement/inspection evidence, and access Kanban.
- **Inventory/Warehouse**: receive, store, reserve, issue, return, and disposition stock/equipment according to granted permissions.
- **Viewer/Reporter**: read-only access to permitted dashboards/reports.

These role names are a proposed baseline; reconcile with existing identity/role names before implementation. Do not grant broad access by default.

## 3. Modules
1. Dashboard
2. Work Orders (CM and, if required, PM)
3. Kanban Work Order
4. Equipment Replacement
5. Inventory
6. Assets
7. Approval
8. Reports
9. Administration/master data (needed to operate the modules)

## 4. Core user outcomes
- Find work orders by ID, status, priority, site/location, asset, assignee, and date.
- Record corrective work and replacement of failed equipment.
- Track old equipment separately from replacement stock.
- Require Supervisor approval at the configured control points.
- Preserve stock movements and asset history.
- See operational KPIs derived from authoritative records, not manually maintained totals.

## 5. UI direction
- Visual language: Notion-inspired clarity with enterprise operations structure.
- Themes: Light and Dark.
- Density: Balanced.
- Persistent navigation for primary modules, clear page titles, breadcrumbs where helpful, consistent tables/filters, restrained color, visible status labels, and predictable forms.
- Required screens: Dashboard, Work Orders, Kanban, Equipment Replacement, Inventory, Assets, Approval, Reports.
- Kanban navigation and API are restricted to Supervisor and SRV Engineer.
- Provide responsive behavior and accessible keyboard/focus states.

## 6. Non-functional requirements
- Server-side RBAC and object-level authorization.
- Transactional stock and approval operations.
- Immutable inventory ledger and audit trail.
- Pagination/filtering for lists; avoid loading unbounded records.
- Observability with structured logs, error tracking, health/readiness checks.
- Backups, tested restore process, migrations, and rollback plan.
- Time zone and date conventions must be explicit and consistent.
- No secrets in source control.
- Automated tests for critical business rules.

## 7. Acceptance summary
- A user without Kanban permission cannot access Kanban via URL/API, even if they know the route.
- A failed/replaced item cannot disappear from the asset/equipment history.
- Old equipment is received into damaged-goods holding before repair/disposal disposition.
- Every stock-affecting action produces a ledger transaction and is protected against duplicate submission.
- Approval decisions record actor, timestamp, decision, and optional rationale.
- KPI definitions are documented and can be reproduced from underlying records.
