# 18 — UI Reference Guide

This document controls how external UI references are used in the Inventory & Stock Control project.

## Purpose

UI references may come from:
- Stitch
- Figma
- screenshots
- admin templates
- Dribbble/Behance references
- existing internal applications
- generated HTML prototypes

They are visual guidance, not business specifications.

## Folder Structure

```text
references/
└── ui/
    ├── dashboard/
    ├── inventory/
    ├── transactions/
    ├── allocation/
    ├── damage/
    ├── reports/
    └── components/
```

Suggested files:

```text
references/ui/dashboard/dashboard-reference.png
references/ui/inventory/item-list.png
references/ui/inventory/item-detail.png
references/ui/transactions/stock-out.png
references/ui/components/sidebar.png
references/ui/components/table.png
references/ui/components/form.png
```

## Reference IDs

Assign an ID to each approved reference.

Example:

- `UI-REF-001` Application Shell / Sidebar
- `UI-REF-002` Dashboard Cards
- `UI-REF-003` Data Table
- `UI-REF-004` Transaction Form
- `UI-REF-005` Detail Page
- `UI-REF-006` Timeline / Activity
- `UI-REF-007` Confirmation Dialog

## Adoption Rules

A reference may define:
- layout
- spacing
- typography
- component appearance
- information hierarchy

A reference does not define:
- business rules
- database fields
- permissions
- lifecycle status
- transaction behavior
- audit policy

## Reference Review Template

For every major UI reference record:

### Reference ID
`UI-REF-XXX`

### Source
Stitch / Figma / Screenshot / Template / Other

### Used For
Example: Stock Out form

### Adopt
- compact section cards
- searchable item table
- right-aligned primary action
- sticky page header

### Do Not Copy
- branding
- unrelated navigation
- sample records
- unsupported actions

### Mapped Screens
- `STO-002`
- `STI-002`

### Notes
Any implementation-specific guidance.

## Conflict Rule

If the UI reference conflicts with:
- Business Rule
- Workflow
- Permission
- Database
- PRD

the reference must be adapted.

The UI must represent the system correctly; the system must not be changed merely to imitate a reference.
