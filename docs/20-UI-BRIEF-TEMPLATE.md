# 20 — UI Brief Template

Use this template instead of giving the entire PRD to a UI generator.

## Product
Inventory & Stock Control System

## Screen ID
Example: `STO-002`

## Screen Name
Stock Out Create

## Purpose
What the user needs to accomplish on this screen.

## Primary Users
- Warehouse
- Engineer
- Supervisor

## Primary Action
Example: `Issue Items`

## Secondary Actions
- Save Draft
- Cancel

## Required Information
List the fields/data that must appear.

## Required Components
- Page Header
- Form Section
- Item Table
- Attachment Panel
- Notes
- Action Bar

## Business Constraints Visible in UI
Example:
- Available stock must be shown.
- Issue quantity above available stock must show validation.
- Posted transaction is not editable.

## Reference
- UI-REF-XXX
- File: `references/ui/...`

## Adopt From Reference
- layout
- spacing
- table style
- hierarchy

## Do Not Copy
- branding
- sample menu
- unsupported fields
- unrelated actions

## Design Requirements
- compact
- enterprise
- desktop-first
- consistent with approved AppShell

## Acceptance Checklist
- [ ] Uses approved AppShell
- [ ] Required fields are present
- [ ] Primary action is clear
- [ ] No undocumented business action was introduced
- [ ] Status terminology matches system
- [ ] Table/form style matches Design System
