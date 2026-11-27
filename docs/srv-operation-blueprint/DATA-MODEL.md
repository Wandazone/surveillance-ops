# Data Model — Logical Schema

Use the existing database conventions where possible. Names below are logical, not a mandate to replace an established schema.

## Core tables/entities
- `users`: identity-provider subject or local ID, display name, active state.
- `roles`, `permissions`, `user_roles`, `role_permissions`: RBAC.
- `sites`, `locations`: organizational and physical scope.
- `equipment_types`: switch, adapter, camera, other; configurable.
- `assets`: stable asset identity, type, serial number, site/location, status, active lifecycle fields.
- `asset_relationships`: old/new replacement link, relationship type, effective date, source work order.
- `inventory_items`: SKU/code, description, item type, tracking mode (`serialized`/`quantity`), unit, reorder point.
- `warehouses`: usable, damaged-goods, repair, quarantine/vendor-return areas as configured.
- `stock_balances`: item/warehouse balance and reserved quantity; concurrency/version field.
- `inventory_ledger`: append-only movement records.
- `work_orders`: CM/PM type, status, priority, site/location, asset, creator, assignee, summary, description, timestamps.
- `work_order_events`: append-only status/activity history.
- `replacement_requests`: work order, old asset, requested item, quantity, reason, state, requester, timestamps.
- `replacement_installations`: request, old asset, new asset/serial, installer, install timestamp, verification.
- `equipment_inspections`: old asset, inspector, findings, condition, recommendation, evidence references.
- `approvals`: subject type/ID, requested action, requester, status, reviewer, decision, rationale, timestamps.
- `attachments`: metadata and storage reference; enforce access control and malware scanning where supported.
- `audit_logs`: actor, action, entity type/ID, timestamp, request/correlation ID, safe before/after diff.
- `idempotency_records`: key, actor/scope, request hash, response/status, expiry/retention policy.
- `notifications` or outbox table: reliable event delivery if notifications are in scope.
- `app_settings`: only non-secret configurable policy values.

## Constraints and indexes
- Unique: user identity subject; asset tag; serial number where required; item SKU; idempotency key within its defined scope.
- Foreign keys for all stable entity references.
- Index work orders by status, assignee, site, priority, created date; ledger by item/warehouse/date and reference; approvals by status/created date; assets by serial/tag/site/status.
- Use numeric/decimal quantity with defined precision; do not use floating-point for stock.
- Store timestamps in UTC; display in configured business timezone.
- Use optimistic locking or row-level locks for stock balance updates.
- Prefer UUID/ULID or the project's established identifier strategy.
- Soft delete or deactivate master data; do not hard-delete operational history.

## Inventory ledger movement types
Suggested enum: `RECEIPT`, `RESERVATION`, `RESERVATION_RELEASE`, `ISSUE`, `RETURN`, `TRANSFER`, `DAMAGED_RECEIPT`, `REPAIR_SEND`, `REPAIR_RETURN`, `DISPOSAL`, `ADJUSTMENT`, `REVERSAL`.

For each event, capture quantity, item/asset, source warehouse, destination warehouse, reference, actor, reason, timestamp, and idempotency key. Do not mutate historic entries.

## State modeling
- Keep canonical status values in a shared domain layer.
- Persist transition events or activity rows for all state changes.
- Treat asset status and warehouse state as related but distinct concepts.
- Use explicit serialized-asset tracking where each unit has identity.
