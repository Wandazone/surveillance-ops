# RBAC / Permission Matrix

This is the target authorization model. It is not a statement that every scope or permission is implemented. The application currently uses named roles and permissions; map existing roles to department ownership incrementally and verify every record scope in backend code. Deny by default.

## Organization and scope dimensions

- Department owners are **IT** (technical) and **Security** (operational).
- Security has four Operator teams and four Executive teams. Their names, membership, and mapping are open decisions.
- Every authorization decision combines the user's granted action with department, team, and record scope. Apply least privilege to records outside the user's assigned scope; a cross-department relationship alone does not grant full edit authority.
- Operators own operational incident updates and Executive users provide operational oversight. Surveillance Engineers own technical diagnosis/verification and Technicians execute assigned work. This target mapping does not imply that the application already has these exact roles or scopes.

| Capability | Admin | Supervisor | SRV Engineer | Inventory/Warehouse | Viewer/Reporter | Operator CCTV |
|---|---:|---:|---:|---:|---:|---:|
| View dashboard | Yes | Yes | Yes | Yes | Yes | Yes (Shift-scoped) |
| View work orders | Yes | Yes | Yes | Limited/assigned | Read-only | Own escalated / linked |
| Create CM work order | Yes | Yes | Yes | Optional by policy | No | Via incident escalation |
| Assign/reassign work | Yes | Yes | No by default | No | No | No |
| Execute assigned work | Yes | Yes | Yes | No | No | No |
| Access Kanban | No* | Yes | Yes | No | No | **No** (Strict) |
| Request equipment replacement | Yes | Yes | Yes | Optional by policy | No | No |
| Approve replacement | Yes** | Yes | No | No | No | No |
| Receive damaged equipment | Yes | Optional | Record/assist | Yes | No | No |
| Inspect damaged equipment | Yes | Optional | Yes if qualified | Optional | No | No |
| Approve disposal | Yes** | Yes | No | No | No | No |
| Issue/reserve usable stock | Yes | Optional | Request only by default | Yes | No | No |
| Manage inventory adjustments | Yes | Optional | No | Yes, permission-gated | No | No |
| Manage asset master data | Yes | Limited | Update operational fields | Limited | No | Read-only |
| View reports | Yes | Yes | Scoped | Scoped | Read-only | Incident/Shift reports |
| Manage users/roles/config | Yes | No | No | No | No | No |
| View audit history | Yes | Yes (scope-limited) | Own/assigned scope | Inventory scope | No by default | Own shift scope |
| Manage Incident Log | Yes | Yes | View / Assist | No | Read-only | **Yes (Full shift)** |
| Shift Handover (Submit/Accept) | Yes | Oversee / Review | No | No | No | **Yes (2-Party)** |
| Generate System Incident Report | Yes | Yes | Limited | No | Read-only | **Yes** |

\* Kanban access is restricted to Supervisor and SRV Engineer, consistent with the existing project baseline.  
\** Approval segregation should be enforced; system administrators should not automatically approve their own requests.

## Enforcement requirements
- Backend middleware/policy checks on every endpoint and action.
- Department, team, and record-level checks for every endpoint and action; include site, assignment, and warehouse scope where applicable.
- Independent operational and technical permissions/statuses; neither department may mutate the other's owned status or verification.
- UI hides inaccessible navigation but backend remains authoritative.
- Add tests proving Inventory/Warehouse, Viewer, and Operator CCTV cannot access Kanban through direct route/API.
- Avoid a single broad `isAdmin` bypass for business approvals or stock adjustments.
