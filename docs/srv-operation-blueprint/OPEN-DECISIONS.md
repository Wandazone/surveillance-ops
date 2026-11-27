# Open Decisions — Resolve Before Production

These are intentionally not invented by the implementation brief. Repository facts should be discovered before asking the owner to re-decide choices already encoded in working code.

1. **Role mapping and authorization scopes**: map existing application roles to IT/Security functions, confirm exact role names, and decide who administers department/team membership. Department, team, and record scopes are required target dimensions. Kanban remains restricted to Supervisor and SRV Engineer under the existing baseline.
2. **Approval points**: confirm whether approval is required for replacement request, stock issue, disposal, repair expense, or some subset. Baseline: Supervisor approval for replacement; disposal approval policy to be confirmed.
3. **Work Order lifecycle**: confirm statuses, priority levels, SLA rules, required fields, reopening policy, and CM/PM scope.
4. **Warehouse model**: confirm actual warehouse/site structure and whether damaged/repair/quarantine areas are physical warehouses or logical bins.
5. **Serialized vs bulk inventory**: define which equipment types require unique serial/asset identity and whether adapters are individually tracked.
6. **Stock policy**: reservation expiry, backorder behavior, stock adjustment permissions, negative stock policy. Safe default: no negative available stock.
7. **Old equipment exception**: define what happens if removed equipment cannot be returned immediately; require an explicit documented exception and owner.
8. **Inspection and disposition**: qualifications, required evidence, repair/test criteria, vendor/RMA workflow, and disposal authorization.
9. **KPI definitions**: MTTR start/end, SLA targets/pause rules, first-time fix window, reporting timezone, and denominators.
10. **Notifications**: email/in-app/chat channels, recipients, retry behavior, and whether they are in scope for first release.
11. **Data retention/privacy**: audit retention, attachment retention, and applicable legal/customer requirements.
12. **Deployment objectives**: expected user count, uptime, RTO/RPO, domain, budget, and environment constraints.
13. **Import/migration**: existing asset/inventory/work-order data sources and validation rules.
14. **Team definitions**: provide the four Operator team names and four Executive team names, membership rules, and whether Executive teams map one-to-one to Operator teams.
15. **Incident taxonomy**: approve category/type/subtype values, severity definitions, mandatory fields, and who may revise the taxonomy.
16. **Incident verification and closure**: define operational and technical verification evidence, whether both tracks are mandatory for an incident, and who can close/reopen the overall record when only one track applies.
17. **Cross-department visibility**: define which incident fields, attachments, and coordination notes each department can view or edit, including sensitive Security observations.
18. **Operational and technical statuses**: approve separate status values and the rules for any derived overall status; do not make either track wait for the other to update.
19. **Acceptance phases**: name the business owners and approvers for each phase and set pass/fail thresholds for authorization, workflow independence, audit, KPI, and reporting acceptance.
20. **SLA and escalation policy**: confirm response/resolve clocks, severity targets, pauses, escalation recipients/channels, timezone, and retry/failure handling. Values remain TBD until approved.

The current stack and Archify tooling policy are recorded as resolved in [DEC-001](../12-DECISIONS.md#dec-001-workspace-repository-consolidation) and [DEC-002](../12-DECISIONS.md#dec-002-archify-tooling-policy); they are not open product decisions.

For each decision record: owner, date, selected option, rationale, impact, and migration/testing implications.

Resolved ownership and workflow principles are recorded in [ADR-008](../12-DECISIONS.md#adr-008-department-ownership-and-independent-workflows). Decisions above concern the remaining details and must not be used to reintroduce a blocking cross-department dependency.

---

## CR-2026-003 — Agreed Architectural Principles vs. Open Business Decisions

### A. Agreed Architectural Principles (Enforced / Approved)
1. **Department Ownership (`ADR-008`)**:
   - **IT Department** owns technical surveillance management (`Surveillance Engineer` as technical owner; `Technician` executes assigned technical work).
   - **Security Department** owns operational surveillance management (4 Operator teams and 4 Executive teams).
2. **Independent Incident Workflows & Non-Blocking Executive Review (`ADR-008`)**:
   - Incidents may relate to both departments, but statuses, owners, verification, and operational vs. technical evidence remain separate.
   - Neither workflow may block or wait for updates from the other department to progress or complete its own track.
   - Delays or absence of updates from Security Executive must not halt Operator operational work or IT technical work; review needs are recorded and escalated separately.
3. **Strict Kanban Access Boundary (`DEC-003` & `DEC-007` — Approved Slice 1A)**:
   - Kanban is accessible strictly to `Supervisor` and `SRV Engineer`.
   - `Technician` and `Operator CCTV` are strictly prohibited from Kanban navigation, board view (`/kanban`), JSON data (`/kanban/work-orders`), and Kanban transition endpoints (`/kanban/work-orders/{workOrder}/transition`).

### B. Open Business Decisions (Unapproved — Remain Open Pending Owner Sign-Off)
No default options are assumed for the items below. Runtime behavior that depends on these decisions must not be implemented until explicitly approved:

- **0.1 Security Team Definitions & Mapping (`OPEN`)**:
  - Official names/codes for the 4 Security Operator teams and 4 Security Executive teams.
  - Membership rules and whether Security Executive teams map 1:1 to Operator teams or rotate across shifts.
- **0.2 Role Mapping & Permission Separation (`OPEN`)**:
  - Exact mapping of existing application roles (`SRV Engineer`, `Supervisor`, `Technician`, `Operator CCTV`, `Admin`, `Inventory/Warehouse`, `Viewer/Reporter`) to IT and Security functions and whether `ROLE_ALIASES` should be de-aliased.
  - Who administers department and team membership.
- **0.3 Incident Taxonomy (`OPEN`)**:
  - Official `Category -> Type -> Subtype` hierarchy, severity definitions, mandatory fields, and taxonomy administration authority.
- **0.4 Operational & Technical Statuses, Verification, and Closure Rules (`OPEN`)**:
  - Approved status values for the Security operational track and IT technical track.
  - Rules for any derived overall status.
  - Operational vs. technical verification authority, required evidence, and who may verify, close, or reopen an incident.
- **0.5 Stakeholder Coordination & Escalation Policy (`OPEN`)**:
  - Official stakeholder list, escalation levels, channels, and target recipients.
- **0.6 Cross-Department Visibility & Sensitive Records (`OPEN`)**:
  - Which incident fields, attachments, and coordination notes each department can view or edit, including handling of sensitive Security observations.
- **0.7 SLA Clocks, Pause Rules, and KPI Definitions (`OPEN`)**:
  - Response/resolution clocks, severity targets, pause conditions, and reporting timezone.
- **0.8 Data Retention, Privacy, and PDF Export Specification (`OPEN`)**:
  - Audit and attachment retention periods, and layout/redaction rules for Incident PDF exports.

---

## Resolved Decisions Log

### DEC-001 — Workspace & Repository Consolidation
- **Date:** 2026-10-26
- **Status:** Approved
- **Decision:** Consolidate the working Laravel 13 codebase from `d:\project\surveillance-inventory_v1` into `d:\project\surveillance-ops`, placing blueprint files under `docs/srv-operation-blueprint/`.
- **Rationale:** Keeps all active application code, tests, and documentation unified in the IDE workspace.
- **Impact:** Baseline build (`npm run build`) and test suite (`php artisan test`) are validated directly in `d:\project\surveillance-ops`.

### DEC-002 — Archify Tooling Policy
- **Date:** 2026-10-26
- **Status:** Approved
- **Decision:** Archify (`tt-a1i/archify`) is treated strictly as an optional development-time agent skill for diagramming, not an application runtime service.
- **Rationale:** Application must not depend on Archify to build, test, or run. No runtime credentials or dependencies added.
- **Impact:** Hanging terminal process terminated; development proceeds without blocking.

### DEC-003 — Role Taxonomy & Strict Kanban Access Boundary
- **Date:** 2026-10-26
- **Status:** Approved
- **Decision:** Adopt the SRV Operation role taxonomy: `Admin`, `Supervisor`, `SRV Engineer`, `Inventory/Warehouse`, `Viewer/Reporter`. Enforce strict Kanban boundary: **only Supervisor and SRV Engineer** have access to Kanban via backend and frontend. Admin is excluded from Kanban by default.
- **Rationale:** Aligns with operations workflow rules and separation of duties.
- **Impact:** RBAC seeders and authorization middleware/policies will strictly gate Kanban routes and API endpoints.

### DEC-004 — Operator CCTV Role, Shift Handover, and Incident-to-CM Workflow
- **Date:** 2026-10-27
- **Status:** Partially superseded by DEC-008
- **Decision:** Add canonical role `Operator CCTV` with dedicated permissions for Incident Logging (`incidents.view`, `incidents.create`, `incidents.update`), System Incident Reporting (`incident-reports.view`, `incident-reports.generate`), and Two-Party Shift Handover (`shift-handovers.create`, `shift-handovers.submit`, `shift-handovers.accept`). The earlier fixed `SHIFT_1` to `SHIFT_4` schedule is superseded by dynamic assignments for four teams under DEC-008. Operator CCTV is **strictly prohibited from Kanban access** (`assertForbidden`). An Incident can be escalated to a CM Ticket and linked Work Order, which enters the authorized maintenance queue.
- **Rationale:** Control room operations require traceability and structured escalation without granting operators broad maintenance or inventory modification privileges.
- **Impact:** Role boundaries remain; dynamic team/shift rules are recorded in `OPERATOR-CCTV.md` and the Master Specification.

### DEC-005 — 3-Role Consolidation (SRV Engineer, Technician, Operator)
- **Date:** 2026-10-28
- **Status:** Superseded by DEC-006 & DEC-007
- **Decision:** Initial role consolidation prior to strict ticketing and kanban boundary confirmation.

### DEC-006 — Separation of Incident Log and CM Ticket for Operator CCTV
- **Date:** 2026-10-28
- **Status:** Approved (CONFIRMED)
- **Decision:** Split Operator CCTV navigation into two separate, dedicated modules:
  1. `Incident Log`: Surveillance monitoring observations, security events, safety hazards, summary dashboard (`incidents.summary`), records (`incidents.index`), details (`incidents.show`), and reports (`reports.incidents`).
  2. `CM Ticket`: Reporting equipment defects and hardware malfunctions (`technician-tickets.create`) and tracking reported tickets (`technician-tickets.index?queue=my_reported`).
- **Rationale:** Prevents mixing surveillance observation logs with maintenance work queues.
- **Impact:** `resources/views/components/sidebar.blade.php`, `IncidentController`, `incidents/summary.blade.php` implemented and tested.

### DEC-007 — Master Specification v2.0, SRV Engineer Ticketing-Specific Authority & Strict Kanban Boundary
- **Date:** 2026-10-28
- **Status:** Approved (CONFIRMED)
- **Decision:** Adopt `docs/MASTER-SPECIFICATION.md` as the authoritative single source of truth:
  1. **SRV Engineer Ticketing Authorization:** SRV Engineer has full authorization strictly on the **Ticketing** module (view, create, edit, manage status, reopen, soft-delete with mandatory audit, and technical details). SRV Engineer does NOT possess universal cross-module full admin rights; Equipment Replacement approval remains strictly with **Supervisor**.
  2. **Kanban Access Boundary:** Kanban Work Order is strictly accessible **only to Supervisor and SRV Engineer**. CM Technician and Operator CCTV are strictly forbidden from Kanban.
  3. **KPI & SLA:** Response Time, Resolution Time, and Pending Aging metrics are recorded from actual timestamps; SLA targets remain strictly **TBD** (no fabricated target numbers).
  4. **Phase 2 Modules:** Form Pengunjung (Visitor Log) and Permohonan Rekaman CCTV are formally specified with retention policies marked **TBD**.
- **Rationale:** Clarifies separation of duties, eliminates privilege creep, and aligns with business workflow governance.
- **Impact:** Master Specification compiled into `docs/MASTER-SPECIFICATION.md` covering all 18 standard chapters.

### DEC-008 — Four Teams with Dynamic Shift Assignment and Incident Reporting
- **Date:** 2026-10-29
- **Status:** Approved requirements; implementation not implied
- **Decision:** Operasi menggunakan empat tim tanpa roster anggota atau rentang jam shift yang dikunci dalam sistem. Penugasan tim/operator, waktu aktual, dan handover dua pihak dicatat secara dinamis. Incident Management mencatat kategori dan severity, stakeholder escalation events, serta lokasi footage terstruktur. Laporan insiden menyediakan ekspor PDF yang menghormati RBAC dan tidak menyematkan footage mentah secara default. KPI insiden didefinisikan dari timestamp dan taksonomi yang terlihat; target SLA/escalation tetap TBD sampai disetujui.
- **Rationale:** Menjaga fleksibilitas rotasi personel sekaligus mempertahankan jejak audit, akurasi lokasi bukti, dan pelaporan operasional.
- **Impact:** Master Specification, `OPERATOR-CCTV.md`, dan `KPI-REPORTING.md` diperbarui. Jadwal aktual, matriks stakeholder, target eskalasi, dan retensi data tetap menjadi konfigurasi/keputusan terbuka.
- **Implementation evidence note:** The current incident report controller exposes CSV export (`SystemIncidentReportController::exportCsv`). The PDF export above is an approved requirement, not an implemented behavior; acceptance is tracked in [`ACCEPTANCE-TESTS.md`](ACCEPTANCE-TESTS.md).
