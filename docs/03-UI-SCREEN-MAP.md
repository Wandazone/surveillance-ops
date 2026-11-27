# 03 — UI Screen Map

Setiap halaman memiliki ID agar komunikasi perubahan lebih jelas.

## Dashboard
- `DSH-001` Dashboard

## Inventory
- `INV-001` Item List
- `INV-002` Item Create
- `INV-003` Item Detail
- `INV-004` Item Edit
- `INV-005` Item Variant
- `INV-006` Serial Number Detail
- `INV-007` Category List
- `INV-008` Brand List
- `INV-009` Unit List

## Warehouse
- `WHS-001` Warehouse List
- `WHS-002` Warehouse Detail
- `WHS-003` Storage Location List

## Stock In
- `STI-001` Stock In List
- `STI-002` Stock In Create
- `STI-003` Stock In Detail

## Stock Out
- `STO-001` Stock Out List
- `STO-002` Stock Out Create
- `STO-003` Stock Out Detail

## Transfer
- `TRF-001` Transfer List
- `TRF-002` Transfer Create
- `TRF-003` Transfer Detail

## Adjustment
- `ADJ-001` Adjustment List
- `ADJ-002` Adjustment Create
- `ADJ-003` Adjustment Detail

## Stock Opname
- `OPN-001` Opname List
- `OPN-002` Opname Create
- `OPN-003` Opname Count
- `OPN-004` Opname Result

## Request
- `REQ-001` Request List
- `REQ-002` Request Create
- `REQ-003` Request Detail
- `REQ-004` Request Approval

## Allocation
- `ALC-001` Allocation List
- `ALC-002` Allocation Create
- `ALC-003` Allocation Detail

## Damage
- `DMG-001` Damage List
- `DMG-002` Damage Report Create
- `DMG-003` Damage Detail
- `DMG-004` Inspection
- `DMG-005` Repair
- `DMG-006` Replacement
- `DMG-007` Scrap

## Supplier
- `SUP-001` Supplier List
- `SUP-002` Supplier Create
- `SUP-003` Supplier Detail

## Reports
- `RPT-001` Current Stock
- `RPT-002` Stock Movement
- `RPT-003` Usage by Item
- `RPT-004` Usage by Location
- `RPT-005` Usage by Department
- `RPT-006` Usage by Project
- `RPT-007` Damage Report
- `RPT-008` Reorder Recommendation
- `RPT-009` Stock Value

## Administration
- `ADM-001` User List
- `ADM-002` Role List
- `ADM-003` Permission Matrix
- `ADM-004` Audit Log
- `ADM-005` System Settings

## Navigation
```text
Dashboard

Inventory
 ├ Items
 ├ Categories
 ├ Brands
 └ Units

Warehouse
 ├ Warehouses
 └ Storage Locations

Transactions
 ├ Stock In
 ├ Stock Out
 ├ Transfer
 ├ Adjustment
 └ Stock Opname

Requests
Allocations
Damaged Items
Suppliers

Reports

Administration
```

## Rule
Jika ada perubahan UI, referensikan Screen ID dalam Change Request.

Contoh:
`CR-2026-004: Tambahkan Project field pada STO-002 dan STO-003.`

## Screen Design Mapping

Each implemented screen should eventually have:

- Screen ID
- Route
- Purpose
- Primary Role
- Primary Action
- UI Reference ID
- Status
- Notes

Example:

| Screen ID | Screen | UI Ref | Primary Action | Status |
|---|---|---|---|---|
| DSH-001 | Dashboard | UI-REF-001 | Review | Baseline |
| INV-001 | Item List | UI-REF-002 | Add Item | Baseline |
| INV-003 | Item Detail | UI-REF-003 | Edit Item | Baseline |
| STO-002 | Stock Out Create | UI-REF-004 | Issue Items | Baseline |

When requesting a UI revision, always mention the Screen ID.

Example:
`Revise STO-002 only. Keep DSH-001, INV-001 and the global AppShell unchanged.`
