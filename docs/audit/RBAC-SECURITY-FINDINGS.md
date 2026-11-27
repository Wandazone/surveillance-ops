# Temuan Keamanan & Analisis RBAC (RBAC & Security Findings)

**Target Repositori:** `d:/project/surveillance-ops`  
**Konteks Keamanan:** Evaluasi otorisasi server-side, segregasi tugas (*Separation of Duties*), kontrol akses Kanban, multi-role users, dan pembatasan objek lokasi.

---

## 1. Verifikasi Batas Akses Kanban (Kanban Access Boundary)

Sesuai instruksi `AGENTS.md` dan [`DEC-003`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/OPEN-DECISIONS.md#L41-L47), modul Kanban **hanya boleh diakses oleh role Supervisor dan SRV Engineer**.

### A. Evaluasi Rute Web & API
Pemeriksaan pada [`routes/web.php:25-31`](file:///d:/project/surveillance-ops/routes/web.php#L25-L31):
```php
Route::get('/kanban', [KanbanController::class, 'index'])
    ->middleware('permission:kanban.view')
    ->name('kanban');

Route::get('/kanban/work-orders', [KanbanController::class, 'data'])
    ->middleware('permission:kanban.view')
    ->name('kanban.work-orders');
```

### B. Evaluasi Pemberian Permission di Seeder
Pemeriksaan pada [`database/seeders/RolePermissionSeeder.php`](file:///d:/project/surveillance-ops/database/seeders/RolePermissionSeeder.php):
- **Role yang memiliki `kanban.view`:**
  - `Supervisor` (baris 54)
  - `SRV Engineer` (baris 76)
  - Alias warisan `Engineer` dan `Technician` (tersinkronisasi ke `SRV Engineer` pada baris 130-131)
- **Role yang TIDAK memiliki `kanban.view`:**
  - `Admin` (secara eksplisit diecualikan pada baris 50: `// Note: kanban.view is strictly excluded for Admin as per MASTER-SPECIFICATION.md / DEC-003.`)
  - `Inventory/Warehouse` (tidak memiliki permission tersebut)
  - `Viewer/Reporter` (tidak memiliki permission tersebut)
  - User tamu (*Guest*) atau user tanpa role

### C. Verifikasi Pengujian Otomatis
Pada [`tests/Feature/KanbanAccessBoundaryTest.php`](file:///d:/project/surveillance-ops/tests/Feature/KanbanAccessBoundaryTest.php), terdapat 12 skenario pengujian ketat yang telah dijalankan dan lulus 100%:
- Akses URL langsung `/kanban` oleh Admin menghasilkan `HTTP 403 Forbidden`.
- Akses API langsung `/kanban/work-orders` oleh Admin menghasilkan `HTTP 403 Forbidden`.
- Akses oleh Inventory/Warehouse menghasilkan `HTTP 403 Forbidden`.
- Akses oleh Viewer/Reporter menghasilkan `HTTP 403 Forbidden`.
- Akses oleh Guest diarahkan ke redirect login `HTTP 302` dan JSON endpoint merespons `HTTP 401 Unauthorized`.
- Tautan navigasi Kanban pada Blade layout hanya di-render untuk Supervisor dan SRV Engineer; tidak terlihat oleh Admin, Warehouse, maupun Viewer.

**Kesimpulan Evaluasi Kanban:**
Proteksi backend terhadap Kanban terbukti **authoritative dan tidak dapat ditembus** melalui manipulasi URL langsung, pemanggilan API, maupun bypass frontend.

---

## 2. Temuan Keamanan & Analisis Risiko

Berikut adalah temuan risiko keamanan yang teridentifikasi dalam arsitektur RBAC saat ini:

### Temuan 1: Risiko Eskalasi Wewenang oleh Akun Admin (Privilege Escalation Risk)
- **Lokasi Kode:** [`database/seeders/RolePermissionSeeder.php:20`](file:///d:/project/surveillance-ops/database/seeders/RolePermissionSeeder.php#L20)
- **Kondisi:** Akun `Admin` memiliki permission `users.manage`. Jika antarmuka manajemen pengguna di masa mendatang mengizinkan Admin memberikan role atau permission apa saja secara bebas tanpa batasan di Controller/FormRequest, Admin dapat memberikan permission `kanban.view` atau menambahkan role `Supervisor` ke akun mereka sendiri.
- **Tingkat Risiko:** **MEDIUM**
- **Dampak:** Melanggar batasan eksplisit bahwa Admin dilarang mengakses Kanban.
- **Rekomendasi:**
  1. Pasang validasi pada User Management Controller/Policy yang secara eksplisit melarang penetapan permission `kanban.view` kepada role Admin.
  2. Terapkan audit trail pada setiap mutasi role dan permission pengguna.

---

### Temuan 2: Efek Akumulatif pada Pengguna Multi-Role (Multi-Role Collision Risk)
- **Lokasi Kode:** Library Spatie Permission (`spatie/laravel-permission`)
- **Kondisi:** Implementasi Spatie Permission mengevaluasi permission secara union (logika OR). Jika seorang personil di lapangan memiliki lebih dari satu role (contoh: user memiliki role `Operator CCTV` dan juga diberi role sampingan `SRV Engineer`), maka user tersebut otomatis memperoleh permission `kanban.view` dari role SRV Engineer.
- **Tingkat Risiko:** **MEDIUM**
- **Dampak:** Potensi kebocoran batas akses jika kebijakan organisasi melarang operator CCTV melihat papan teknisi saat bertugas jaga ganda.
- **Rekomendasi:**
  1. Terapkan aturan bisnis (*single primary operational role*) pada satu waktu kerja, atau:
  2. Gunakan Middleware / Policy yang mengecek konteks sesi dinas aktif jika seorang user memiliki lisensi ganda.

---

### Temuan 3: Ketiadaan Otorisasi Tingkat Objek (Lack of Object-Level Authorization / Multi-Site Scope)
- **Lokasi Kode:** [`database/migrations/2026_09_17_040500_create_organization_foundation_tables.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_17_040500_create_organization_foundation_tables.php)
- **Kondisi:** Sistem telah memiliki tabel `locations` dan `departments`, serta foreign key `users.department_id`. Namun, permission saat ini masih berupa string global (misal: `work-orders.view`, `incidents.create`). Belum ada middleware, query scope, atau policy yang menyaring data berdasarkan lokasi pos pemantauan (*control room / site*) tempat user ditugaskan.
- **Tingkat Risiko:** **HIGH**
- **Dampak:** Operator CCTV di Site A berpotensi melihat, mengedit, atau menutup log insiden milik Site B jika tidak dibatasi pada level query database.
- **Rekomendasi:**
  1. Tambahkan `site_id` / `location_id` pada setiap entitas operasional (`incidents`, `shift_handovers`, `work_orders`).
  2. Implementasikan Laravel Policy dengan pengecekan kepemilikan lokasi:
     `$user->location_id === $incident->location_id || $user->hasRole(['Admin', 'Supervisor'])`.
  3. Gunakan Eloquent Global Scope untuk menyaring data otomatis berdasarkan penugasan dinas user.

---

### Temuan 4: Risiko Pelanggaran Segregasi Tugas pada Handover Shift (Self-Handover Bypass)
- **Lokasi Desain:** Modul Shift Handover (rencana implementasi)
- **Kondisi:** Pada serah terima tugas dinas, jika sistem tidak memvalidasi identitas kedua pihak secara tegas, seorang operator dapat membuat catatan serah terima (sebagai Outgoing) dan menyetujuinya sendiri (sebagai Incoming).
- **Tingkat Risiko:** **HIGH**
- **Dampak:** Integritas audit serah terima 24/7 hilang; rekayasa pencatatan log insiden shift tidak dapat dideteksi.
- **Rekomendasi:**
  1. Validasi server-side wajib: `incoming_operator_id !== outgoing_operator_id`.
  2. Jika terjadi kondisi darurat di mana hanya ada 1 operator yang berdinas ganda, wajib menggunakan flag `is_emergency_solo = true` yang memicu notifikasi dan review wajib dari Supervisor.

---

### Temuan 5: Validasi Penggantian Alat Tanpa Referensi Work Order (Unlinked Replacement)
- **Lokasi Desain:** Modul Equipment Replacement (rencana implementasi)
- **Kondisi:** Sesuai aturan [`WORKFLOWS.md`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/WORKFLOWS.md), permintaan penggantian perangkat (kamera/switch/adaptor) wajib merujuk ke nomor tiket CM Work Order aktif. Tanpa validasi database foreign key yang ketat, teknisi dapat mengeluarkan barang dari gudang tanpa dasar perbaikan yang sah.
- **Tingkat Risiko:** **HIGH**
- **Dampak:** Kebocoran stok inventaris dan hilangnya riwayat aset rusak.
- **Rekomendasi:**
  1. Pasang constraint foreign key `work_order_id` yang wajib diisi pada tabel `replacement_requests`.
  2. Lakukan pengecekan transaksional pada Service Layer bahwa work order yang dirujuk belum dalam status `Closed` atau `Cancelled`.
