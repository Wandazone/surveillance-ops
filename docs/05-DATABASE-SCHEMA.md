# 05 — Database Schema

Dokumen ini adalah logical schema. Migration Laravel adalah source of implementation truth, tetapi perubahan harus tetap disinkronkan ke dokumen ini.

## Core Tables

### users
- id
- name
- email
- password
- department_id nullable
- is_active
- timestamps

### departments
- id
- code
- name
- is_active

### locations
- id
- code
- name
- parent_id nullable
- type nullable
- is_active

### RBAC tables
Managed by `spatie/laravel-permission`:
- permissions
- roles
- model_has_permissions
- model_has_roles
- role_has_permissions

Roles remain collections of permissions; application authorization must use permissions, policies, or gates rather than controller-level role strings.

### warehouses
- id
- code
- name
- location_id nullable
- is_active

### storage_locations
- id
- warehouse_id
- code
- name
- rack
- bin
- is_active

### categories
- id
- code
- name
- parent_id nullable
- is_active

### brands
- id
- name
- is_active

### units
- id
- code
- name
- allow_decimal boolean

### suppliers
- id
- code
- name
- contact_name nullable
- phone nullable
- email nullable
- address nullable
- lead_time_days nullable
- is_active

### items
- id
- code unique
- name
- description nullable
- category_id
- brand_id nullable
- item_type enum: CONSUMABLE, SERIALIZED
- model nullable
- specification nullable
- base_unit_id
- min_stock decimal
- max_stock decimal nullable
- safety_stock decimal nullable
- default_warehouse_id nullable
- preferred_supplier_id nullable
- standard_cost decimal nullable
- is_active
- timestamps

### item_variants
- id
- item_id
- sku unique
- variant_name
- specification nullable
- unit_id
- min_stock nullable
- max_stock nullable
- is_active

### item_serials
- id
- item_id
- item_variant_id nullable
- serial_number unique
- asset_number nullable unique
- status
- current_location_id nullable
- current_allocation_id nullable
- purchase_date nullable
- warranty_end nullable
- timestamps

### stock_transactions
- id
- transaction_no unique
- transaction_type
- transaction_date
- status
- warehouse_id nullable
- source_warehouse_id nullable
- destination_warehouse_id nullable
- supplier_id nullable
- department_id nullable
- location_id nullable
- requester_id nullable
- approved_by nullable
- posted_by nullable
- purpose nullable
- project_reference nullable
- work_order_reference nullable
- external_reference nullable
- notes nullable
- posted_at nullable
- timestamps

### stock_transaction_details
- id
- stock_transaction_id
- item_id
- item_variant_id nullable
- quantity decimal
- unit_id
- unit_cost decimal nullable
- storage_location_id nullable
- notes nullable

### stock_transaction_serials
- id
- stock_transaction_detail_id
- item_serial_id

### stock_balances
- id
- warehouse_id
- storage_location_id nullable
- item_id
- item_variant_id nullable
- quantity decimal
- unique composite key berdasarkan lokasi + item + variant

### stock_ledgers
- id
- item_id
- item_variant_id nullable
- warehouse_id
- storage_location_id nullable
- transaction_id
- transaction_detail_id nullable
- transaction_date
- qty_in decimal
- qty_out decimal
- balance_after decimal
- created_by
- timestamps

### item_requests
- id
- request_no unique
- request_date
- requester_id
- department_id nullable
- location_id nullable
- purpose
- work_order_reference nullable
- project_reference nullable
- status
- reviewed_by nullable
- approved_by nullable
- timestamps

### item_request_details
- id
- item_request_id
- item_id
- item_variant_id nullable
- requested_qty decimal
- approved_qty decimal nullable
- issued_qty decimal default 0
- notes nullable

### item_allocations
- id
- allocation_no unique
- item_id
- item_variant_id nullable
- item_serial_id nullable
- quantity decimal default 1
- department_id nullable
- location_id nullable
- allocated_to_user_id nullable
- project_reference nullable
- work_order_reference nullable
- allocated_at
- installed_at nullable
- ended_at nullable
- status
- notes nullable

### damage_reports
- id
- damage_no unique
- item_id
- item_serial_id nullable
- allocation_id nullable
- reported_by
- location_id nullable
- damage_date
- description
- category nullable
- priority
- status
- inspected_by nullable
- inspected_at nullable
- resolution nullable
- closed_at nullable
- timestamps

### repairs
- id
- damage_report_id
- repair_no unique
- vendor_id nullable
- started_at nullable
- completed_at nullable
- cost decimal nullable
- result
- notes nullable

### replacements
- id
- damage_report_id
- old_item_serial_id nullable
- new_item_serial_id nullable
- old_item_id
- new_item_id
- replaced_at
- replaced_by
- reason

### stock_opnames
- id
- opname_no unique
- warehouse_id
- opname_date
- status
- created_by
- approved_by nullable
- timestamps

### stock_opname_details
- id
- stock_opname_id
- item_id
- item_variant_id nullable
- storage_location_id nullable
- system_qty decimal
- physical_qty decimal nullable
- difference decimal nullable
- notes nullable

### attachments
- id
- attachable_type
- attachable_id
- original_name
- path
- mime_type
- size
- uploaded_by
- timestamps

### audit_logs
- id
- user_id nullable
- action
- auditable_type
- auditable_id nullable
- old_values json nullable
- new_values json nullable
- ip_address nullable
- user_agent nullable
- created_at

## High-Level ERD

```mermaid
erDiagram
    CATEGORIES ||--o{ ITEMS : contains
    BRANDS ||--o{ ITEMS : brands
    UNITS ||--o{ ITEMS : base_unit
    ITEMS ||--o{ ITEM_VARIANTS : has
    ITEMS ||--o{ ITEM_SERIALS : has
    WAREHOUSES ||--o{ STORAGE_LOCATIONS : has
    STOCK_TRANSACTIONS ||--o{ STOCK_TRANSACTION_DETAILS : contains
    ITEMS ||--o{ STOCK_TRANSACTION_DETAILS : moves
    ITEMS ||--o{ STOCK_LEDGERS : ledger
    ITEM_REQUESTS ||--o{ ITEM_REQUEST_DETAILS : contains
    ITEMS ||--o{ ITEM_ALLOCATIONS : allocated
    ITEM_SERIALS ||--o{ ITEM_ALLOCATIONS : assigned
    ITEM_SERIALS ||--o{ DAMAGE_REPORTS : damaged
    DAMAGE_REPORTS ||--o{ REPAIRS : repairs
    DAMAGE_REPORTS ||--o{ REPLACEMENTS : replacements
    STOCK_OPNAMES ||--o{ STOCK_OPNAME_DETAILS : counts
```
