# 12 — Architecture & Product Decisions

Format:
- ID
- Date
- Decision
- Context
- Consequence

---

## ADR-001 — Stock Mutation Through Transactions

**Decision:** Stock tidak boleh diedit langsung.

**Context:** Sistem membutuhkan traceability.

**Consequence:** Semua perubahan stock wajib melalui transaction + ledger.

---

## ADR-002 — Consumable dan Serialized dalam Satu Item Domain

**Decision:** Keduanya menggunakan master item yang sama dengan `item_type`.

**Context:** Menghindari duplicate domain dan reporting terpisah.

**Consequence:** Tracking behavior dikendalikan oleh type.

---

## ADR-003 — Posted Transactions Are Immutable

**Decision:** Transaction POSTED tidak dapat diedit langsung.

**Context:** Editing history akan merusak auditability.

**Consequence:** Koreksi menggunakan reversal atau adjustment.

---

## ADR-004 — Business Logic Outside Controllers

**Decision:** Posting dan lifecycle logic berada pada Service/Action.

**Context:** Mempermudah test, reuse, dan maintenance.

**Consequence:** Controller dibuat tipis.

---

## ADR-005 — Screen IDs

**Decision:** Setiap screen memiliki ID seperti `STO-002`.

**Context:** Mempermudah change request dan komunikasi dengan AI/programmer.

**Consequence:** Perubahan UI harus menyebut screen yang terdampak.

---

## ADR-006 — Laravel Session Authentication with Active-User Middleware

**Date:** 2026-09-17

**Decision:** Gunakan autentikasi session native Laravel dan middleware terpisah untuk menolak user inactive.

**Context:** Phase 0 membutuhkan login/logout tanpa user-management UI atau ketergantungan frontend auth scaffold yang berlebihan.

**Consequence:** Semua area terautentikasi dapat menerapkan `auth` dan `active`; user yang dinonaktifkan akan dikeluarkan dari session pada request berikutnya.

---

## ADR-007 — Permission-Based RBAC with Spatie Laravel Permission

**Date:** 2026-09-17

**Decision:** Gunakan `spatie/laravel-permission`; role adalah kumpulan permission dan policy/gate tetap menjadi batas authorization aplikasi.

**Context:** Permission matrix harus granular dan authorization tidak boleh tersebar sebagai pemeriksaan role string di controller.

**Consequence:** Tabel RBAC dikelola migration package, assignment awal dikelola seeder idempotent, dan permission middleware tersedia untuk route-level enforcement.

---

## ADR-008 — Department Ownership and Independent Workflows

**Date:** 2026-10-30  
**Status:** Approved architecture direction; implementation and detailed policy remain open.

**Decision:** SRV Operation serves two functional owners in one integrated platform: IT owns technical surveillance management, while Security owns surveillance operations. Security has four Operator teams and four Executive teams; actual team names, memberships, and alignments remain to be supplied. Operators handle daily monitoring and operational records; Executives provide operational oversight. The Surveillance Engineer owns technical oversight and Technicians execute technical work. This functional split does not assert a formal reporting hierarchy.

Authorization must combine role permissions with department, team, and record scopes. For incidents involving both domains, operational and technical statuses, ownership, evidence, and verification are separate. Each workflow can progress without an update from the other department. Delays or lack of updates from Security Executive must not halt Operator operational work or IT technical work; review requirements are recorded and escalated separately. Shared references and coordination events support collaboration without transferring ownership. Append-only audit history records meaningful actions. SLA/escalation targets and KPI thresholds remain unapproved until explicitly defined.

**Context:** The earlier specification and blueprint documents use a single role-centric taxonomy and describe sequential incident-to-maintenance steps. The product owner clarified that IT and Security are separate departments and that one department's delay must not stop the other's work.

**Consequence:** ADR-008 supersedes conflicting role ownership and blocking workflow assumptions in earlier active documents. Existing code and roles are not silently renamed by this documentation decision. Update the implementation only through separately reviewed changes. Use the [documentation index](srv-operation-blueprint/README.md) and [open decisions](srv-operation-blueprint/OPEN-DECISIONS.md) to distinguish target requirements from current implementation and unresolved policies.
