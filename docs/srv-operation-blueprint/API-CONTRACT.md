# API / Service Contract

Adapt endpoint naming to the repository's framework and conventions. These are behavioral contracts, not claims about an existing API.

## General
- Version APIs if this is a public/client-consumed API.
- Authenticate every non-public endpoint.
- Enforce role and object-level permissions server-side.
- Validate request schemas and reject unknown/invalid state transitions.
- Use pagination, stable sorting, and bounded filters.
- Return consistent errors: `400` validation, `401` unauthenticated, `403` forbidden, `404` missing/out-of-scope, `409` state/concurrency conflict, `422` business rule violation.
- Mutating requests should support idempotency keys where duplicate execution could cause business harm.

## Suggested resources
- `GET/POST /work-orders`
- `GET/PATCH /work-orders/{id}` — patch only allowed fields; status transitions use dedicated action.
- `POST /work-orders/{id}/transitions`
- `GET /work-orders/{id}/events`
- `GET /kanban/work-orders` — Supervisor/SRV Engineer only.
- `POST /replacement-requests`
- `GET/PATCH /replacement-requests/{id}`
- `POST /replacement-requests/{id}/submit`
- `POST /replacement-requests/{id}/approval` — or use generic approval resource.
- `POST /replacement-requests/{id}/install`
- `POST /equipment/{assetId}/damaged-receipt`
- `POST /equipment/{assetId}/inspection`
- `POST /equipment/{assetId}/disposition`
- `GET /inventory/items`, `GET /inventory/balances`, `GET /inventory/ledger`
- `POST /inventory/reservations`, `/issues`, `/returns`, `/transfers`, `/adjustments`
- `GET /assets`, `GET /assets/{id}`, `GET /assets/{id}/history`
- `GET /approvals`, `POST /approvals/{id}/decision`
- `GET /reports/{reportKey}`

## Transaction boundaries
- Approving a replacement must not issue stock automatically unless the business action explicitly combines them and a transaction guarantees consistency.
- Stock issue: validate permission, approval, reservation, available quantity, then create ledger row and update balance in one transaction.
- Damaged receipt: record receiving event and damaged-area ledger entry atomically.
- Replacement installation: link old/new asset, record installation, issue replacement stock, and update work-order events atomically where practical; otherwise use a transactional outbox/saga with retry and reconciliation.
- Approval decision: compare current pending state, write decision, and emit event atomically.
- Duplicate request with same idempotency key and same request hash returns the original result; same key with a different hash returns conflict.

## Example response shape
Use the project's existing response envelope if one exists. Otherwise return a consistent structure such as `{ "data": ..., "meta": ... }` and errors such as `{ "error": { "code": "...", "message": "...", "details": ... } }`.
