# 19 — UI Generator Guide

Use this document when working with Stitch, Figma AI, v0, Lovable, or another UI generator.

## Important Principle

Do not paste the entire PRD every time.

Use:

`PRD -> UI Brief -> Baseline Screens -> Approved Design System -> Per-Screen Generation`

The PRD remains the product source of truth.

The UI generator receives only the context needed to design the target screen.

---

## Recommended UI Generation Workflow

```text
PRD
 ↓
UI Brief
 ↓ 
Generate DSH-001 Dashboard
 ↓
Generate INV-001 Item List
 ↓
Generate INV-003 Item Detail
 ↓
Generate STO-002 Stock Out
 ↓
Approve Visual Baseline
 ↓
Update Design System
 ↓
Generate Remaining Screens
```

Do not generate the entire application at once.

The first four baseline screens should be reviewed before continuing.

---

## Master UI Brief

Use the following as the initial prompt:

```text
Design a professional web-based Inventory & Stock Control System for internal enterprise use.

Purpose:
- manage stock items and consumable parts
- stock in / stock out
- serialized equipment
- item allocation by location, department, user and project
- damaged items
- repair and replacement
- stock opname
- stock adjustment
- low-stock monitoring
- reorder recommendations
- reporting and audit history

Primary users:
- Warehouse
- Engineer
- Technician
- Supervisor
- Administrator
- Management

Design direction:
- clean
- modern
- professional
- enterprise
- operational
- data-focused
- compact
- desktop-first
- tablet-friendly

Avoid:
- excessive gradients
- decorative illustrations
- oversized cards
- consumer-app styling
- excessive empty space
- unnecessary animations

Application shell:
- collapsible left sidebar
- top header
- breadcrumb
- page title
- primary action on top right

Navigation:
Dashboard

Inventory
- Items
- Categories
- Brands
- Units

Warehouse
- Warehouses
- Storage Locations

Transactions
- Stock In
- Stock Out
- Stock Transfer
- Stock Adjustment
- Stock Opname

Requests
Allocations
Damaged Items
Suppliers
Reports

Administration
- Users
- Roles & Permissions
- Audit Logs

Use consistent reusable components:
- summary cards
- filter bars
- data tables
- form sections
- status badges
- tabs
- timelines
- confirmation dialogs

Use realistic inventory data.
Do not invent new modules or business workflows.
```

---

## Baseline Screen 1 — Dashboard

Prompt:

```text
Create screen DSH-001 Dashboard.

Maintain the enterprise Inventory & Stock Control context.

Show compact summary cards:
- Total SKU
- Total Inventory Value
- Low Stock
- Out of Stock
- Damaged Items
- Pending Requests

Charts:
- Monthly Stock In vs Stock Out
- Monthly Consumption
- Top Consumable Items
- Inventory Value by Category

Tables:
1. Recent Transactions
2. Low Stock Items

Recent Transactions columns:
- Transaction Number
- Type
- Date
- Item
- Quantity
- User
- Status

Low Stock columns:
- Item Code
- Item
- Current Stock
- Minimum Stock
- Recommended Order
- Status

Keep it operational and compact.
This screen will become one of the visual baselines for the whole application.
```

---

## Baseline Screen 2 — Item List

Prompt:

```text
Create screen INV-001 Item List.

Use exactly the same:
- AppShell
- sidebar
- typography
- spacing
- card style
- table style
as DSH-001.

Header:
Inventory Items

Primary action:
+ Add Item

Filters:
- Search
- Category
- Item Type
- Stock Status
- Warehouse

Secondary action:
Export

Columns:
- Item Code
- Item Name
- Specification
- Category
- Type
- Current Stock
- Minimum Stock
- Unit
- Storage Location
- Status
- Actions

The table should be compact and optimized for operational use.
```

---

## Baseline Screen 3 — Item Detail

Prompt:

```text
Create screen INV-003 Item Detail.

Maintain exactly the same design system as DSH-001 and INV-001.

Show:
- Item Code
- Name
- Category
- Brand
- Model
- Specification
- Unit

Inventory summary:
- Current Stock
- Minimum Stock
- Maximum Stock
- Safety Stock
- Reorder Point

Tabs:
- Overview
- Stock Movement
- Usage History
- Allocation
- Serial Numbers
- Damage History
- Purchase History
- Attachments

Do not introduce new business fields outside the documented system.
```

---

## Baseline Screen 4 — Stock Out

Prompt:

```text
Create screen STO-002 Stock Out Create.

Maintain exactly the same AppShell and design system as the previously approved baseline screens.

Purpose:
Allow warehouse staff to issue consumable parts or serialized equipment.

Breadcrumb:
Transactions / Stock Out / Create

Transaction Information:
- Transaction Number
- Transaction Date
- Requester
- Department
- Location
- Project
- Work Order
- Purpose

Items table:
- Item
- Specification
- Available Stock
- Issue Quantity
- Unit
- Allocation
- Action

Include:
+ Add Item

If issue quantity exceeds available stock, display a clear validation state.

Allocation may reference:
- Location
- Department
- User
- Project

Additional sections:
- Attachments
- Notes

Actions:
- Cancel
- Save Draft
- Issue Items

Primary action:
Issue Items

Do not redesign the sidebar.
Do not add new menu items.
Do not alter backend workflow concepts.
```

---

## Per-Screen Prompt Template

```text
Create/revise screen [SCREEN-ID] [SCREEN NAME].

Read the existing approved design baseline.

Keep unchanged:
- AppShell
- sidebar
- typography
- spacing
- component language
- badge language
- table density

Purpose:
[screen purpose]

Required data:
[list]

Required actions:
[list]

Reference:
[UI-REF-ID or file]

Use reference only for:
- layout
- spacing
- hierarchy
- component appearance

Do not copy:
- branding
- unrelated menu
- sample content
- unsupported actions

Do not invent new business rules or statuses.
```

---

## UI-Only Revision Prompt

```text
Revise UI only for [SCREEN-ID].

Follow:
- docs/02-DESIGN-SYSTEM.md
- docs/03-UI-SCREEN-MAP.md
- docs/18-UI-REFERENCE.md

Reference:
[reference file / UI-REF-ID]

Do not change:
- database
- controller behavior
- service logic
- validation
- permission
- stock calculation
- transaction lifecycle

Only modify:
- layout
- component composition
- responsive behavior
- visual styling

If backend change is required, report it instead of silently changing it.
```

---

## After UI Approval

Once baseline screens are approved:

1. Save screenshots/files under `/references/ui`.
2. Assign UI-REF IDs.
3. Update `18-UI-REFERENCE.md`.
4. Update `02-DESIGN-SYSTEM.md` with final patterns.
5. Use those references for all subsequent screens.
