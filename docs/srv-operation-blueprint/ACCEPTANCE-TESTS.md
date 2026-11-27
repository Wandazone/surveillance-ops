# Acceptance Criteria and Test Scenarios

## RBAC
- A user may read or change a record only when role permission and department, team, and record scope all allow the action.
- A user from one department cannot change the other department's owned status or verification, except through explicitly granted permissions.
- Given an Inventory/Warehouse user, when they open Kanban URL or call its API, access is denied.
- Given a Viewer/Reporter, when they attempt a state-changing action, access is denied.
- Given an SRV Engineer, when they try to approve their own replacement request, the request is denied by default.
- Authorization is enforced by backend even if the UI route/menu is manipulated.

## Work Orders
- Invalid status transitions are rejected with a clear conflict/business-rule response.
- Every status change records actor, timestamp, previous status, next status, and reason if required.
- Reopening a completed WO preserves its previous completion and approval history.

## Cross-department incident handling
- A Security operational update can be saved while IT has not updated the technical track, and vice versa.
- Progress, assignment, verification, or completion in either track does not require an update from the other department.
- Operational and technical status, owner, timestamps, and verification evidence remain independently visible to authorized users.
- Incident category, type, subtype, severity, and structured location/equipment references are validated against the approved taxonomy.
- Stakeholder coordination entries retain actor, time, action, outcome, and escalation details; creating an entry alone does not claim successful delivery.
- Any derived overall status matches approved rules and does not overwrite the domain track statuses.
- Audit history is append-only through application workflows; a correction creates an attributable event and does not erase the prior event.
- Dashboards and KPIs honor record scope and distinguish missing/unapproved SLA configuration from an SLA pass or failure.

## Replacement
- A replacement request without a CM link is rejected unless a documented exception is supplied.
- Replacement cannot be issued before required approval.
- A repeated issue request with the same idempotency key does not decrement stock twice.
- Successful installation preserves the old asset identity and links it to the new asset.
- Old equipment is received into damaged storage and is not counted as usable available stock.
- Disposal requires reason and configured approval; disposed items remain searchable in history.

## Inventory
- Concurrent issues cannot oversell available stock.
- Every stock movement creates one immutable ledger entry.
- A correction creates a reversal/adjustment entry; historic ledger rows cannot be edited/deleted through application paths.
- Unauthorized users cannot adjust inventory.
- Serialized items cannot have duplicate active serial/asset identities.

## Approval
- Only authorized reviewers can decide.
- Decision is atomic and duplicate submissions do not create duplicate side effects.
- Rejected requests retain rationale and can be revised/resubmitted according to the configured policy.

## UI and accessibility
- Light and Dark themes are usable and persist according to existing app conventions.
- Key screens have loading, empty, error, and permission-denied states.
- Keyboard users can operate navigation, forms, dialogs, and Kanban state changes.
- Status meaning is communicated by text/icon as well as color.

## Security/release
- Secrets scan is clean.
- Critical/high dependency and static-analysis findings are resolved or formally accepted.
- Backup restore is tested.
- Deployment rollback and migration plan exist.
- Production build has no debug endpoints or verbose error output.
