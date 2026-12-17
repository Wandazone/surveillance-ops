# Project Overview: SRV Operation (`surveillance-ops`)

> **Enterprise Surveillance Operations, Control Room Logging, Corrective & Preventive Maintenance, Equipment Replacement, Asset Tracking, Inventory Ledger, and Footage / Room Access Management**

Dokumen ini merupakan ringkasan teknis dan fungsional **SRV Operation** yang diverifikasi langsung terhadap source code repository.

---

## 1. Ringkasan Proyek

**SRV Operation** adalah aplikasi web operasional enterprise untuk mengelola siklus kerja harian **CCTV Control Room** dan **pemeliharaan infrastruktur surveillance** secara terintegrasi, aman, dan ter-audit (*auditable*).

Sistem ini menyatukan dua domain departemen yang berkolaborasi tanpa saling memblokir (*integrated records, independent workflows*):
- **Security Department (Surveillance Operations):** pemantauan control room, pencatatan *Incident Log*, koordinasi stakeholder, checklist kesiapan shift (*Readiness Check*), serah terima shift (*Shift Handover*), pengelolaan permohonan rekaman (*Footage Request*), dan akses ruang operator (*Room Access & Visit Log*).
- **IT Department (Technical Surveillance Management):** diagnosis teknis, antrean *Corrective Maintenance (CM) Ticket*, eksekusi *Work Order (CM & PM)*, papan *Kanban*, penjadwalan *Preventive Maintenance (PM)*, penggantian perangkat rusak (*Equipment Replacement* + alur gudang barang rusak), *Asset Tracking*, serta *Inventory Ledger*.

---

## 2. Technology Stack (Aktual di Repository)

| Lapisan | Teknologi & Versi | Sumber |
| :--- | :--- | :--- |
| **Runtime** | PHP `^8.3` | `composer.json` |
| **Backend Framework** | Laravel Framework `^13.17` | `composer.json` |
| **Authorization (RBAC)** | `spatie/laravel-permission` `^8.3` + Laravel Policies | `composer.json`, `app/Policies/` |
| **Frontend Templating** | Blade Components & Layouts (`resources/views/`) | `resources/views/` |
| **Frontend Interactivity** | Alpine.js `^3.17.5` (live polling, filter, theme/sidebar state) | `package.json`, `resources/js/app.js` |
| **Styling & Build** | Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), Vite `^8.0.0` | `package.json`, `resources/css/app.css` |
| **Typography** | Plus Jakarta Sans (heading) & Inter (body / `tabular-nums`) | `resources/css/app.css` |
| **Database** | SQLite (default dev/test `:memory:`), MariaDB / PostgreSQL ready | `phpunit.xml`, `database/migrations/` |
| **Testing & Code Quality** | PHPUnit `^12.5.12`, Laravel Pint `^1.27`, Laravel Pail `^1.2.5` | `composer.json` |

---

## 3. Arsitektur & Prinsip Desain Sistem

1. **Thin Controllers, Domain Logic di Service Layer:** Seluruh aturan bisnis, validasi transisi status, dan kalkulasi KPI ditempatkan pada **18 service classes** di `app/Services/`.
2. **Transaksi Database ACID:** Mutasi kritis (persetujuan penggantian perangkat, perpindahan stok inventaris, perubahan status aset, eskalasi insiden/tiket, dan serah terima shift) dijalankan dalam `DB::transaction()`.
3. **Immutable Audit Trail (*Append-Only*):** Perubahan status dan aksi bisnis penting dicatat permanen melalui tabel event khusus (`work_order_events`, `ticket_events`, `incident_events`, `asset_logs`, `inventory_ledgers`, `footage_request_events`, `room_access_request_events`, `room_visit_log_events`, `handover_corrections`).
4. **Strict Server-Side Authorization:** Setiap route dilindungi middleware `auth`, `active` (`EnsureUserIsActive`), serta `permission:*` dan Policy (default-deny).
5. **Scheduled Automation:** Perintah Artisan `pm:generate-work-orders` (`GeneratePmWorkOrdersCommand`) dijadwalkan berjalan otomatis setiap hari pukul `00:05` (`routes/console.php`) untuk menghasilkan PM Work Order dari jadwal aktif.

### Alur Integrasi Antar Modul

```mermaid
flowchart TD
    Public["Public Portal\n(/public/access-request)"] --> RoomAccess["Room Access & Visit Log"]
    ShiftOps["Shift Teams, Roster\n& Integrated Handover"] --> Readiness["Operator Readiness Check"]
    ShiftOps --> Incidents["Incident Log & Stakeholders"]
    ShiftOps --> Footage["CCTV Footage Requests"]

    Readiness -- "Abnormal Finding" --> CMTicket["CM Technician Tickets"]
    Incidents -- "Escalate to CM" --> CMTicket
    Incidents -- "Direct Escalation" --> WorkOrders["Work Orders (CM & PM)"]
    PMSched["PM Schedules\n(Daily 00:05 Auto-Gen)"] --> WorkOrders
    CMTicket -- "Escalate" --> WorkOrders

    WorkOrders --> Kanban["Kanban Board\n(Supervisor / SRV Engineer)"]
    WorkOrders -- "Hardware Failure" --> Replacement["Equipment Replacement\n& Supervisor Approval"]
    Replacement --> Inventory["Inventory Ledger &\nDamaged Goods Inspection"]
    Replacement --> Assets["Asset Tracking & Logs"]

    WorkOrders --> Dashboard["Operational Command Center\n(Live KPI, Queue & Audit Timeline)"]
    Incidents --> Dashboard
    CMTicket --> Dashboard
    RoomAccess --> Reports["Operational & Maintenance\nReports (CSV / Excel / PDF)"]
    Footage --> Reports
    WorkOrders --> Reports
    Incidents --> Reports
```

---

## 4. Peta Modul Aktif (Terverifikasi di `routes/web.php`)

| Modul | Route Utama | Controller | Service Utama | Ringkasan Fitur |
| :--- | :--- | :--- | :--- | :--- |
| **Operational Command Center** | `/dashboard`, `/dashboard/live-data` | `DashboardController` | `OperationalCommandCenterService` | Dashboard berbasis persona (Engineer, Executive Security, Operator, Technician), KPI ter-deduplikasi, polling live AJAX, filter multi-modul, dan Global Activity Timeline. |
| **Kanban Work Order** | `/kanban`, `/kanban/work-orders` | `KanbanController` | `WorkOrderService` | Papan siklus Work Order CM lintas status dengan transisi cepat. Terbatas ketat hanya untuk **Supervisor / SRV Engineer**. |
| **Incident Log** | `/incidents`, `/incidents/summary` | `IncidentController` | `IncidentService` | Pencatatan insiden surveillance, manajemen stakeholder, status ketersediaan rekaman, verifikasi operasional, dan eskalasi ke CM. |
| **Shift Teams, Roster & Handover** | `/shift-teams`, `/shift-schedules`, `/integrated-handovers`, `/handovers` | `ShiftTeamController`, `ShiftScheduleController`, `IntegratedHandoverController`, `ShiftHandoverController` | `ShiftScheduleService`, `IntegratedHandoverService`, `ShiftHandoverService`, `ShiftResolverService` | Master 4 tim operasional & petugas, roster shift dinamis, serah terima shift 2-pihak, koreksi ter-audit, dan transfer kepemilikan. |
| **Operator Readiness Check** | `/readiness-checks` | `OperatorReadinessController` | `OperatorReadinessService` | Checklist kesiapan ruang kontrol per shift (suhu ruangan, radio, monitor, tampilan kamera) dan verifikasi temuan. |
| **CM Technician Tickets** | `/technician-tickets` | `TechnicianTicketController` | `TechnicianTicketService` | Siklus tiket perbaikan teknisi: open, assign, start, pending/resume, detail teknis, bukti foto, verifikasi, revisi, reopen, dan eskalasi ke WO. |
| **Preventive Maintenance (PM)** | `/pm-schedules` | `PmScheduleController` | `PmScheduleService` | Master jadwal pemeliharaan berkala multi-lokasi, status jadwal, dan generator WO otomatis/manual. |
| **Work Orders (CM & PM)** | `/work-orders` | `WorkOrderController` | `WorkOrderService` | Eksekusi CM/PM Work Order, pengisian checklist PM, pencatatan detail teknis, assignment, transisi status, dan soft-delete/restore ter-audit. |
| **Equipment Replacement** | `/replacements` | `EquipmentReplacementController` | `EquipmentReplacementService`, `InventoryLedgerService` | Pengajuan penggantian perangkat rusak, approval/reject Supervisor, instalasi unit baru, dan penerimaan + inspeksi perangkat rusak (repair/scrap). |
| **Asset Tracking** | `/assets` | `AssetController` | `AssetService` | Registri aset perangkat surveillance (kamera, switch, NVR, adapter, dll.), perubahan status, relokasi, dan riwayat log aset. |
| **CCTV Footage Requests** | `/footage-requests` | `FootageRequestController` | `FootageRequestService` | Workflow permohonan rekaman CCTV: pengajuan, verifikasi, approval, pemrosesan oleh engineer, pengiriman, dan unduhan ter-audit. |
| **Room Access & Visit Log** | `/public/access-request`, `/room-access/*` | `PublicAccessRequestController`, `RoomAccessController` | `RoomAccessService` | Portal publik tanpa login (rate-limited) + tracking token, review & approval internal, check-in QR/manual, registrasi walk-in, dan check-out pengunjung ruang CCTV. |
| **Evidence Photo Upload** | `/evidence-photos/upload` | `EvidencePhotoController` | `EvidencePhotoService` | Upload dan manajemen foto bukti operasional/teknis lintas modul. |
| **Reports & Exports** | `/reports/incidents`, `/reports/maintenance`, `/reports/footage-room-access` | `SystemIncidentReportController`, `MaintenanceReportController`, `RoomAccessController` | `IncidentReportingService`, `MaintenanceKpiService` | Laporan KPI SLA, response/resolution time, insiden, rekaman & kunjungan ruang beserta ekspor CSV, Excel, dan PDF. |
| **Dev Role Switcher** | `/dev/switch-user/{user}`, `/dev/switch-role/{role}` | `DevRoleSwitcherController` | N/A | Simulasi perpindahan role cepat tanpa logout (aktif hanya pada environment `local`/`testing` atau `APP_DEBUG=true`). |

---

## 5. Role-Based Access Control (RBAC)

Sumber otoritatif: [`database/seeders/RolePermissionSeeder.php`](../database/seeders/RolePermissionSeeder.php) (82 permission terdaftar pada guard `web`).

| Canonical Role | Fokus Operasional | Akses Utama | Batasan Penting |
| :--- | :--- | :--- | :--- |
| **`SRV Engineer`** | Pengelolaan teknis, otorisasi tiket/WO, approval, dan supervisi penuh | Seluruh 82 permission: Dashboard, **Kanban**, Work Orders, CM Tickets, PM Schedules, Replacement Approval, Assets, Inventory Ledger, Incidents, Handovers, Footage & Room Access, Reports, User Management. | Satu-satunya role operasional penuh (bersama alias `Supervisor`, `Administrator`, `Executive Security`). |
| **`Technician`** | Eksekusi teknis lapangan | Dashboard (personal scope), Work Orders (view/execute), CM Tickets (view/create/execute/close), PM Schedules (view), Replacement Request, Damages Create, Assets & Maintenance Reports (view). | Tidak dapat mengakses Kanban, approval penggantian, manajemen user, atau menghapus/mengubah roster shift. |
| **`Operator CCTV`** | Operasional harian Control Room (berbasis tim shift) | Dashboard (team scope), Shift Handovers, Readiness Checks, Incident Log (create/update/escalate), CM Ticket reporting, Footage Requests, Room Access & Visit Logs, Incident & Room Access Reports. | Tidak dapat mengakses Kanban, eksekusi Work Order teknis, atau manajemen aset/PM. |
| **`Viewer/Reporter`** | Pemantauan & pelaporan read-only | Dashboard, Audit, Reports, serta akses lihat (*view-only*) pada Work Orders, Incidents, Shifts, Readiness, PM, CM Tickets, Footage, dan Room Access. | Tidak memiliki izin tulis/mutasi (*read-only*). |

> **Backward Compatibility Aliases:** `RolePermissionSeeder` juga men-seed role alias lama (`Supervisor`, `Admin`, `Administrator`, `Engineer`, `Surveillance Engineer`, `Executive Security`, `Operator`, `Warehouse`, `Inventory/Warehouse`, `Viewer / Management`) dengan pemetaan permission ke canonical role terkait.

---

## 6. Inventaris Struktur Direktori

```text
surveillance-ops/
├── app/
│   ├── Console/Commands/    # 1 command (GeneratePmWorkOrdersCommand)
│   ├── Enums/               # 33 backed PHP enums (status, priority, severity, types)
│   ├── Http/
│   │   ├── Controllers/     # 27 controllers (termasuk Auth/AuthenticatedSessionController)
│   │   ├── Middleware/      # EnsureUserIsActive
│   │   └── Requests/        # Server-side Form Request validation
│   ├── Models/              # 40 Eloquent models
│   ├── Policies/            # 8 authorization policies
│   └── Services/            # 18 domain & reporting services
├── database/
│   ├── migrations/          # 39 reproducible migrations
│   └── seeders/             # 8 seeders (RBAC, shifts, teams, warehouses, dev accounts)
├── docs/                    # Dokumentasi spesifikasi, ADR, audit, deployment & blueprint
├── resources/
│   ├── css/app.css          # Tailwind v4 + Command Cobalt & Tactical Slate design tokens
│   ├── js/app.js            # Alpine.js bootstrap, theme toggle & sidebar collapse state
│   └── views/               # Blade layouts, reusable components & views untuk semua modul
├── routes/
│   ├── web.php              # Web routes, public portal, RBAC-protected routes & dev switcher
│   └── console.php          # Scheduler harian PM Work Order (00:05)
└── tests/
    ├── Feature/             # 27 feature test suites (RBAC, workflows, live dashboard, reports)
    └── Unit/                # 2 unit test suites (termasuk ShiftResolverServiceTest)
```

---

## 7. Sistem Desain & UI

- **Palet Warna:** **Command Cobalt & Tactical Slate** (terpusat di `resources/css/app.css`), mendukung **Light Mode** (`#F4F6F9` canvas, `#FFFFFF` surface, `#1D4ED8` primary/accent solid) dan **Dark Mode** (`#0B0F17` canvas, `#131926` surface, `#2563EB` solid, `#60A5FA` accent text) dengan rasio kontras standar **WCAG AA**.
- **Pemisahan Warna Aksi vs Alert:** Biru Cobalt dipakai khusus untuk aksi navigasi/CTA sehingga warna status semantik (Merah: *Critical/Overdue*, Amber: *Pending/Warning*, Hijau: *Operational/SLA Met*) selalu mencolok dan bebas ambiguitas.
- **Tata Letak Dashboard:** Menggunakan pendekatan **Flat Canvas + Hairline Dividers (Ledger Workspace)** tanpa kotak bersarang (*nested cards*) dan tanpa shadow berlebihan pada panel data, menonjolkan *Live Operational Activities* sebagai titik fokus utama.
- **Aksesibilitas:** Skip-link ke `#main-content`, indikator fokus `focus-visible`, `prefers-reduced-motion`, angka sejajar `tabular-nums`, dan adaptasi native `<select>` di Windows dark mode.

---

## 8. Setup, Menjalankan Aplikasi & Pengujian

### Instalasi Awal
```bash
composer run setup
php artisan db:seed
```

### Menjalankan Development Server
```bash
# Terminal 1: Laravel app server
php artisan serve

# Terminal 2: Vite + Tailwind CSS v4 watcher
npm run dev
```

### Build Produksi, Linting & Testing
```bash
# Build asset frontend
npm run build

# Format kode PHP sesuai standar Laravel Pint
vendor/bin/pint --dirty

# Jalankan seluruh automated test (SQLite :memory:)
php artisan test
```

---

## 9. Referensi Dokumentasi Terkait

- **Aturan Agen & Standar Kerja:** [`AGENTS.md`](../AGENTS.md)
- **Spesifikasi Induk:** [`docs/MASTER-SPECIFICATION.md`](MASTER-SPECIFICATION.md)
- **Keputusan Arsitektur (ADR):** [`docs/12-DECISIONS.md`](12-DECISIONS.md)
- **Desain & Alur Kerja:** [`docs/02-DESIGN-SYSTEM.md`](02-DESIGN-SYSTEM.md), [`docs/03-UI-SCREEN-MAP.md`](03-UI-SCREEN-MAP.md), [`docs/04-WORKFLOWS.md`](04-WORKFLOWS.md)
- **Skema & RBAC:** [`docs/05-DATABASE-SCHEMA.md`](05-DATABASE-SCHEMA.md), [`docs/06-BUSINESS-RULES.md`](06-BUSINESS-RULES.md), [`docs/07-ROLES-PERMISSIONS.md`](07-ROLES-PERMISSIONS.md)
- **Blueprint & Audit:** [`docs/srv-operation-blueprint/README.md`](srv-operation-blueprint/README.md), [`docs/audit/IMPLEMENTATION-PLAN.md`](audit/IMPLEMENTATION-PLAN.md)
- **Deployment & Rollback:** [`docs/deployment/STAGING-READINESS.md`](deployment/STAGING-READINESS.md), [`docs/deployment/ROLLBACK-PLAN.md`](deployment/ROLLBACK-PLAN.md)
