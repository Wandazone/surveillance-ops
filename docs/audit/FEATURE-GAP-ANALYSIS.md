# Analisis Kesenjangan Fitur (Feature Gap Analysis) — SRV Operation

**Target Repositori:** `d:/project/surveillance-ops`  
**Dasar Analisis:** Blueprint SRV Operation (`AGENTS.md`, `WORKFLOWS.md`, `RBAC-MATRIX.md`, `DATA-MODEL.md`, dan `PRD-blueprint-baseline-2026-10-27.md` yang kini diarsipkan di `docs/archive/legacy/`) dibanding implementasi kode aktual.

---

## 1. Matriks Perbandingan Blueprint vs Aktual

| Modul / Fitur | Status di Blueprint | Kondisi Aktual di Kode | Lokasi Kode Terkait | Status Kesiapan | Tingkat Kesenjangan (Gap) |
| :--- | :--- | :--- | :--- | :---: | :---: |
| **Roles & Permissions** | 5 Role Kanonikal: Admin, Supervisor, SRV Engineer, Inventory, Viewer + Rekomendasi Operator CCTV | 5 Role Kanonikal + 5 Legacy Alias disemai di Spatie Permission | [`database/seeders/RolePermissionSeeder.php:17-133`](file:///d:/project/surveillance-ops/database/seeders/RolePermissionSeeder.php#L17-L133) | **Sebagian (Partial)** | **Sedang:** Role `Operator CCTV` dan permission insiden belum terdaftar di seeder baseline. |
| **Work Orders (CM/PM)** | Siklus status CM: `Draft` → `Submitted` → `Assigned` → `In Progress` → `Pending Approval` → `Completed` → `Closed` | Belum ada tabel `work_orders` dan model `WorkOrder`. Status kolom baru dimockup di Kanban controller. | [`app/Http/Controllers/KanbanController.php:26-78`](file:///d:/project/surveillance-ops/app/Http/Controllers/KanbanController.php#L26-L78) | **Mocked / Belum Ada** | **Tinggi:** Entitas Work Order belum memiliki skema database, migrasi, dan event logger. |
| **Kanban Access Control** | Kanban hanya boleh diakses oleh Supervisor dan SRV Engineer; Admin & role lain dilarang keras. | Proteksi route web & JSON dengan middleware `permission:kanban.view`; 12 feature test memverifikasi penolakan 403. | [`routes/web.php:25-31`](file:///d:/project/surveillance-ops/routes/web.php#L25-L31), [`tests/Feature/KanbanAccessBoundaryTest.php`](file:///d:/project/surveillance-ops/tests/Feature/KanbanAccessBoundaryTest.php) | **Selesai (Completed)** | **Nol:** Arsitektur boundary Kanban sudah terbukti kokoh dan lulus tes otomatis. |
| **Equipment Replacement & Approval** | Alur penggantian switch/adapter/kamera: Request → Supervisor Approval → Stock Issue → Damaged Receipt → Inspection → Disposal/Repair. | Belum ada tabel `replacement_requests`, `approvals`, dan controller terkait. Baru ada enum status: `DamageStatus`, `RequestStatus`, `SerializedItemStatus`. | [`app/Enums/DamageStatus.php`](file:///d:/project/surveillance-ops/app/Enums/DamageStatus.php), [`app/Enums/SerializedItemStatus.php`](file:///d:/project/surveillance-ops/app/Enums/SerializedItemStatus.php) | **Enum Saja** | **Tinggi:** Seluruh modul transaksi replacement dan persetujuan supervisor belum diimplementasikan. |
| **Assets & Damaged Goods** | Aset memiliki serial stabil; barang rusak masuk gudang khusus damaged-goods dan diinspeksi sebelum repair/disposal. | Baru ada master item katalog (`items`, `item_variants`, `categories`, `brands`, `units`). Belum ada tabel aset operasional terpasang dan gudang damaged store. | [`app/Models/Item.php`](file:///d:/project/surveillance-ops/app/Models/Item.php), [`database/migrations/2026_09_18_031753_create_items_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031753_create_items_table.php) | **Dasar Inventaris Saja** | **Tinggi:** Perlu tabel `assets` (kamera, NVR, switch yang terpasang di lapangan) dan tabel `warehouses`/`stock_balances`. |
| **Incident Log** | Pencatatan gangguan real-time CCTV ruang kendali (Camera Offline, Video Loss, NVR Down, Tampering, dll.). | Belum ada skema, model, controller, route, dan view. | Tidak ada | **Belum Ada** | **Tinggi:** Modul utama ruang kendali belum tersedia. |
| **Empat Shift Tetap** | 4 Shift 24/7: Shift 1 Pagi, Shift 2 Siang, Shift 3 Malam (lintas hari), Shift 4 Standby. | Belum ada tabel `shifts` maupun resolver waktu dinamis. | Tidak ada | **Belum Ada** | **Tinggi:** Logika shift belum ada. |
| **Shift Handover Dua Pihak** | Serah terima tugas formal antara Outgoing Operator (submit) dan Incoming Operator (accept), membawa open incidents. | Belum ada tabel `shift_handovers` dan mekanisme verifikasi dua pihak. | Tidak ada | **Belum Ada** | **Tinggi:** Alur serah terima tugas belum tersedia. |
| **Hubungan Incident ke CM Work Order** | Insiden yang butuh perbaikan teknisi dieskalasi menjadi CM Work Order; penutupan WO menyelesaikan insiden asal. | Belum ada relasi keterkaitan antara insiden dan work order. | Tidak ada | **Belum Ada** | **Tinggi:** Diperlukan relasi `work_orders.incident_id`. |
| **Integrasi Archify** | Tooling perancangan arsitektur waktu pengembangan (*development-time*), bukan service runtime aplikasi. | Dikonfirmasi dalam `DEC-002`; aplikasi tidak bergantung pada Archify untuk build, test, atau runtime. | [`docs/srv-operation-blueprint/ARCHIFY-INTEGRATION.md`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/ARCHIFY-INTEGRATION.md), [`docs/srv-operation-blueprint/OPEN-DECISIONS.md:34-40`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/OPEN-DECISIONS.md#L34-L40) | **Terdokumentasi** | **Nol:** Status telah dibakukan dan tidak memblokir pengembangan. |

---

## 2. Rincian Temuan Defisit per Area

### 2.1 Role Operator CCTV
- **Kondisi Blueprint:** Dokumen rujukan operasional menghendaki peran khusus Operator CCTV di ruang kendali dengan tanggung jawab pencatatan insiden, serah terima shift, dan penerbitan laporan insiden sistem.
- **Kondisi Repositori:** Seeder hanya memiliki role: `Admin`, `Supervisor`, `SRV Engineer`, `Inventory/Warehouse`, dan `Viewer/Reporter`.
- **Dampak:** Pengguna ruang kendali tidak memiliki identitas RBAC yang sesuai dan rentan diberi akun berlebih (misal Supervisor) atau akun kurang izin (Viewer).
- **Rekomendasi:** Daftarkan role `Operator CCTV` ke dalam seeder dengan permission eksplisit: `incidents.view`, `incidents.create`, `incidents.update`, `incidents.escalate-to-cm`, `shift-handovers.view`, `shift-handovers.create`, `shift-handovers.submit`, `shift-handovers.accept`, `incident-reports.view`, `incident-reports.generate`, `work-orders.view`, `assets.view`.

### 2.2 Work Orders & Siklus CM
- **Kondisi Blueprint:** Siklus hidup Work Order CM mengatur alur penanganan kerusakan mulai dari pembuatan, penugasan teknisi, perbaikan, approval verifikasi, hingga penutupan.
- **Kondisi Repositori:** Halaman Kanban saat ini ([`app/Http/Controllers/KanbanController.php`](file:///d:/project/surveillance-ops/app/Http/Controllers/KanbanController.php)) mereturn kolom hardcoded JSON (`draft`, `submitted`, `assigned`, `in_progress`, `pending_approval`, `completed`, `closed`) dengan array item kosong (`'items' => []`). Belum ada model Eloquent atau tabel database `work_orders`.
- **Dampak:** Kanban belum dapat menampilkan kartu pekerjaan nyata dan belum dapat memproses perpindahan status.
- **Rekomendasi:** Buat migrasi tabel `work_orders` dan `work_order_events`, integrasikan model ke `KanbanController` agar membaca data nyata dari database.

### 2.3 Equipment Replacement & Approval
- **Kondisi Blueprint:** Penggantian peralatan rusak (kamera, adaptor, switch) memerlukan persetujuan Supervisor sebelum stok pengganti dikeluarkan dari gudang. Peralatan lama wajib diterima di area damaged store dan diinspeksi.
- **Kondisi Repositori:** Telah ada enum status [`DamageStatus.php`](file:///d:/project/surveillance-ops/app/Enums/DamageStatus.php) dan [`SerializedItemStatus.php`](file:///d:/project/surveillance-ops/app/Enums/SerializedItemStatus.php), namun belum ada tabel untuk menampung permintaan penggantian alat, riwayat approval, penerimaan barang rusak, dan form inspeksi teknisi.
- **Dampak:** Penggantian hardware di lapangan belum dapat diaudit secara transaksional di sistem.
- **Rekomendasi:** Implementasikan tabel `replacement_requests`, `equipment_inspections`, dan `approvals` dengan aturan integritas database transaction.

### 2.4 Incident Log & Empat Shift Tetap
- **Kondisi Blueprint:** Ruang kendali beroperasi 24/7 menggunakan 4 shift tetap untuk memantau kamera dan mencatat insiden secara cepat.
- **Kondisi Repositori:** Tidak ada skema tabel shift maupun pencatatan insiden.
- **Dampak:** Insiden kamera mati atau hilang sinyal dicatat manual di luar sistem, menyulitkan pelacakan historis dan perhitungan SLA downtime.
- **Rekomendasi:** Buat tabel `shifts` (Shift 1 Pagi, Shift 2 Siang, Shift 3 Malam, Shift 4 Standby) dan modul `incidents` lengkap dengan relasi ke aset kamera yang bermasalah.

### 2.5 Shift Handover Dua Pihak
- **Kondisi Blueprint:** Serah terima tugas shift wajib melibatkan operator yang menyerahkan (Outgoing) dan operator yang menerima (Incoming) untuk memastikan kontinuitas pengawasan dan tidak ada insiden terbuka yang terlewat.
- **Kondisi Repositori:** Belum tersedia model dan antarmuka serah-terima.
- **Dampak:** Tidak ada rekam jejak siapa yang bertanggung jawab saat insiden terjadi di sela pergantian jam dinas.
- **Rekomendasi:** Bangun tabel `shift_handovers` dengan validasi server-side yang melarang *self-handover* (pihak incoming tidak boleh sama dengan pihak outgoing).

### 2.6 Hubungan Incident ke CM Work Order
- **Kondisi Blueprint:** Insiden visual/koneksi yang tidak dapat diatasi oleh Operator CCTV dieskalasi menjadi tiket Corrective Maintenance (CM) untuk ditindaklanjuti oleh SRV Engineer.
- **Kondisi Repositori:** Belum ada mekanisme pengaitan tiket CM dari insiden.
- **Dampak:** Terputusnya rantai informasi antara operator ruang kendali dan teknisi lapangan.
- **Rekomendasi:** Tambahkan kolom foreign key `incident_id` pada tabel `work_orders` dan sediakan aksi tombol eskalasi pada antarmuka insiden.

---

## 3. Evaluasi Integrasi Archify

- **Pemeriksaan Dokumen:** Sesuai [`docs/srv-operation-blueprint/ARCHIFY-INTEGRATION.md`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/ARCHIFY-INTEGRATION.md) dan ketetapan [`DEC-002`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/OPEN-DECISIONS.md#L34-L40), plugin Archify (`tt-a1i/archify`) diposisikan murni sebagai alat bantu agen saat tahap perancangan visual arsitektur di dalam IDE.
- **Status Runtime:** Tidak ada dependensi Archify di `composer.json`, `package.json`, maupun konfigurasi lingkungan `.env`.
- **Kesimpulan:** Arsitektur kode bersih dari ketergantungan eksternal yang tidak terdokumentasi; sistem dapat di-build, diuji, dan di-deploy secara mandiri tanpa Archify.
