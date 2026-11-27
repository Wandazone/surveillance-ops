# UI Design System — Notion + Enterprise

The canonical, complete UI design system is [`../02-DESIGN-SYSTEM.md`](../02-DESIGN-SYSTEM.md). This blueprint copy records the product direction and module-specific screen behavior below; keep it aligned with the canonical document.

## Design principles
- Calm, clear, content-first surfaces inspired by Notion; stronger information hierarchy and operational affordances for enterprise work.
- Balanced density: enough rows and metadata for operations without making forms cramped.
- Light and Dark modes with semantic tokens; do not hardcode theme-specific colors throughout components.
- Consistent layout, navigation, page title, primary action, filters, tables, empty states, and error states.

## Navigation
- Dashboard
- Work Orders
- Kanban (only Supervisor and SRV Engineer)
- Equipment Replacement
- Inventory
- Assets
- Approval
- Reports
- Administration (permission-gated)

## Components
- App shell: collapsible sidebar, top bar, user menu, theme toggle.
- Page header: title, short context, breadcrumbs if useful, primary action.
- Table/list: search, filters, sort, pagination, bulk actions only when safe.
- Status badge: consistent label and semantic color; never use color alone to communicate status.
- Form: grouped fields, inline validation, clear required markers, save/cancel actions.
- Timeline/activity panel: actor, action, timestamp, concise details.
- Confirmation dialog: destructive or irreversible action only; explain consequence.
- Kanban card: work-order ID, summary, priority, asset/site, assignee, age/SLA indicator where configured.
- Evidence upload: allowed file types, size limits, progress, failure state, access controls.
- KPI card: metric, value, trend/comparison period, definition tooltip or link.

## Accessibility and responsive behavior
- Keyboard-operable navigation, tables, dialogs, filters, and Kanban alternatives.
- Visible focus states and semantic headings/labels.
- Adequate contrast in both themes; do not rely on color alone.
- On small screens, prioritize core actions and allow tables to become stacked rows or horizontally scrollable.
- Respect reduced motion.

## Theme token categories
Define semantic tokens for `background`, `surface`, `surface-muted`, `text-primary`, `text-secondary`, `border`, `accent`, `success`, `warning`, `danger`, `info`, `focus-ring`, and status colors. Verify contrast; use the project's established styling system.

## Required screen behavior
- Dashboard: role-aware KPI summary and recent activity.
- Work Orders: searchable list, detail, transition history, assignment, CM workflow.
- Kanban: only Supervisor/SRV Engineer; status columns map to canonical status model.
- Equipment Replacement: stepper/timeline, old/new equipment identity, approval state, stock state, damaged receipt, inspection, disposition.
- Inventory: balances and immutable ledger; filters by item, warehouse, movement type, date, reference.
- Assets: asset details, lifecycle history, replacement relationships.
- Approval: pending queue, decision detail, rationale, audit trail.
- Reports: KPI definitions, date range, site/asset filters, export permission.
