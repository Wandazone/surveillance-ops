# Workflow and Business Rules

## 0. Cross-department incident handling (target architecture)

Security owns the operational incident record, operational response, stakeholder coordination, and operational verification. IT owns technical diagnosis, maintenance actions, and technical verification. The teams share incident references and coordination events while retaining separate authoritative statuses and evidence.

When an incident requires both domains, create/link the technical ticket or work order and let operational and technical work proceed independently. Either side may record updates, complete its own work, or wait for its own dependencies without blocking the other side. Do not require a Security update to advance technical work or an IT update to advance operational work. Furthermore, delays or the absence of updates from Security Executive must not halt Operator operational work or IT technical work; review requirements are recorded and escalated separately. Any overall incident state is a summary derived from both tracks; it must not erase the underlying states.

The incident taxonomy is category → type → subtype, with severity recorded separately. The taxonomy values, required verification evidence, and exact overall-closure rule remain subject to the open decisions. Record stakeholder contacts, coordination actions, timestamps, outcomes, and escalation events as attributable history. Do not infer that a notification was delivered merely because a coordination event was recorded.

These are target requirements. Current routes/services/tests establish only the behaviors they directly exercise; they do not establish full departmental ownership, non-blocking processing, immutable audit guarantees, or delivery of stakeholder notifications.

## A. Work Order — Corrective Maintenance (CM)
Proposed lifecycle: `Draft -> Submitted -> Assigned -> In Progress -> Pending Approval/Verification -> Completed -> Closed`.
Possible side paths: `Rejected`, `Cancelled`, `On Hold`, `Reopened`.

Rules:
- Use explicit, validated state transitions; do not allow arbitrary status updates.
- Record creator, assignee, timestamps, priority, site/location, affected asset/equipment, problem description, diagnosis, actions, and completion notes as applicable.
- A CM linked to equipment replacement remains the parent operational record for the fault and repair/replacement outcome.
- Supervisor verification/approval checkpoints must be configurable and must not be bypassed by direct API calls.
- Completion requires mandatory fields and evidence defined by policy.
- Reopen should preserve previous completion and approval history.

## B. Equipment Replacement
Applies to switches, adapters, cameras, and other configured equipment types.

1. **Identify fault**: create or link a CM Work Order and identify the affected asset/equipment.
2. **Assess**: engineer records failure symptoms, serial/asset identifiers, location, diagnosis, and evidence.
3. **Request replacement**: record requested replacement item, quantity, compatibility/technical notes, and business reason.
4. **Supervisor approval**: approve/reject with actor, timestamp, and rationale. Rejection returns to a documented editable state.
5. **Stock check/reservation**: verify available usable stock; reserve the approved replacement stock transactionally.
6. **Issue/install**: issue replacement stock; record new serial/asset identifier, installation date, installer, and linked work order.
7. **Old equipment receipt**: receive the removed device into the damaged-goods warehouse/area. Preserve old serial/asset identity and condition. It must not be treated as usable stock.
8. **Inspection**: authorized technician/inspector records inspection result and recommendation: repair, return to service after repair, vendor/RMA, or disposal.
9. **Disposition approval**: if required by policy, supervisor approves repair/disposal decision. Never silently dispose of an item.
10. **Closeout**: update asset relationships/status, retain old/new equipment linkage, finalize work order, and update KPIs.

Controls:
- A replacement request must reference a CM Work Order or have an explicit exception reason.
- Do not mark replacement complete before the old item has a documented disposition/exception.
- A failed device remains traceable even if scrapped; use a terminal status, not deletion.
- The old equipment's damaged receipt and the new stock issue must be separate ledger events.
- Use idempotency keys or equivalent duplicate protection for request, approval, issue, receipt, and completion endpoints.
- Use a database transaction or reliable workflow/outbox pattern for multi-record changes.
- If no replacement stock exists, allow a documented waiting/backorder state; never make stock negative unless explicitly approved as a business rule.

## C. Old equipment / damaged goods
Suggested states: `Awaiting Receipt -> In Damaged Store -> Awaiting Inspection -> Repair Approved -> In Repair -> Repaired / Awaiting Test -> Returned to Usable Stock`; alternative branch `Disposal Pending Approval -> Disposed`; optional `Vendor RMA`.

- Damaged store stock must be logically separated from available/usable stock.
- Inspection records must include inspector, date, findings, photos/attachments where applicable, and recommended disposition.
- Repair completion does not automatically make equipment usable; require test/quality confirmation.
- Disposal requires a reason, actor, timestamp, approval if policy requires it, and auditable terminal state.
- Inventory quantity rules for serialized assets differ from bulk consumables; model this distinction explicitly.

## D. Inventory ledger
- Ledger is append-only. Corrections use reversing/adjustment entries, not editing/deleting historic entries.
- Each movement has type, item/equipment, quantity, from/to warehouse, reference type/ID, actor, timestamp, reason, and idempotency key.
- Balance changes and ledger insert occur in one transaction.
- Prevent negative available stock by locking/version-checking the relevant stock row or equivalent concurrency control.
- Separate on-hand, reserved, available, damaged, and in-repair quantities/states.
- Serialized assets are tracked by serial/asset ID, not just aggregate quantity.
- Reconciliation adjustments require a reason and permission.

## E. Supervisor approval
- Approval request captures subject type/ID, requested action, requester, created timestamp, status, reviewer, decision timestamp, rationale, and optional attachments.
- Decision states: `Pending`, `Approved`, `Rejected`, `Cancelled`.
- Only authorized reviewers can decide; requester self-approval should be disallowed by default unless policy explicitly allows it.
- A decision is immutable; subsequent changes create a new approval or revision.
- Duplicate decisions must be idempotent and must not trigger duplicate stock movements.

## F. Kanban Work Order
- Only Supervisor and SRV Engineer roles may access.
- Board columns derive from the canonical Work Order status model; do not create an independent conflicting status source.
- Drag/drop triggers the same server-side transition validation as the detail view.
- Unauthorized users receive 403/permission-denied, not merely a hidden menu.
- Capture status changes in the activity log.

## G. Asset tracking
- Maintain stable asset identity and history of location, status, assigned site, serial number, installation/removal, and linked replacement.
- Replacement creates a traceable relationship between retired/failed asset and installed asset.
- Avoid overwriting old serial number or asset history during replacement.
- Asset status and inventory state should be reconciled through domain services/events, not ad-hoc UI updates.

## H. Shared Evidence Photo Upload (Incident Report & CM Ticket)
- A single shared Blade/Alpine component (`<x-evidence-photo-uploader>`, `resources/views/components/evidence-photo-uploader.blade.php`) is reused across all Incident Report and CM Ticket forms and history galleries:
  - **Incident Report**: Create (`incidents/create`), Status Update / Investigation / Closure (`incidents/show`), Stakeholder Follow-up (`incidents/show` Modal 1), Stakeholder Escalation (`incidents/show` Modal 2), Footage & Evidence Management (`incidents/show` Modal 4), Supervisor Verification (`incidents/show`), and CM Work Order Escalation (`incidents/show`).
  - **CM Ticket**: Create (`technician-tickets/create`), Inspection / Repair / Replacement Technical Update (`technician-tickets/show`), Pending Follow-up (`technician-tickets/show`), Closure (`technician-tickets/show`), Reopen (`technician-tickets/show`), CM Work Order Escalation (`technician-tickets/show`), and Administrative Edit / Correction (`technician-tickets/edit`).
- **Validation & Storage**: Supports multiple images per submission (`JPG`, `JPEG`, `PNG`, `WEBP`, max `5 MB` / `5120 KB` per image) stored on the `public` disk under `evidence/incidents` and `evidence/tickets`.
- **Automatic Upload Queue**: `POST /evidence-photos/upload` (`EvidencePhotoController::upload`) powers an automatic XHR upload queue with progress indicators and `Waiting`, `Uploading`, `Uploaded`, `Failed`, and `Retry` statuses, plus graceful multipart form fallback.
- **Interactive Controls & Preview**: Supports Add, Remove, Replace, individual image captions, thumbnail cards, and a full-size Lightbox modal with keyboard/arrow navigation.
- **Preservation & Audit Traceability**: Follow-up, inspection, pending, verification, escalation, and closure actions preserve existing photos via `EvidencePhotoService::appendPreservingExisting()` while associating newly uploaded photos with the specific activity event (`incident_events.metadata['evidence_photos']`, `ticket_events.metadata['evidence_photos']`, `incident_stakeholders.evidence_photos`, `incident_stakeholder_updates.evidence_photos`) and maintaining backward compatibility with `evidence_before_url` and `evidence_after_url`.
