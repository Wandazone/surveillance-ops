# MASTER SPECIFICATION — SRV OPERATION
**Enterprise Surveillance, Operational Logging, Corrective & Preventive Maintenance, Inventory Control & Asset Tracking**

---

| Document Information | Detail |
| :--- | :--- |
| **Document Title** | Master Specification SRV Operation |
| **Document Version** | 2.0 (Consolidated & Confirmed Architecture Baseline) |
| **Platform** | Web Application (Enterprise On-Premise / Cloud Ready) |
| **Technology Stack** | PHP 8.3+, Laravel 12.x, Tailwind CSS, Blade Templates, SQLite / MariaDB / PostgreSQL |
| **Authorization Engine** | Role-Based Access Control (RBAC) via `spatie/laravel-permission` |
| **UI Design Direction** | Notion-Inspired Clarity + Enterprise Operational Density (Light & Dark Mode) |
| **Document Status** | **ACTIVE MASTER REFERENCE** |

> **Architecture reconciliation (2026-10-30):** This master remains the product requirements source. The agreed department ownership, team model, independent workflows, scoped authorization, and implementation-status caveats are consolidated in [the architecture decision](12-DECISIONS.md#adr-008-department-ownership-and-independent-workflows). See the [blueprint index](srv-operation-blueprint/README.md) for the active supporting documents. Sections below that name legacy application roles describe current/previous implementation vocabulary; they do not override the department ownership model in ADR-008. Application behavior must be verified against source code.

## Architecture Amendment — Department Ownership and Cross-Department Processing

### Ownership model

- **IT Department** owns technical surveillance management: technical diagnosis, device health/configuration, corrective and preventive maintenance, technical verification, and technical performance reporting. The Surveillance Engineer provides technical ownership; Technicians execute assigned technical work.
- **Security Department** owns surveillance operations: monitoring, incident recording and operational classification, operational response, stakeholder coordination, shift continuity, operational verification, and operational reporting. Operators perform daily operations; Executives provide operational oversight.
- The organization has **four Operator teams and four Executive teams**. Team names, membership, team-to-team alignment, and roster are not specified here. Teams are organization scopes, not fixed shift hours. Assignments and actual shift times remain dynamic.
- This is a functional ownership model and does not assert an unprovided formal reporting hierarchy.

### Integrated records, independent workflows

One incident may relate operational and technical records, but each department owns its own status and completion evidence. Security operational handling and IT diagnosis/repair proceed independently and may be updated in either order. A missing update in one domain must not prevent the other domain from recording progress or completing its own work. An overall incident summary may be derived from both domains, but must not replace either domain's authoritative status.

Incident records should support a configurable category → type → subtype taxonomy, severity, structured location/equipment/footage references, stakeholder coordination events, and separate operational and technical verification. The exact taxonomy and closure policy require confirmation. Recording a technical issue may create/link a maintenance ticket under the configured authorization policy; it must not convert the incident log into a work-order status source.

### Authorization and accountability

Authorization combines role permissions with department, team, and record scope. A role alone does not grant unrestricted access to all departments or records. Scope must be enforced server-side on reads and writes. Cross-department collaboration is limited to the shared fields/events required for coordination, with ownership of domain-specific decisions retained by the responsible department.

Meaningful business actions require attributable, append-only audit history. Corrections are new events, not silent mutation of audit history. SLA targets, pause rules, escalation thresholds, recipients, and time zones must be configurable only after the business owner approves them; no target values are implied here.

### Delivery and acceptance phases

1. **Foundation:** confirm organizational/team records and department/team/record-scoped authorization; prove direct-route enforcement and default-deny behavior.
2. **Operational incident flow:** record the agreed taxonomy and separate Security-owned status, stakeholder coordination, and operational verification; prove an incident can progress without an IT update.
3. **Technical flow:** link incidents to technical tickets/work orders, record IT-owned diagnosis, repair, and technical verification; prove this can progress without a Security update.
4. **Governance and measurement:** add immutable audit events, approved SLA/escalation configuration, dashboards, and KPI definitions; prove calculations use traceable timestamps and respect record scope.
5. **Release acceptance:** validate cross-department non-blocking scenarios, auditability, permissions, and reporting with agreed acceptance cases. Phase completion is not claimed until implemented and tested.

See [open decisions](srv-operation-blueprint/OPEN-DECISIONS.md), [workflow guidance](srv-operation-blueprint/WORKFLOWS.md), [RBAC matrix](srv-operation-blueprint/RBAC-MATRIX.md), [KPI guidance](srv-operation-blueprint/KPI-REPORTING.md), and [acceptance scenarios](srv-operation-blueprint/ACCEPTANCE-TESTS.md).

---

## 1. System Overview

### 1.1 Latar Belakang & Tujuan
Aplikasi **SRV Operation** dirancang sebagai sistem tunggal yang aman, terintegrasi, dan ter-audit (*auditable*) untuk mengelola seluruh aspek operasional surveillance CCTV dan pemeliharaan teknis di lingkungan enterprise. Sistem ini mengintegrasikan lima pilar utama:
1. **Control Room Surveillance Operations:** Pemantauan real-time, pencatatan log kejadian (*Incident Log*), kesiapan shift (*Readiness Check*), dan serah terima shift (*Shift Handover*).
2. **Corrective Maintenance (CM) Ticketing & Work Orders:** Pelaporan keluhan teknis dari operator atau temuan abnormal checklist yang otomatis menghasilkan antrean tiket perbaikan dan Work Order (WO) bagi teknisi lapangan.
3. **Preventive Maintenance (PM):** Penjadwalan pemeliharaan berkala peralatan CCTV, monitor, NVR, jaringan, dan kelistrikan beserta checklist digital.
4. **Equipment Replacement & Damaged Warehouse Flow:** Penggantian perangkat rusak (kamera, switch, adapter, power supply), alokasi unit pengganti dari gudang, penerimaan perangkat rusak ke gudang barang rusak (*damaged-goods holding*), inspeksi teknis, hingga rekomendasi *repair* atau *disposal* dengan persetujuan Supervisor.
5. **Inventory Control & Asset Tracking:** Pencatatan stok barang masuk/keluar melalui *immutable inventory ledger*, pelacakan riwayat aset, dan monitoring KPI operasional (*Response Time*, *Resolution Time*, *Pending Aging*).

### 1.2 Prinsip Arsitektur Utama
- **Preserve Working Architecture:** Mempertahankan arsitektur modular yang sudah berjalan tanpa melakukan *greenfield rebuild*.
- **Domain Logic Separation:** Seluruh *business rules*, validasi status, mutasi database, dan kalkulasi berada pada Service Layer (`app/Services/`), menjaga Controller tetap tipis (*thin controllers*).
- **Strict Database Transactions:** Setiap proses approval, eskalasi tiket, serah terima shift, pemindahan stok inventaris, dan perubahan siklus aset wajib dieksekusi di dalam `DB::transaction()` untuk menjamin integritas ACID.
- **Immutable Ledger & Audit Trail:** Seluruh aksi bisnis bermakna (perubahan status tiket, mutasi stok, pergantian aset, keputusan approval) dicatat dalam tabel audit event secara permanen (*append-only*).
- **Zero Placeholder / Safe Defaults:** Tidak ada data buatan atau asumsi fiktif untuk target SLA yang belum disepakati.

### 1.3 Kebijakan Tooling Archify
- Ekstensi **Archify** diakui sebagai perkakas bantu pada saat pengembangan (*development-time agent skill*) untuk dokumentasi arsitektur dan diagramming.
- Archify **BUKAN** merupakan runtime service atau dependensi produksi aplikasi. Aplikasi tidak boleh bergantung pada endpoint atau credential eksternal Archify untuk build, testing, maupun deployment.

---

## 2. Scope dan Modul Aplikasi

Sistem SRV Operation terdiri dari **15 modul utama** yang saling terhubung:

```mermaid
graph TD
    Dashboard["1. Dashboard & KPI"]
    SurvOps["2. Surveillance Operations"]
    IncLog["3. Incident Log"]
    CMTicket["4. CM Ticket"]
    ShiftCheck["5. Shift Checklist (Readiness)"]
    PMWO["6. PM Work Order"]
    CMWO["7. CM Work Order"]
    Kanban["8. Kanban Work Order"]
    EquipRep["9. Equipment Replacement"]
    Inventory["10. Inventory Control"]
    Assets["11. Asset Tracking"]
    Approval["12. Approval Module"]
    Visitor["13. Form Pengunjung"]
    Footage["14. Permohonan Rekaman CCTV"]
    Reports["15. Reports & Analytics"]

    SurvOps --> IncLog
    SurvOps --> ShiftCheck
    SurvOps --> Visitor
    SurvOps --> Footage
    ShiftCheck -- "Abnormal Finding" --> CMTicket
    SurvOps -- "Technical Finding" --> CMTicket
    CMTicket --> CMWO
    CMWO --> Kanban
    PMWO --> Kanban
    CMWO -- "Equipment Failure" --> EquipRep
    EquipRep --> Approval
    Approval -- "Approved" --> Inventory
    Approval -- "Approved" --> Assets
    Inventory --> Reports
    CMWO --> Reports
    IncLog --> Reports
    Reports --> Dashboard
```

### 2.1 Ringkasan 15 Modul

| No | Modul | Kategori | Status Implementasi | Deskripsi Singkat |
| :---: | :--- | :--- | :---: | :--- |
| **1** | **Dashboard** | Core | **CONFIRMED** (Active) | Ringkasan metrik operasional, status checklist shift, tiket aktif, insiden terkini, dan KPI. |
| **2** | **Surveillance Operations** | Operational | **CONFIRMED** (Active) | Hub aktivitas operator control room (4 tim operasional dengan penugasan dan rentang shift dinamis, serah terima 2-party, monitoring view). |
| **3** | **Incident Log** | Operational | **CONFIRMED** (Active) | Pencatatan, investigasi, dan monitoring kejadian pemantauan CCTV (non-teknis maupun anomali keamanan). |
| **4** | **CM Ticket** | Maintenance | **CONFIRMED** (Active) | Pengaduan teknis kerusakan/malfunction equipment yang membutuhkan perbaikan oleh teknisi CM. |
| **5** | **Shift Checklist** | Operational | **CONFIRMED** (Active) | Verifikasi kesiapan operasional CCTV, monitor, server, dan storage di awal shift. Abnormal otomatis buat tiket. |
| **6** | **PM Work Order** | Maintenance | **CONFIRMED** (Active) | Pemeliharaan preventif terjadwal untuk kamera, switch, NVR, panel daya, dan display wall. |
| **7** | **CM Work Order** | Maintenance | **CONFIRMED** (Active) | Antrean kerja teknisi perbaikan korektif hasil eskalasi tiket atau insiden dengan tracking status ketat. |
| **8** | **Kanban Work Order** | Management | **CONFIRMED** (Active) | Papan visual alur kerja WO (`Draft` &rarr; `In Progress` &rarr; `Closed`). Dibatasi khusus Supervisor & SRV Eng. |
| **9** | **Equipment Replacement**| Maintenance | **CONFIRMED** (Active) | Alur pergantian perangkat rusak dengan verifikasi stok gudang dan persetujuan Supervisor. |
| **10**| **Inventory Control** | Logistics | **CONFIRMED** (Active) | Manajemen stok suku cadang, barang masuk/keluar, gudang barang rusak (*damaged goods*), dan ledger mutasi. |
| **11**| **Asset Tracking** | Assets | **CONFIRMED** (Active) | Registrasi identitas aset, nomor seri, lokasi pasang, status operasional, dan riwayat perbaikan/pergantian. |
| **12**| **Approval** | Governance | **CONFIRMED** (Active) | Pusat persetujuan Supervisor untuk penggantian perangkat (*Equipment Replacement*), disposal, dan adjustment. |
| **13**| **Form Pengunjung** | Security Admin| **CONFIRMED** (Phase 2) | Buku tamu digital ruang surveillance/server room (identitas tamu, instansi, tujuan kunjungan, bukti izin). |
| **14**| **Permohonan Rekaman** | Compliance | **CONFIRMED** (Phase 2) | Pengajuan akses rekaman CCTV untuk audit/insiden (pemohon, rentang waktu, titik kamera, bukti izin pimpinan). |
| **15**| **Reports & Analytics** | Reporting | **CONFIRMED** (Active) | Laporan terpisah untuk Insiden, Tiket CM, Maintenance, Pergerakan Stok, dan Metrik Durasi Waktu. |

### 2.2 Aturan Pemisahan Mutlak: Incident Log vs CM Ticket
**[CONFIRMED]**
Sistem mewajibkan pemisahan tegas antara **Incident Log** dan **CM Ticket**:
1. **Incident Log** mencatat *peristiwa pengawasan* (kejadian orang mencurigakan, pelanggaran keamanan, kecelakaan, observasi visual, maupun kehilangan sinyal). Incident Log memiliki status: `Open` &rarr; `Investigating` &rarr; `Resolved` &rarr; `Closed`. **Incident Log tidak boleh dihitung sebagai tiket pemeliharaan atau beban kerja teknisi.**
2. **CM Ticket** mencatat *gangguan teknis atau kerusakan hardware/software* yang membutuhkan penanganan fisik teknisi CM. CM Ticket memiliki status: `Open` &rarr; `In Progress` &rarr; `Pending` &rarr; `Closed`.
3. Jika pada sebuah insiden ditemukan adanya kerusakan hardware yang perlu diperbaiki, Operator membuat **CM Ticket** terpisah dengan menyertakan referensi `incident_id` asal.

---

## 3. Role Definition & Access Boundaries

Aplikasi menetapkan pemisahan tugas (*separation of duties*) yang tegas antar peran pengguna:

```mermaid
flowchart TD
    subgraph Roles
        Op["Operator CCTV"]
        Tech["CM Technician"]
        Spv["Supervisor"]
        Eng["SRV Engineer"]
        View["Viewer / Reporter"]
    end

    subgraph Boundaries
        Op -->|"Monitoring, Incident Log, Shift Check, Visitor Form, Permohonan Rekaman"| B1[Surveillance Desk]
        Tech -->|"Execute CM/PM WO, Diagnosis, Pending, Proof of Work"| B2[Maintenance Execution]
        Spv -->|"Kanban WO, Equipment Replacement Approval, Audit"| B3[Supervision & Governance]
        Eng -->|"Full Ticketing Auth, Kanban View, Technical Oversight"| B4[Ticketing & Tech Control]
        View -->|"Read-only Dashboards & Reports"| B5[Audit / Observer]
    end
```

### 3.1 Operator CCTV
- **Tanggung Jawab Utama:**
  - Melakukan pemantauan surveillance 24/7 dan mencatat anomali pada **Incident Log**.
  - Mengisi checklist kesiapan operasional di awal shift (**Shift Readiness Check**).
  - Melakukan serah terima (**Shift Handover**) dengan operator penerima yang ditetapkan pada jadwal aktual; empat tim adalah kelompok personel, bukan empat rentang jam atau roster tetap.
  - Membuat **CM Ticket** dari keluhan teknis atau temuan abnormal saat checklist.
  - Mengisi buku tamu digital (**Form Pengunjung**).
  - Mengelola dan mencatat pengajuan unduh rekaman (**Permohonan Rekaman CCTV**) sesuai izin yang diperoleh.
- **Batasan Akses:**
  - **DILARANG** mengakses papan Kanban Work Order (`assertForbidden`).
  - **DILARANG** melakukan tindakan perbaikan teknisi atau menutup tiket teknisi secara sepihak.
  - **DILARANG** melakukan approval penggantian aset atau mutasi inventory gudang.

### 3.2 CM Technician
- **Tanggung Jawab Utama:**
  - Menerima dan mengeksekusi CM Work Order dan PM Work Order yang ditugaskan.
  - Melakukan investigasi lapangan, diagnosis kerusakan (*root cause*), dan tindakan perbaikan (*action taken*).
  - Mengunggah bukti fisik pekerjaan (*evidence before & after* URL/foto).
  - Mengubah status tiket menjadi **Pending** jika menghadapi kendala suku cadang atau izin, dengan **alasan wajib** dan tindak lanjut terukur.
  - Melanjutkan pekerjaan dari Pending menjadi In Progress setelah kendala teratasi.
  - Menyelesaikan dan menutup pekerjaan (*Close*) setelah persyaratan teknis dan pengujian terpenuhi.
  - Mengajukan kebutuhan penggantian perangkat (*Equipment Replacement Request*).
- **Batasan Akses:**
  - **DILARANG** mengakses papan visual Kanban Work Order (Kanban eksklusif untuk Supervisor & SRV Engineer).
  - **DILARANG** menyetujui penggantian peralatan sendiri (*cannot self-approve replacement*).
  - **DILARANG** mengelola data pengguna, konfigurasi shift, atau menghapus tiket secara permanen.

### 3.3 Supervisor
- **Tanggung Jawab Utama:**
  - Melakukan pengawasan seluruh antrean kerja pemeliharaan melalui **Kanban Work Order**.
  - Melakukan review dan memberikan keputusan **Persetujuan Penggantian Perangkat (Equipment Replacement Approval)**.
  - Memonitor pencapaian KPI operasional (*Response Time*, *Resolution Time*, *Pending Aging*).
  - Menugaskan atau mengalihkan Work Order kepada teknisi yang tersedia.
- **Batasan Akses:**
  - Keputusan persetujuan penggantian perangkat tetap berada pada Supervisor.

### 3.4 SRV Engineer
**[CONFIRMED — Hak Akses Khusus Ticketing]**
SRV Engineer memiliki kewenangan penuh (*full authorization*) **KHUSUS pada modul Ticketing**:
- **Kewenangan Penuh Ticketing:**
  - Melihat, mencari, dan memfilter seluruh tiket teknisi (semua antrean).
  - Membuat tiket teknisi dari segala sumber.
  - Mengubah rincian tiket, mengalihkan penugasan (*assign / reassign*).
  - Mengelola status tiket (termasuk *override* status jika terjadi hambatan operasional).
  - Membuka kembali (*reopen*) tiket yang telah ditutup dengan catatan teknis.
  - Menghapus tiket (*soft delete*) dengan alasan wajib tercatat dalam audit trail, serta melakukan pemulihan (*restore*).
  - Mengakses histori teknis dan detail perbaikan.
- **Pengecualian & Batasan Tegas:**
  - **DAPAT** mengakses papan **Kanban Work Order** sesuai keputusan yang telah dikonfirmasi.
  - **TIDAK BERWENANG** menyetujui *Equipment Replacement* (persetujuan penggantian perangkat tetap hak eksklusif Supervisor).
  - **TIDAK OTOMATIS** memiliki akses penuh lintas modul (tidak otomatis dapat mengubah stok gudang tanpa transaksi ledger, tidak dapat mengubah permission sistem sembarangan). Hak akses divalidasi ketat di backend.

### 3.5 Viewer / Reporter & Administrator
- **Viewer / Reporter:** Akses *read-only* terhadap dashboard, riwayat insiden, dan laporan berkala untuk keperluan audit dan manajemen.
- **Administrator:** Pengelolaan infrastruktur teknis, manajemen akun pengguna, backup database, dan konfigurasi master data organisasi.

---

## 4. Role Permission Matrix

Berikut adalah matriks otorisasi backend granular yang diimplementasikan melalui Spatie Laravel Permission:

| Modul / Permission | Operator CCTV | CM Technician | Supervisor | SRV Engineer | Viewer / Reporter |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** | | | | | |
| `dashboard.view` | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Incident Log** | | | | | |
| `incidents.view` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `incidents.create` | ✅ | ❌ | ✅ | ✅ | ❌ |
| `incidents.update` | ✅ | ❌ | ✅ | ✅ | ❌ |
| `incidents.escalate-to-cm` | ✅ | ❌ | ✅ | ✅ | ❌ |
| `incident-reports.view` | ✅ | ❌ | ✅ | ✅ | ✅ |
| `incident-reports.generate` | ✅ | ❌ | ✅ | ✅ | ❌ |
| **Shift & Readiness** | | | | | |
| `shifts.view` | ✅ | ❌ | ✅ | ✅ | ✅ |
| `shifts.manage` | ❌ | ❌ | ✅ | ❌ | ❌ |
| `shift-handovers.view` | ✅ | ❌ | ✅ | ✅ | ❌ |
| `shift-handovers.create` | ✅ | ❌ | ❌ | ❌ | ❌ |
| `shift-handovers.submit` | ✅ | ❌ | ❌ | ❌ | ❌ |
| `shift-handovers.accept` | ✅ | ❌ | ❌ | ❌ | ❌ |
| `readiness-checks.view` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `readiness-checks.create` | ✅ | ❌ | ❌ | ❌ | ❌ |
| `readiness-checks.verify` | ✅ | ❌ | ✅ | ❌ | ❌ |
| **CM Ticket (Ticketing)** | | | | | |
| `technician-tickets.view` | ✅ (My) | ✅ (Queue) | ✅ (All) | ✅ (Full) | ✅ (Read) |
| `technician-tickets.create` | ✅ | ✅ | ✅ | ✅ | ❌ |
| `technician-tickets.execute` | ❌ | ✅ | ❌ | ✅ | ❌ |
| `technician-tickets.close` | ❌ | ✅ | ✅ | ✅ | ❌ |
| `technician-tickets.assign` | ❌ | ❌ | ✅ | ✅ | ❌ |
| `technician-tickets.reopen` | ❌ | ❌ | ✅ | ✅ | ❌ |
| `technician-tickets.delete` | ❌ | ❌ | ❌ | ✅ | ❌ |
| `technician-tickets.restore` | ❌ | ❌ | ❌ | ✅ | ❌ |
| `technician-tickets.manage` | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Work Orders & Kanban** | | | | | |
| `work-orders.view` | ✅ (Ref) | ✅ | ✅ | ✅ | ✅ |
| `work-orders.create` | ❌ | ❌ | ✅ | ✅ | ❌ |
| `work-orders.execute` | ❌ | ✅ | ❌ | ❌ | ❌ |
| `work-orders.assign` | ❌ | ❌ | ✅ | ✅ | ❌ |
| `kanban.view` | ⛔ **FORBIDDEN** | ⛔ **FORBIDDEN** | ✅ **ALLOWED** | ✅ **ALLOWED** | ⛔ **FORBIDDEN** |
| **PM Schedules** | | | | | |
| `pm-schedules.view` | ❌ | ✅ | ✅ | ✅ | ✅ |
| `pm-schedules.manage` | ❌ | ❌ | ✅ | ✅ | ❌ |
| **Equipment Replacement**| | | | | |
| `replacement.request` | ❌ | ✅ | ✅ | ✅ | ❌ |
| `replacement.approve` | ❌ | ❌ | ✅ **EXCLUSIVE** | ❌ **FORBIDDEN** | ❌ |
| `damages.inspect` | ❌ | ✅ | ✅ | ❌ | ❌ |
| `damages.scrap` | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Inventory & Assets** | | | | | |
| `assets.view` | ✅ (Ref) | ✅ | ✅ | ✅ | ✅ |
| `assets.manage` | ❌ | ❌ | ✅ | ❌ | ❌ |
| `items.view` | ❌ | ✅ (Ref) | ✅ | ✅ | ✅ |
| `inventory-ledger.view` | ❌ | ❌ | ✅ | ❌ | ✅ |
| `stock-in.post` / `stock-out.post` | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Visitor & CCTV Footage** [Phase 2] | | | | | |
| `visitor-log.view` / `create` | ✅ | ❌ | ✅ | ✅ | ✅ |
| `footage-requests.view` / `create` | ✅ | ❌ | ✅ | ✅ | ✅ |
| `footage-requests.process` | ✅ | ❌ | ✅ | ✅ | ❌ |

---

## 5. Use Case Tables

### UC-01: Pencatatan Log Kejadian Surveillance (Incident Log)
- **Aktor:** Operator CCTV, SRV Engineer
- **Prekondisi:** Pengguna terautentikasi dan memiliki izin `incidents.create`. Shift aktif tercatat.
- **Pemicu:** Pengamat CCTV mendeteksi kejadian keamanan, pelanggaran akses, kecelakaan, atau anomali kamera.
- **Alur Utama:**
  1. Operator membuka halaman **Create Incident Log**.
  2. Sistem mengisi nomor insiden otomatis (`INC-YYYYMMDD-XXXX`), tanggal, waktu, dan shift aktif.
   3. Operator memilih kategori utama dan subkategori, tingkat keparahan, site/lokasi, kamera/perangkat terkait, kronologi, serta tindakan sementara.
   4. Jika terkait permintaan pemeriksaan rekaman, Operator mencatat lokasi footage secara terstruktur: site, area, kamera/kanal, waktu mulai/akhir, dan zona waktu; konten footage tetap berada pada storage yang berizin dan tidak disalin ke laporan tanpa otorisasi.
   5. Operator menautkan stakeholder yang perlu diberi tahu, peran/organisasi, kanal atau referensi kontak yang diizinkan, tingkat eskalasi, alasan, dan waktu notifikasi. Target waktu eskalasi hanya berlaku setelah dikonfigurasi dan disetujui; nilainya tetap TBD.
   6. Sistem memvalidasi input di server dan menyimpan insiden dalam database transaction.
   7. Sistem mencatat event `created` pada tabel `incident_events` dan memulai riwayat eskalasi yang dapat diaudit.
- **Postkondisi:** Insiden tercatat dengan status `OPEN`. Insiden muncul di watchlist pemantauan dan laporan berkala.

### UC-02: Pelaporan CM Ticket dari Keluhan / Temuan Operator
- **Aktor:** Operator CCTV
- **Prekondisi:** Operator menemukan kerusakan hardware (misal: kamera blank screen, NVR storage degraded, switch offline).
- **Pemicu:** Operator mengklik **Create CM Ticket** atau eskalasi dari insiden.
- **Alur Utama:**
  1. Operator mengisi form pelaporan: judul gangguan, kategori kerusakan, prioritas (`LOW`, `MEDIUM`, `HIGH`, `CRITICAL`), aset terdampak, lokasi, dan deskripsi gejala.
  2. Sistem memvalidasi kelengkapan data.
  3. Sistem membuat tiket CM dengan nomor format `CM-YYYY-XXXXX`, status `OPEN`, dan `source_type = OPERATOR_COMPLAINT`.
  4. Sistem otomatis membuat record `work_orders` terkait dengan tipe `CORRECTIVE` dan menghubungkan `ticket_id`.
  5. Audit event `created` dicatat di `ticket_events`.
- **Postkondisi:** Tiket masuk ke antrean **CM Work Queue** teknisi dan muncul di daftar **My Reported Tickets** milik operator.

### UC-03: Otomasi Pembuatan CM Ticket dari Checklist Awal Shift Abnormal
- **Aktor:** Operator CCTV (melalui sistem)
- **Prekondisi:** Operator melakukan **Shift Readiness Check** di awal jam kerja.
- **Pemicu:** Satu atau lebih item checklist ditandai `ABNORMAL` atau `OFFLINE`.
- **Alur Utama:**
  1. Operator menyimpan hasil checklist dengan komponen abnormal beserta catatan detail.
  2. Sistem memeriksa apakah sudah ada tiket aktif (`OPEN`, `IN_PROGRESS`, `PENDING`) untuk lokasi dan komponen tersebut (*Idempotency / De-duplication check*).
  3. **Jika sudah ada tiket aktif:** Sistem menautkan checklist ke tiket yang sudah ada dan mencatat event audit `checklist_linked` tanpa membuat tiket duplikat.
  4. **Jika belum ada tiket aktif:** Sistem membuat `technician_tickets` baru berstatus `OPEN` dengan `source_type = SHIFT_CHECKLIST`, prioritas sesuai komponen, dan menautkannya ke Work Order perbaikan.
- **Postkondisi:** Tiket perbaikan tersedia di antrean teknisi tanpa duplikasi data.

### UC-04: Penanganan Tiket oleh CM Technician (Claim & In Progress)
- **Aktor:** CM Technician
- **Prekondisi:** Tiket berstatus `OPEN`, teknisi terautentikasi dengan izin `technician-tickets.execute`.
- **Alur Utama:**
  1. Teknisi melihat antrean tiket di **CM Work Queue**.
  2. Teknisi mengklik tombol **Claim / Start Work**.
  3. Sistem mengunci baris tiket (`lockForUpdate`), memverifikasi status saat ini adalah `OPEN`.
  4. Sistem memperbarui status menjadi `IN_PROGRESS`, mengisi `assigned_to` dengan ID teknisi, dan mencatat timestamp `started_at` (menandai batas akhir perhitungan **Response Time**).
  5. Record audit `started` disimpan di `ticket_events`.
- **Postkondisi:** Tiket beralih ke antrean **Assigned to Me** milik teknisi.

### UC-05: Transisi Tiket ke Status Pending (Hambatan Operasional)
- **Aktor:** CM Technician
- **Prekondisi:** Tiket berstatus `IN_PROGRESS`.
- **Alur Utama:**
  1. Teknisi menghadapi hambatan fisik (menunggu suku cadang, menunggu izin kerja di area terlarang, cuaca buruk).
  2. Teknisi memilih menu **Mark as Pending**.
  3. Form mewajibkan: Alasan Pending (`TicketPendingReason`), deskripsi kendala, tindakan tindak lanjut yang diperlukan, dan estimasi tanggal follow-up.
  4. Sistem memvalidasi kelengkapan, mengubah status ke `PENDING`, mengisi `pending_at`, `pending_by`, dan mencatat interval waktu pending untuk perhitungan **Pending Aging**.
  5. Audit event `marked_pending` dicatat beserta metadata alasan.
- **Postkondisi:** Tiket berstatus `PENDING`. Timer pengerjaan aktif dihentikan sementara.

### UC-06: Melanjutkan Pekerjaan dari Pending (Resume Work)
- **Aktor:** CM Technician, SRV Engineer
- **Prekondisi:** Tiket berstatus `PENDING`.
- **Alur Utama:**
  1. Kendala teratasi (suku cadang tiba atau izin keluar).
  2. Teknisi mengklik tombol **Resume Work** dan memasukkan catatan resume.
  3. Sistem mengubah status kembali ke `IN_PROGRESS`, menghitung durasi interval pending yang baru saja berakhir, dan menambahkan ke total pending duration tiket.
  4. Audit event `resumed` dicatat di `ticket_events`.
- **Postkondisi:** Tiket aktif kembali dalam pengerjaan teknisi.

### UC-07: Penyelesaian & Penutupan CM Ticket (Close Ticket)
- **Aktor:** CM Technician, Supervisor, SRV Engineer
- **Prekondisi:** Tiket berstatus `IN_PROGRESS`.
- **Alur Utama:**
  1. Teknisi menyelesaikan perbaikan dan membuka form **Close Ticket**.
  2. Form mewajibkan pengisian data teknis:
     - Diagnosis teknis
     - Akar penyebab masalah (*root cause*)
     - Tindakan korektif yang diambil (*action taken*)
     - Penggunaan suku cadang (jika ada)
     - Bukti penyelesaian (*evidence after URL / snapshot*)
     - Rekomendasi teknis
  3. Sistem memvalidasi bahwa seluruh field penyelesaian terisi lengkap.
  4. Sistem memperbarui status tiket menjadi `CLOSED`, mengisi `closed_at`, `closed_by`, dan menghitung **Resolution Time** total.
  5. Work order yang terhubung otomatis disinkronkan menjadi `COMPLETED` / `CLOSED`.
  6. Audit event `closed` dicatat secara permanen.
- **Postkondisi:** Tiket selesai dan ditutup. Metrik MTTR dan Resolution Time diperbarui.

### UC-08: Penggantian Perangkat Rusak (Equipment Replacement Flow)
- **Aktor:** CM Technician, Supervisor
- **Prekondisi:** Komponen hardware (kamera, adapter, switch) rusak permanen dan memerlukan unit baru dari stok.
- **Alur Utama:**
  1. Teknisi membuat pengajuan **Equipment Replacement** dengan merujuk pada Work Order / Tiket CM aktif, memilih aset rusak, tipe perangkat, dan alasan penggantian.
  2. Pengajuan berstatus `PENDING_APPROVAL`.
  3. **Supervisor** menerima notifikasi/daftar persetujuan pada modul **Approval**.
  4. Supervisor meninjau justifikasi dan bukti kerusakan, lalu memberikan keputusan **APPROVE** (atau **REJECT** dengan alasan).
  5. Jika disetujui:
     - Sistem menerbitkan alokasi stok perangkat pengganti dari gudang aktif via transaksi ledger `stock-out`.
     - Asset register memperbarui nomor seri/status unit terpasang.
     - Perangkat lama yang rusak diubah statusnya menjadi `DEFECTIVE` dan wajib diterima ke dalam gudang barang rusak (*damaged-goods holding*).
  6. Seluruh mutasi dicatat dalam `inventory_ledgers`, `asset_logs`, dan `equipment_replacements`.
- **Postkondisi:** Perangkat baru dialokasikan, perangkat lama masuk karantina pemeriksaan gudang rusak, persetujuan Supervisor tercatat valid.

---

## 6. Workflow & Status Transitions

### 6.1 State Machine CM Ticket & CM Work Order

```mermaid
stateDiagram-v2
    [*] --> OPEN: Created from Operator Complaint / Shift Checklist
    OPEN --> IN_PROGRESS: Technician Claim / Start Work (Response Time captured)
    IN_PROGRESS --> PENDING: Obstacle / Waiting Spare Parts (Mandatory Reason)
    PENDING --> IN_PROGRESS: Resume Work (Interval added to Pending Aging)
    IN_PROGRESS --> CLOSED: Completed with Diagnosis, Action & Evidence (Resolution Time captured)
    CLOSED --> IN_PROGRESS: Reopened by SRV Engineer / Supervisor (Mandatory Reason)
    OPEN --> CLOSED: Rejected / Voided by SRV Engineer
```

### 6.2 Tabel Validasi Transisi Status Tiket

| Status Awal | Status Target | Aktor yang Berwenang | Syarat / Guard Condition | Efek Samping Sistem |
| :--- | :--- | :--- | :--- | :--- |
| `[NULL]` | `OPEN` | Operator, Technician, SRV Engineer | Judul, kategori, prioritas valid. | Mengisi `reported_at`, buat nomor tiket `CM-YYYY-XXXXX`, sinkron ke WO. |
| `OPEN` | `IN_PROGRESS` | CM Technician, SRV Engineer | Tiket belum di-claim atau di-assign. | Set `started_at = now()`, hitung **Response Time**, kunci penugasan. |
| `IN_PROGRESS` | `PENDING` | CM Technician, SRV Engineer | Alasan pending wajib, rencana tindak lanjut wajib. | Set `pending_at = now()`, mulai pencatatan interval pending. |
| `PENDING` | `IN_PROGRESS` | CM Technician, SRV Engineer | Catatan resume terisi. | Hitung selisih interval pending, akumulasi ke `pending_aging_hours`. |
| `IN_PROGRESS` | `CLOSED` | CM Technician, Supervisor, SRV Engineer | Diagnosis, root cause, action taken, dan evidence after wajib terisi. | Set `closed_at = now()`, hitung **Resolution Time**, tutup WO terhubung. |
| `CLOSED` | `IN_PROGRESS` | SRV Engineer, Supervisor | Alasan pembukaan kembali (*reopen_reason*) wajib diisi. | Set `reopened_at = now()`, increment counter `reopened_count`, catat audit. |
| `ANY` | `[SOFT_DELETED]`| SRV Engineer (Eksklusif) | `delete_reason` wajib diisi minimal 10 karakter. | Set `deleted_at = now()`, `deleted_by = auth()->id()`. Data disembunyikan. |

### 6.3 Incident Management, Stakeholder Escalation, and Footage Reference

Incident Log tetap terpisah dari CM Ticket/Work Order. Setiap insiden memiliki kategori utama, subkategori, severity, site/lokasi, waktu deteksi, kronologi, tindakan, pemilik tindak lanjut, serta riwayat status dan eskalasi. Kategori utama yang dapat dikonfigurasi meliputi keamanan, keselamatan, operasional, dan teknis; subkategori mencakup jenis gangguan yang relevan seperti kamera offline, kehilangan video, tampering, kegagalan storage, jaringan, dan daya. Perubahan taksonomi dicatat dan tidak mengubah klasifikasi historis.

Eskalasi stakeholder mencatat stakeholder/organisasi, peran, level, alasan, aktor, waktu, kanal atau referensi komunikasi, acknowledgement, tindak lanjut, dan hasil. Eskalasi dapat berulang dan setiap percobaan disimpan sebagai event append-only. Matriks penerima, level, serta target waktu eskalasi harus dapat dikonfigurasi; nilai target waktu tetap **TBD** sampai disahkan. Eskalasi teknis ke CM dibuat sebagai CM Ticket terpisah yang ditautkan ke incident, lalu mengikuti relasi ticket/work order yang berlaku.

Referensi footage mencatat site, area, kamera/kanal, rentang waktu, zona waktu, dan ID referensi storage/request bila tersedia. Akses, ekspor, dan pengungkapan footage mengikuti izin khusus serta audit trail. Laporan PDF insiden memuat filter/periode, kategori, lokasi, metrik, waktu pembuatan dan pembuat laporan; hanya memuat metadata atau tautan berizin, tidak menyematkan rekaman mentah secara default.

### 6.4 Dynamic Team Assignment and Shift Handover

Sistem mendukung empat tim operasional. Identitas tim tidak menetapkan roster orang, hari kerja, jam mulai, atau durasi shift secara permanen. Penugasan operator serta waktu mulai/selesai aktual dicatat pada jadwal/shift yang dapat diubah oleh pihak berwenang. Handover menghubungkan shift/tim keluar dan masuk yang benar-benar berurutan, operator penyerah dan penerima, checklist, insiden terbuka yang dibawa, catatan, waktu submit/accept, dan event audit. Sistem menolak handover diri sendiri kecuali jalur darurat yang beralasan dan diaudit. Kesenjangan cakupan dan aturan jadwal/roster adalah konfigurasi operasional; jangan mengarang jadwal atau jumlah personel.

Work Order CM dan PM menggunakan lifecycle status kanonis serta validasi transisi di backend. Teknisi mencatat hasil, diagnosis/aktivitas, waktu, parts, dan bukti penyelesaian; penyelesaian teknis dan penutupan administratif adalah peristiwa yang dapat dibedakan. Work Order hanya ditutup setelah checklist wajib terpenuhi dan verifikasi Supervisor bila diwajibkan kebijakan. Penutupan memperbarui tiket atau jadwal PM terkait secara konsisten dan mencatat aktor, timestamp, hasil verifikasi, serta audit event. Reopen mempertahankan riwayat penutupan terdahulu.

### 6.5 State Machine Incident Log

```mermaid
stateDiagram-v2
    [*] --> OPEN: Incident Logged by Operator
    OPEN --> INVESTIGATING: Review by Security / Operator
    INVESTIGATING --> RESOLVED: Follow-up action completed
    RESOLVED --> CLOSED: Log confirmed & archived
```

---

## 7. Business Rules (Aturan Bisnis Utama)

- **BR-01 (Strict Role Kanban Access):** Papan Kanban Work Order **hanya dapat diakses oleh Supervisor dan SRV Engineer**. Operator CCTV dan CM Technician dilarang mengakses Kanban melalui navigasi, route web, maupun JSON API.
- **BR-02 (Separation of Incident & CM Ticket):** Incident Log dan CM Ticket tidak boleh digabung dalam tabel, navigasi, atau pelaporan yang sama. Incident Log merekam pengamatan pemantauan, sedangkan CM Ticket menangani perbaikan fisik perangkat.
- **BR-03 (Supervisor Exclusive Replacement Approval):** Penggantian perangkat (*Equipment Replacement*) **wajib memperoleh persetujuan Supervisor**. SRV Engineer, Teknisi, maupun Operator tidak berhak menyetujui penggantian peralatan.
- **BR-04 (SRV Engineer Ticketing Authorization Scope):** Full authorization bagi SRV Engineer dibatasi secara ketat pada modul **Ticketing**. Otorisasi penuh pada tiket tidak memberikan hak bypass persetujuan aset atau penghapusan audit log.
- **BR-05 (Automatic CM Ticket De-duplication):** Temuan abnormal pada Shift Readiness Check secara otomatis membuat CM Ticket. Jika sudah ada tiket berstatus aktif (`OPEN`, `IN_PROGRESS`, `PENDING`) pada lokasi dan komponen yang sama, sistem wajib menautkan temuan ke tiket yang sudah ada tanpa membuat record duplikat.
- **BR-06 (Work Order Idempotency):** Setiap pembuatan CM Ticket otomatis membuat 1 CM Work Order dengan relasi `1-to-1` atau `1-to-many` yang terikat foreign key. Percobaan submit ulang request yang sama tidak boleh menghasilkan Work Order ganda.
- **BR-07 (Mandatory Pending Reason):** Perubahan status menjadi `PENDING` wajib menyertakan alasan (`TicketPendingReason`), rincian hambatan, dan rencana tindak lanjut.
- **BR-08 (Mandatory Technical Resolution on Closure):** Teknisi tidak dapat menutup tiket berstatus `IN_PROGRESS` menjadi `CLOSED` sebelum mengisi form teknis (*diagnosis, root cause, action taken, evidence after*).
- **BR-09 (Immutable Inventory Ledger):** Nilai stok inventaris tidak boleh diedit secara langsung (*direct update column*). Setiap penambahan, pengurangan, atau alokasi wajib melalui transaksi mutasi bertanda tangan dengan record pada `inventory_ledgers`.
- **BR-10 (Damaged Equipment Receiving):** Perangkat lama yang diganti wajib dicatat masuk ke gudang/area karantina barang rusak (*damaged-goods holding*) untuk dilakukan inspeksi kelayakan sebelum ditentukan apakah akan diperbaiki (*repair*) atau dihapus (*disposal*).
- **BR-11 (Immutable Audit Events):** Catatan log aktivitas pada tabel `ticket_events`, `work_order_events`, dan `incident_events` bersifat *read-only* (*append-only*). Pengguna tidak dapat mengedit atau menghapus riwayat audit.
- **BR-12 (Soft Deletion Auditability):** Penghapusan tiket teknisi hanya dapat dilakukan oleh SRV Engineer menggunakan mekanisme *soft delete*. Penghapusan wajib mencatat aktor (`deleted_by`), timestamp, dan alasan penghapusan (`delete_reason`).

---

## 8. Data Model & Entity Relationships

### 8.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ TECHNICIAN_TICKETS : "reports / assigned / closes"
    USERS ||--o{ TICKET_EVENTS : "acts_on"
    USERS ||--o{ WORK_ORDERS : "executes"
    USERS ||--o{ INCIDENTS : "logs"
    USERS ||--o{ SHIFT_HANDOVERS : "hands_over / accepts"
    
    SHIFTS ||--o{ SHIFT_HANDOVERS : "governs"
    SHIFTS ||--o{ INCIDENTS : "occurred_during"
    
    LOCATIONS ||--o{ ASSETS : "houses"
    LOCATIONS ||--o{ TECHNICIAN_TICKETS : "occurs_at"
    LOCATIONS ||--o{ INCIDENTS : "located_at"
    LOCATIONS ||--o{ OPERATOR_READINESS_CHECKS : "verified_at"
    
    INCIDENTS ||--o{ INCIDENT_EVENTS : "records"
    INCIDENTS ||--o{ TECHNICIAN_TICKETS : "may_escalate_to"
    
    OPERATOR_READINESS_CHECKS ||--o{ OPERATOR_READINESS_ITEMS : "contains"
    OPERATOR_READINESS_ITEMS ||--o{ TECHNICIAN_TICKETS : "generates"
    
    TECHNICIAN_TICKETS ||--o{ TICKET_EVENTS : "tracks"
    TECHNICIAN_TICKETS ||--|| WORK_ORDERS : "links_to"
    
    WORK_ORDERS ||--o{ WORK_ORDER_EVENTS : "tracks"
    WORK_ORDERS ||--o{ EQUIPMENT_REPLACEMENTS : "requires"
    
    ASSETS ||--o{ EQUIPMENT_REPLACEMENTS : "replaces"
    ASSETS ||--o{ ASSET_LOGS : "logs"
    
    ITEMS ||--o{ STOCK_BALANCES : "stocked_as"
    WAREHOUSES ||--o{ STOCK_BALANCES : "stores"
    WAREHOUSES ||--o{ INVENTORY_LEDGERS : "transacts"
```

### 8.2 Struktur Skema Data Inti

#### `technician_tickets` (CM Technical Ticketing)
- `id`: BIGINT UNSIGNED, Primary Key, Auto Increment
- `ticket_number`: VARCHAR(50), Unique, Indexed (format `CM-YYYY-XXXXX`)
- `source_type`: VARCHAR(40), Indexed (`OPERATOR_COMPLAINT`, `SHIFT_CHECKLIST`)
- `reporter_id`: FOREIGN KEY -> `users.id`
- `reported_at`: TIMESTAMP, NOT NULL
- `location_id`: FOREIGN KEY -> `locations.id`, Nullable
- `asset_id`: FOREIGN KEY -> `assets.id`, Nullable
- `incident_id`: FOREIGN KEY -> `incidents.id`, Nullable
- `readiness_check_id`: FOREIGN KEY -> `operator_readiness_checks.id`, Nullable
- `readiness_item_id`: FOREIGN KEY -> `operator_readiness_items.id`, Nullable
- `work_order_id`: FOREIGN KEY -> `work_orders.id`, Nullable
- `category`: VARCHAR(150), NOT NULL
- `priority`: VARCHAR(20), NOT NULL (`low`, `medium`, `high`, `critical`)
- `impact`: VARCHAR(30), Nullable
- `title`: VARCHAR(255), NOT NULL
- `description`: TEXT, NOT NULL
- `status`: VARCHAR(30), NOT NULL, Indexed (`open`, `in_progress`, `pending`, `closed`)
- `assigned_to`: FOREIGN KEY -> `users.id`, Nullable
- `started_at`: TIMESTAMP, Nullable
- `pending_reason`: VARCHAR(100), Nullable
- `pending_description`: TEXT, Nullable
- `required_follow_up_action`: TEXT, Nullable
- `expected_follow_up_date`: DATE, Nullable
- `pending_at`: TIMESTAMP, Nullable
- `pending_by`: FOREIGN KEY -> `users.id`, Nullable
- `diagnosis`: TEXT, Nullable
- `root_cause`: TEXT, Nullable
- `action_taken`: TEXT, Nullable
- `evidence_before_url`: VARCHAR(255), Nullable
- `evidence_after_url`: VARCHAR(255), Nullable
- `spare_parts_used`: TEXT, Nullable
- `recommendations`: TEXT, Nullable
- `closed_at`: TIMESTAMP, Nullable
- `closed_by`: FOREIGN KEY -> `users.id`, Nullable
- `reopened_at`: TIMESTAMP, Nullable
- `reopened_by`: FOREIGN KEY -> `users.id`, Nullable
- `reopen_reason`: TEXT, Nullable
- `deleted_at`: TIMESTAMP (SoftDeletes), Nullable
- `deleted_by`: FOREIGN KEY -> `users.id`, Nullable
- `delete_reason`: TEXT, Nullable
- `created_at`, `updated_at`: TIMESTAMP

#### `ticket_events` (Immutable Audit Trail)
- `id`: BIGINT UNSIGNED, Primary Key
- `ticket_id`: FOREIGN KEY -> `technician_tickets.id`, Cascade Delete
- `actor_id`: FOREIGN KEY -> `users.id`, Nullable
- `event_type`: VARCHAR(50), NOT NULL (`created`, `started`, `marked_pending`, `resumed`, `closed`, `reopened`, `deleted`, `restored`, `assigned`)
- `from_status`: VARCHAR(30), Nullable
- `to_status`: VARCHAR(30), Nullable
- `notes`: TEXT, Nullable
- `metadata`: JSON, Nullable (menyimpan snapshot alasan, durasi interval, dll.)
- `created_at`: TIMESTAMP, NOT NULL

#### `incidents` (Surveillance Incident Log)
- `id`: BIGINT UNSIGNED, Primary Key
- `incident_number`: VARCHAR(50), Unique, Indexed (`INC-YYYYMMDD-XXXX`)
- `occurred_at`: TIMESTAMP, NOT NULL
- `shift_id`: FOREIGN KEY -> `shifts.id`
- `location_id`: FOREIGN KEY -> `locations.id`, Nullable
- `reporter_id`: FOREIGN KEY -> `users.id`
- `type`: VARCHAR(50), NOT NULL (Enum `IncidentType`)
- `severity`: VARCHAR(20), NOT NULL (Enum `IncidentSeverity`)
- `title`: VARCHAR(255), NOT NULL
- `description`: TEXT, NOT NULL
- `equipment_ref`: VARCHAR(150), Nullable
- `action_taken`: TEXT, Nullable
- `status`: VARCHAR(30), NOT NULL (`open`, `investigating`, `resolved`, `closed`)
- `created_at`, `updated_at`: TIMESTAMP

---

## 9. API & Integrasi

Seluruh endpoint diproteksi oleh middleware autentikasi session (`auth`, `active`) dan authorization permission Spatie.

### 9.1 Endpoint Utama Ticketing & Maintenance

| Method | Endpoint | Authorization | Fungsi & Return |
| :--- | :--- | :--- | :--- |
| `GET` | `/technician-tickets` | `technician-tickets.view` | Listing tiket dengan filter antrean (`queue=open_queue|my_queue|my_reported`). |
| `POST` | `/technician-tickets` | `technician-tickets.create` | Membuat tiket CM baru. Auto-generate Work Order. |
| `GET` | `/technician-tickets/{ticket}`| `technician-tickets.view` | Detail tiket, audit trail event, dan histori teknis. |
| `POST` | `/technician-tickets/{ticket}/start` | `technician-tickets.execute` | Claim tiket (`OPEN` &rarr; `IN_PROGRESS`), record `started_at`. |
| `POST` | `/technician-tickets/{ticket}/pending` | `technician-tickets.execute` | Mengubah status ke `PENDING`. Validasi alasan & rencana. |
| `POST` | `/technician-tickets/{ticket}/resume` | `technician-tickets.execute` | Melanjutkan pekerjaan (`PENDING` &rarr; `IN_PROGRESS`). |
| `POST` | `/technician-tickets/{ticket}/close` | `technician-tickets.close` | Menyelesaikan tiket (`IN_PROGRESS` &rarr; `CLOSED`). Validasi diagnosis & bukti. |
| `POST` | `/technician-tickets/{ticket}/reopen` | `technician-tickets.reopen`| Membuka kembali tiket (`CLOSED` &rarr; `IN_PROGRESS`). Wajib alasan. |
| `DELETE`| `/technician-tickets/{ticket}` | `technician-tickets.delete`| Soft delete tiket dengan alasan wajib. |
| `POST` | `/technician-tickets/{id}/restore` | `technician-tickets.restore`| Memulihkan tiket yang di-soft-delete. |

### 9.2 Endpoint Kanban Work Order

| Method | Endpoint | Authorization | Batasan Hak Akses |
| :--- | :--- | :--- | :--- |
| `GET` | `/kanban` | `kanban.view` | Web view board Kanban. **Strictly Supervisor & SRV Engineer**. |
| `GET` | `/kanban/work-orders` | `kanban.view` | JSON representation kolom status dan kartu WO. |
| `POST` | `/kanban/work-orders/{wo}/transition` | `work-orders.assign` | Memindahkan kartu antar kolom status Kanban. |

---

## 10. KPI dan SLA

### 10.1 Definisi Metrik Durasi yang Wajib Dicatat **[CONFIRMED]**
Sistem mengumpulkan dan menghitung tiga metrik operasional secara otomatis dari data transaksi riil:

#### 1. Response Time
- **Definisi:** Rentang waktu antara tiket pertama kali dibuat/dilaporkan hingga penanganan awal oleh teknisi tercatat dalam sistem.
- **Rumus & Timestamp:**
  $$\text{Response Time} = \text{Timestamp First Started / Claimed} - \text{Timestamp Ticket Reported}$$
- **Data Marker:** `technician_tickets.started_at` - `technician_tickets.reported_at`.

#### 2. Resolution Time
- **Definisi:** Rentang waktu antara tiket pertama kali dibuat hingga penyelesaian teknis dan penutupan tiket terverifikasi.
- **Rumus & Timestamp:**
  $$\text{Resolution Time} = \text{Timestamp Ticket Closed} - \text{Timestamp Ticket Reported}$$
- **Data Marker:** `technician_tickets.closed_at` - `technician_tickets.reported_at`.
- **Aturan Reopen:** Jika tiket dibuka kembali oleh SRV Engineer, riwayat interval resolusi pertama tetap tersimpan di `ticket_events` untuk audit kepatuhan.

#### 3. Pending Aging
- **Definisi:** Total durasi kumulatif ketika tiket atau pekerjaan berada dalam status `PENDING` (hambatan suku cadang atau izin kerja).
- **Rumus:** Akumulasi penjumlahan dari setiap interval `(resumed_at - pending_at)` yang sah.
- **Penyimpanan:** Disimpan dalam jam (*hours*) pada agregasi pelaporan dengan presisi 1 desimal.

### 10.2 Incident KPI dan Kategori

Dashboard dan laporan insiden menyediakan jumlah insiden menurut kategori utama/subkategori, severity, site/lokasi, kamera/perangkat, tim/shift aktual, dan periode; rasio eskalasi ke stakeholder/CM; serta Mean Time to Escalate (MTTE) dari waktu deteksi ke event eskalasi pertama. Definisi, pembilang/penyebut, filter, zona waktu, dan perlakuan data tidak lengkap ditampilkan bersama metrik. Hanya timestamp aktual yang digunakan. KPI ini tidak menyiratkan target SLA. Laporan insiden dapat diekspor ke PDF dengan kontrol akses dan jejak pembuat/filter/periode.

### 10.3 Status Target SLA **[TBD]**
> [!IMPORTANT]
> **Status Target SLA saat ini adalah TBD (To Be Determined).**
> Sistem mencatat data waktu aktual dan kalkulasi durasi secara objektif, tetapi **TIDAK MENGARANG**:
> - Batas maksimal response time (misal: "wajib 15 menit" = *belum diputuskan*).
> - Batas maksimal resolution time atau MTTR target.
> - Batas maksimal pending aging.
> - Kalender kerja (apakah 24/7 atau hari kerja jam 08.00-17.00).
> - Persentase pencapaian SLA atau penalti pelanggaran.
>
> Target SLA akan ditambahkan melalui konfigurasi sistem di masa depan setelah disepakati secara resmi oleh pemilik sistem.

---

## 11. Audit Trail dan Keamanan

1. **Backend Authorization Guards:** Penyembunyian elemen UI bukan merupakan mekanisme keamanan tunggal. Setiap aksi mutasi state, API endpoint, dan form request wajib divalidasi oleh Policy/Gate di sisi backend.
2. **Session Authentication & Active-User Middleware:** Autentikasi menggunakan session native Laravel yang diperkuat middleware `ActiveUserMiddleware`. Pengguna nonaktif otomatis dikeluarkan dari session.
3. **Structured Audit Events:** Setiap transisi siklus hidup tiket, insiden, work order, dan serah terima shift dicatat pada tabel audit khusus dengan mencatat: `actor_id`, `event_type`, `from_status`, `to_status`, `notes`, `metadata`, dan `created_at`.
4. **Soft Delete Auditing:** Record tiket teknisi yang dihapus tidak langsung hilang dari database. Sistem menyimpan timestamp `deleted_at`, ID eksekutor `deleted_by`, dan teks alasan `delete_reason`.
5. **No Secrets in Source:** File `.env.example` hanya berisi placeholder. Tidak ada kredensial, token API, atau password yang disimpan dalam repository.

---

## 12. UI/UX Guidelines

- **Arah Desain Visual:** Mengadopsi prinsip *Notion-inspired clarity* yang dipadukan dengan *Enterprise Operational density*.
- **Palet Warna:**
  - Background Canvas: Slate Dark (`#0f172a` / `#1e293b`) untuk mode gelap, Neutral White/Slate-50 untuk mode terang.
  - Primary Accent: Operational Orange (`#ea580c` / `rgb(234, 88, 12)`).
  - Status Semantics: Amber untuk `OPEN` / `PENDING`, Blue untuk `IN_PROGRESS`, Emerald untuk `RESOLVED` / `CLOSED`, Purple untuk `ESCALATED`, Red untuk `CRITICAL` / `DELETED`.
- **Kepadatan Informasi (Density):** Balanced — memberikan ruang baca yang cukup untuk tabel monitoring berukuran besar tanpa membuang ruang layar monitor control room.
- **Komponen Standar:**
  - *Page Header:* Judul halaman, deskripsi operasional ringkas, dan tombol aksi primer.
  - *Submenu Tabs:* Tab navigasi cepat antar halaman terkait (misal: *Incident Summary*, *Incident Records*, *Incident Reports*).
  - *KPI Cards:* Kartu ringkasan angka metrik dengan label kapital terstruktur.
  - *Filter Bar:* Form pencarian instan berdasarkan status, kategori, prioritas, lokasi, dan tanggal.

---

## 13. Reports & Analytics

Laporan sistem wajib disajikan secara terpisah untuk mencegah kerancuan data:
1. **Surveillance Incident Reports:** Menganalisis frekuensi kejadian pemantauan, Mean Time to Escalate (MTTE), distribusi kategori kejadian visual, dan ekspor CSV audit.
2. **CM Ticket Reports:** Menganalisis volume pengaduan teknis, kategori kerusakan perangkat, waktu respon, waktu penyelesaian, dan durasi pending.
3. **Maintenance Reports (CM/PM):** Menampilkan perbandingan beban kerja preventif vs korektif dan riwayat pengerjaan teknisi.
4. **Equipment Replacement & Disposition Reports:** Rekapitulasi perangkat rusak yang diganti, unit yang dialokasikan, dan status inspeksi gudang rusak (*repair vs disposal*).
5. **Inventory Movement Reports:** Laporan pergerakan stok barang masuk, keluar, dan penyesuaian melalui *ledger*.
6. **Incident PDF Reports:** Laporan PDF yang dapat dicetak dengan filter/periode, kategori dan severity, site/lokasi, metrik yang definisinya disertakan, waktu pembuatan, identitas pembuat, serta kontrol akses yang sama dengan laporan di aplikasi.

---

## 14. Acceptance Criteria

Penerapan sistem dinyatakan memenuhi standar apabila:
1. Akun **Operator CCTV** memiliki menu mandiri untuk **Incident Log** dan **CM Ticket** serta bersih dari menu perbaikan teknisi (Work Orders, Replacements, dsb.).
2. Operator CCTV dan CM Technician **terbukti diblokir** (`403 Forbidden`) saat mengakses URL atau API Kanban Work Order.
3. Hak akses **SRV Engineer** pada modul selain Ticketing mengikuti batasan role standar (tidak memiliki hak menyetujui *Equipment Replacement*).
4. Persetujuan *Equipment Replacement* **eksklusif** hanya dapat dieksekusi oleh pengguna ber-role **Supervisor**.
5. Sistem mencatat metrik durasi **Response Time**, **Resolution Time**, dan **Pending Aging** tanpa mengarang target SLA fiktif.
6. Checklist awal shift dengan kondisi abnormal otomatis menghasilkan CM Ticket dan kebal terhadap pembuatan tiket ganda (*idempotent*).
7. Transisi status tiket menjadi `PENDING` menolak request jika alasan tidak disertakan.
8. Transisi status tiket menjadi `CLOSED` menolak request jika rincian teknis (*diagnosis, root cause, action taken, evidence after*) belum lengkap.
9. Seluruh pengujian otomatis pada test suite backend (`php artisan test`) lulus 100% tanpa error.

---

## 15. Daftar CONFIRMED, PROPOSED, dan TBD

| No | Komponen / Requirement | Klasifikasi | Dasar Keputusan / Catatan |
| :---: | :--- | :---: | :--- |
| **1** | Pemisahan Akun Operator: Incident Log vs CM Ticket | **CONFIRMED** | Permintaan eksplisit pemilik sistem. Keduanya memiliki lifecycle dan pelaporan berbeda. |
| **2** | Hak Akses Khusus SRV Engineer pada Ticketing | **CONFIRMED** | SRV Engineer memegang *full authorization* hanya pada Ticketing. Tidak berhak approve penggantian aset. |
| **3** | Akses Kanban untuk Supervisor & SRV Engineer | **CONFIRMED** | Dibatasi secara ketat pada backend dan frontend. Operator dan Teknisi dilarang mengakses Kanban. |
| **4** | Persetujuan Supervisor untuk Equipment Replacement | **CONFIRMED** | Pergantian perangkat wajib diverifikasi dan disetujui oleh Supervisor. |
| **5** | Otomasi CM Ticket dari Checklist Shift Abnormal | **CONFIRMED** | Checklist abnormal wajib membuat tiket dengan pengecekan de-duplikasi (*idempotent*). |
| **6** | Relasi Otomatis CM Ticket & CM Work Order | **CONFIRMED** | Tiket CM menghasilkan Work Order perbaikan yang terikat foreign key secara transaksional. |
| **7** | Lifecycle Status CM Ticket: Open &rarr; In Progress &rarr; Pending &rarr; Closed | **CONFIRMED** | Status terdefinisi dengan validasi alasan pending dan bukti penutupan wajib. |
| **8** | Pencatatan Metrik Response Time, Resolution Time, Pending Aging | **CONFIRMED** | Sistem wajib mengumpulkan timestamp aktual untuk menghitung ketiga metrik tersebut. |
| **9** | Status Target Angka SLA dan Batas Waktu | **TBD** | Belum ada target angka atau kalender kerja yang disepakati. Sistem hanya mengumpulkan data aktual. |
| **10**| Kebijakan Retensi Data Form Pengunjung & Rekaman CCTV | **TBD** | Masa simpan riwayat kunjungan dan arsip rekaman CCTV menunggu arahan kepatuhan hukum/klien. |
| **14** | Empat tim operasional dengan penjadwalan dan handover dinamis | **CONFIRMED** | Empat tim tidak dipetakan ke roster atau rentang jam tetap; shift dan serah terima memakai penugasan serta waktu aktual. |
| **11**| Ambang Batas Otorisasi Biaya Disposal Barang Rusak | **TBD** | Batas nilai barang rusak yang dapat di-scrap atau dilelang masih menunggu kebijakan finansial. |
| **12**| Saluran Notifikasi Otomatis (Email / WA / Telegram) | **PROPOSED** | Diusulkan untuk diintegrasikan pada fase lanjutan setelah workflow inti stabil. |
| **13**| Mekanisme Signature Digital Berbasis Kriptografi | **PROPOSED** | Diusulkan untuk audit permohonan rekaman CCTV tingkat tinggi di masa depan. |

---

## 16. Implementation Plan & Current Codebase Audit

### 16.1 Audit Kepatuhan Basis Kode Saat Ini
Berdasarkan audit menyeluruh terhadap kode aktif di workspace `d:\project\surveillance-ops`:

| Area Sistem | Status Kode Saat Ini | Kepatuhan thd Spesifikasi | Tindakan / Penyelarasan |
| :--- | :--- | :---: | :--- |
| **Pemisahan Menu Operator** | Terpisah di Sidebar (`Incident Log` & `CM Ticket`) | **100% COMPLIANT** | Dipertahankan. Halaman summary, records, create, detail, dan reports aktif. |
| **Idempotency Checklist** | `TechnicianTicketService::createFromChecklist` | **100% COMPLIANT** | Menghubungkan ke tiket aktif jika sudah ada untuk lokasi/komponen yang sama. |
| **Audit Trail Tiket** | `TicketEvent` menyimpan metadata JSON | **100% COMPLIANT** | Append-only dan immutable. |
| **Pencatatan KPI Waktu** | `started_at`, `closed_at`, `pending_aging_hours` | **100% COMPLIANT** | Waktu respon, resolusi, dan durasi pending tercatat otomatis. |
| **Akses Kanban Teknisi** | `RolePermissionSeeder` sebelumnya memberi `kanban.view` | **GAP DETECTED** | Selaraskan seeder: hapus `kanban.view` dari Technician agar sesuai aturan ketat BR-01. |
| **Form Pengunjung & Rekaman CCTV** | Belum ada migrasi & controller | **PHASE 2 SCOPE** | Terdaftar dalam spesifikasi formal, siap diimplementasikan pada sprint lanjutan. |

### 16.2 Rencana Pelaksanaan Fase Lanjutan (Phase 2)
1. **Sprint 2.1 (Form Pengunjung):**
   - Pembuatan migration `visitor_logs` (`id`, `visitor_name`, `institution`, `id_card_number`, `destination_room`, `purpose`, `visited_at`, `left_at`, `approver_notes`, `recorded_by`).
   - Implementasi `VisitorLogController`, Form input, dan rekapitulasi buku tamu.
2. **Sprint 2.2 (Permohonan Rekaman CCTV):**
   - Pembuatan migration `cctv_recording_requests` (`request_number`, `applicant_name`, `applicant_department`, `purpose`, `start_time`, `end_time`, `camera_locations`, `supervisor_permission_acknowledged`, `evidence_url`, `status`, `operator_id`).
   - Implementasi alur input, pencatatan izin pimpinan, dan status eksekusi penyerahan footage.

---

## 17. Testing Plan

Pengujian sistem dieksekusi secara otomatis menggunakan PHPUnit dengan fokus pengujian:
1. **Role Boundary Tests (`tests/Feature/OperatorCctvRoleTest.php`, `KanbanAccessBoundaryTest.php`):**
   - Memverifikasi penolakan (`403 Forbidden`) bagi Operator dan Teknisi saat mengakses Kanban.
   - Memverifikasi Operator dapat mengakses Incident Log dan CM Ticket.
2. **Workflow State Machine Tests (`tests/Feature/TechnicianTicketWorkflowTest.php`):**
   - Menguji transisi status sah: `OPEN` &rarr; `IN_PROGRESS` &rarr; `PENDING` &rarr; `IN_PROGRESS` &rarr; `CLOSED`.
   - Menguji penolakan transisi ilegal dan ketiadaan alasan pending.
   - Menguji pembukaan kembali tiket (*reopen*) oleh SRV Engineer.
   - Menguji *soft delete* tiket yang mencatat alasan penghapusan.
3. **Idempotency & Concurrency Tests:**
   - Memastikan pengiriman ganda checklist abnormal tidak menghasilkan tiket ganda.
   - Memastikan transaksi stok inventaris bebas dari *race condition* melalui `lockForUpdate`.

---

## 18. Risks & Open Questions

### 18.1 Risiko Teknis & Operasional
1. **Risiko Retensi File Lampiran (Bukti Gambar/Footage):**
   - *Mitigasi:* Menggunakan URL referensi atau storage object dengan masa retensi yang terpisah dari database utama agar ukuran database tidak membengkak.
2. **Risiko Ketidakjelasan Target SLA:**
   - *Mitigasi:* Sistem menampilkan statistik waktu rata-rata aktual (*Mean Time*) tanpa menampilkan badge "SLA Breached" atau persentase pemenuhan sebelum target resmi disahkan pemilik sistem.

### 18.2 Pertanyaan Terbuka (*Open Decisions for System Owner*)

- Jadwal aktual, aturan cakupan, dan hak konfigurasi roster empat tim perlu disepakati oleh pemilik operasi; sistem tidak menetapkan jam/roster default.
- Matriks stakeholder/level eskalasi, kanal komunikasi, dan target waktu eskalasi menunggu persetujuan.
- Retensi metadata insiden, referensi footage, laporan PDF, dan lampiran menunggu kebijakan privasi/kepatuhan.
1. Berapa lama batas retensi data riwayat serah terima shift dan rekaman log insiden sebelum diarsipkan?
2. Apakah permohonan rekaman CCTV memerlukan fitur upload file surat tugas resmi langsung di sistem atau cukup checkbox konfirmasi izin pimpinan?
3. Apakah diperlukan notifikasi webhook (seperti Telegram atau WhatsApp Group) saat tiket berprioritas `CRITICAL` diterbitkan?

---
*Dokumen ini merupakan Master Specification resmi yang menjadi pedoman tunggal implementasi teknis dan verifikasi kualitas aplikasi SRV Operation.*
