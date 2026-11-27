# Rencana Implementasi & Pengujian (Implementation & Testing Plan)

**Target Repositori:** `d:/project/surveillance-ops`  
**Prinsip Desain:** Inkremental, perubahan kecil dan teruji (*small reviewable increments*), proteksi database transaction, pengujian otomatis sebelum penggabungan kode, tanpa perubahan stack.

---

## 1. Urutan Tahapan Implementasi yang Disarankan

```mermaid
flowchart TD
    T1[Tahap 1: Otorisasi & Role Operator CCTV] --> T2[Tahap 2: Empat Tim & Penugasan Shift Dinamis]
    T2 --> T3[Tahap 3: Modul Incident Log]
    T3 --> T4[Tahap 4: Serah Terima Shift 2 Pihak]
    T4 --> T5[Tahap 5: Integrasi Incident ke CM Work Order]
    T5 --> T6[Tahap 6: Laporan Insiden Sistem & Ekspor]
```

### Rincian Rencana per Tahap:

### Tahap 1: Pembakuan RBAC & Role Operator CCTV
- **Tujuan:** Mendaftarkan role `Operator CCTV` ke sistem Spatie Permission dan menetapkan batas izin akses secara authoritatif.
- **File Diubah / Dibuat:**
  - Update [`database/seeders/RolePermissionSeeder.php`](file:///d:/project/surveillance-ops/database/seeders/RolePermissionSeeder.php) (tambahkan role `Operator CCTV` dan 10 permission baru).
  - Update [`docs/srv-operation-blueprint/RBAC-MATRIX.md`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/RBAC-MATRIX.md).
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Feature/OperatorCctvRoleTest.php`: Memvalidasi kepemilikan izin operasional dan ketiadaan izin administratif.
  - Perluasan [`tests/Feature/KanbanAccessBoundaryTest.php`](file:///d:/project/surveillance-ops/tests/Feature/KanbanAccessBoundaryTest.php): Membuktikan Operator CCTV diblokir dari route web `/kanban` dan API `/kanban/work-orders` (`403 Forbidden`).

---

### Tahap 2: Empat Tim Operasional & Penugasan Shift Dinamis
- **Tujuan:** Mencatat empat tim sebagai kelompok personel dan penugasan aktual dengan waktu mulai/selesai serta zona waktu; tidak menanam roster anggota atau rentang jam tetap. Insiden dan handover merujuk ke penugasan aktual.
- **File Diubah / Dibuat:**
  - Migrasi `create_shifts_table`.
  - Model `app/Models/Shift.php`.
  - Seeder hanya untuk empat entitas tim bila diperlukan; jangan membuat seeder roster atau jam shift tetap. Jadwal/operator diisi dan dikelola sesuai proses operasional yang disetujui.
  - Service `app/Services/ShiftResolverService.php`.
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Unit/ShiftResolverServiceTest.php`: Simulasi Carbon freeze/travel untuk menguji deteksi jam: `06:59`, `07:00`, `14:59`, `15:00`, `22:59`, `23:00`, `23:30`, `00:01`, dan `06:59`.
  - `tests/Feature/ShiftManagementTest.php`: Pengujian pemuatan master data shift.

---

### Tahap 3: Modul Incident Log (Pencatatan Insiden CCTV)
- **Tujuan:** Antarmuka dan backend pencatatan gangguan visual/kamera/jaringan real-time oleh Operator CCTV.
- **File Diubah / Dibuat:**
  - Migrasi `create_incidents_table` dan `create_incident_events_table`.
  - Model `app/Models/Incident.php`, Enum `app/Enums/IncidentType.php`, `app/Enums/IncidentSeverity.php`, `app/Enums/IncidentStatus.php`.
  - Controller `app/Http/Controllers/IncidentController.php`, FormRequest `app/Http/Requests/StoreIncidentRequest.php`.
  - Blade Views: List, Create, Detail Incident berstandar Notion/Stitch visual language.
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Feature/IncidentLogTest.php`:
    - Operator CCTV dapat membuat log insiden baru dengan penomoran unik (misal: `INC-20261027-001`).
    - Validasi penolakan jika field wajib (lokasi, tipe insiden, waktu, deskripsi) tidak diisi.
    - User tanpa permission `incidents.create` menerima `403 Forbidden`.
    - Filter insiden berdasarkan shift aktif dan tanggal.

---

### Tahap 4: Serah Terima Tugas Shift Dua Pihak (Shift Handover 2-Party)
- **Tujuan:** Proses formal serah terima tugas dinas pengawasan antara Outgoing dan Incoming Operator dengan jaminan segregasi tugas.
- **File Diubah / Dibuat:**
  - Migrasi `create_shift_handovers_table` dan `create_shift_handover_incidents_table`.
  - Model `app/Models/ShiftHandover.php`, Controller `app/Http/Controllers/ShiftHandoverController.php`.
  - Service `app/Services/ShiftHandoverService.php`.
  - Blade Views: Form Serah Terima, Checklist Verifikasi Monitor & Sistem, Tampilan Tanda Tangan Digital Dua Pihak.
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Feature/ShiftHandoverTest.php`:
    - Alur draft → submit oleh operator pertama (Outgoing).
    - Alur verifikasi checklist dan accept oleh operator kedua (Incoming).
    - **Tes Segregasi Tugas:** Penolakan jika user yang sama mencoba menerima handover yang dibuatnya sendiri (`incoming === outgoing`).
    - Verifikasi insiden terbuka (*open incidents*) secara otomatis terbawa ke catatan shift penerima.

---

### Tahap 5: Integrasi Incident ke Corrective Maintenance (CM) Work Order
- **Tujuan:** Menghubungkan insiden yang membutuhkan penanganan teknisi fisik ke tiket CM Work Order pada papan Kanban Supervisor.
- **File Diubah / Dibuat:**
  - Migrasi `create_work_orders_table` dan `create_work_order_events_table` (dilengkapi FK `incident_id`).
  - Model `app/Models/WorkOrder.php`.
  - Action / Service `app/Services/IncidentEscalationService.php`.
  - Update [`app/Http/Controllers/KanbanController.php`](file:///d:/project/surveillance-ops/app/Http/Controllers/KanbanController.php) agar membaca kartu pekerjaan nyata dari tabel `work_orders`.
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Feature/IncidentToWorkOrderEscalationTest.php`:
    - Transaksi eskalasi insiden menjadi CM Work Order berjalan atomik dalam database transaction.
    - Pencegahan duplikasi tiket CM dari satu insiden yang sama.
    - Tiket CM yang terbuat otomatis muncul di Kanban kolom `Submitted` untuk Supervisor.
    - Saat Supervisor menyetujui dan menutup WO CM (`Closed`), insiden asal otomatis terupdate menjadi `Resolved`/`Closed`.

---

### Tahap 6: Laporan Insiden Sistem & Ekspor (System Incident Report)
- **Tujuan:** Rekapitulasi performa keandalan perangkat pengawasan dan kepatuhan shift.
- **File Diubah / Dibuat:**
  - Controller `app/Http/Controllers/SystemIncidentReportController.php`.
  - Service `app/Services/IncidentReportingService.php`.
  - Blade Views: Dashboard Rekapitulasi Insiden, Filter Interaktif, Print-ready Layout, CSV Exporter.
- **Pengujian Otomatis yang Wajib Ditambahkan:**
  - `tests/Feature/SystemIncidentReportTest.php`:
    - Keakuratan agregasi jumlah insiden per tipe dan per lokasi.
    - Perhitungan Mean Time to Escalate (MTTE).
    - Hak akses download laporan dibatasi hanya untuk role yang memiliki `incident-reports.view`.

---

## 2. Rincian Migrasi Database yang Diperlukan

| File Migrasi | Tabel yang Dibuat | Kolom Kunci & Relasi |
| :--- | :--- | :--- |
| `2026_10_27_110000_create_shifts_table.php` | `shifts` | `id`, `code` (string unique), `name`, `start_time` (time), `end_time` (time), `is_overnight` (bool), `is_active` (bool), `timestamps` |
| `2026_10_27_110100_create_incidents_table.php` | `incidents`, `incident_events` | `id`, `incident_number` (string unique), `shift_id` (FK shifts), `reported_by` (FK users), `location_id` (FK locations), `asset_id` (nullable FK), `incident_type` (enum), `severity` (enum), `status` (enum), `work_order_id` (nullable FK), `problem_summary`, `investigation_notes`, `resolution_notes`, `timestamps` |
| `2026_10_27_110200_create_shift_handovers_table.php` | `shift_handovers`, `shift_handover_incidents` | `id`, `handover_number` (string unique), `shift_id` (FK shifts), `handover_date` (date), `outgoing_operator_id` (FK users), `outgoing_submitted_at` (timestamp), `incoming_operator_id` (nullable FK users), `incoming_accepted_at` (nullable timestamp), `status` (enum), `checklist_data` (json), `general_notes`, `is_emergency_solo` (bool), `timestamps` |
| `2026_10_27_110300_create_work_orders_table.php` | `work_orders`, `work_order_events` | `id`, `wo_number` (string unique), `type` (enum CM/PM), `status` (enum), `priority` (enum), `location_id` (FK locations), `asset_id` (nullable FK), `created_by` (FK users), `assigned_to` (nullable FK users), `incident_id` (nullable FK incidents), `summary`, `description`, `timestamps` |

---

## 3. Daftar Keputusan Terbuka (Membutuhkan Persetujuan User)

Sebelum implementasi Task 002 dimulai, terdapat 3 keputusan operasional yang perlu disahkan oleh penanggung jawab proyek:

1. **Konfigurasi jadwal dinamis empat tim:**
   - Empat tim adalah kelompok personel; jam mulai/selesai dan anggota ditentukan melalui penugasan aktual yang dapat berubah.
   - Hak untuk membuat/mengubah jadwal dan kebijakan cakupan harus ditetapkan oleh pemilik operasi. Jangan menetapkan jam, pola rotasi, atau jumlah personel default.
   - Timestamp disimpan konsisten dan ditampilkan menurut zona waktu site.

2. **Kewenangan Pembuatan CM Work Order oleh Operator CCTV:**
   - *Opsi A (Rekomendasi):* Operator CCTV dapat langsung memicu tombol "Eskalasi ke CM", yang secara otomatis menerbitkan tiket CM berstatus `Submitted` dan langsung masuk antrian Kanban Supervisor untuk ditugaskan ke SRV Engineer.
   - *Opsi B:* Operator CCTV hanya mengirim rekomendasi eskalasi insiden; Supervisor harus melakukan review dan persetujuan terlebih dahulu sebelum tiket CM resmi terbentuk.

3. **Kebijakan Solo-Operator pada Hari Libur / Keadaan Darurat:**
   - *Opsi Rekomendasi:* Menerapkan flag `is_emergency_solo = true` dengan input alasan wajib jika dalam kondisi darurat seorang operator terpaksa berdinas 2 shift berturut-turut tanpa personil pengganti, yang secara otomatis memberi label audit khusus untuk Supervisor.
