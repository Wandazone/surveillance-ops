# Blueprint Operasional — Role Operator CCTV

## 1. Definisi & Tanggung Jawab Role

**Operator CCTV** adalah personil operasional yang bertugas memantau ruang kendali pengawasan (*surveillance control room*) secara 24/7, mendeteksi gangguan teknis perangkat CCTV/NVR/jaringan, mencatat log insiden secara real-time, melakukan serah terima tugas dinas secara formal antar shift, dan mengevaluasi serta mengekskalasi insiden yang tidak terselesaikan ke tiket Corrective Maintenance (CM) Work Order.

### Matriks Wewenang & Batasan Ketat
- **Boleh Dilakukan (Permitted):**
  - Melihat dashboard operasional shift CCTV (`dashboard.view`).
  - Mencatat, melihat, dan memperbarui Incident Log (`incidents.view`, `incidents.create`, `incidents.update`).
  - Membuat dan menyerahkan Shift Handover sebagai pihak keluar (*Outgoing Operator*) (`shift-handovers.create`, `shift-handovers.submit`).
  - Memverifikasi dan menerima Shift Handover sebagai pihak masuk (*Incoming Operator*) (`shift-handovers.accept`).
  - Menghasilkan dan mengunduh System Incident Report (`incident-reports.view`, `incident-reports.generate`).
  - Memicu eskalasi insiden menjadi CM Work Order (`incidents.escalate-to-cm`).
- **Batasan Ketat (Strictly Forbidden / Deny by Default):**
  - **Akses Kanban Work Order:** Dilarang keras (`HTTP 403 Forbidden`). Sesuai aturan arsitektur di `AGENTS.md` dan `DEC-003`, Kanban hanya boleh diakses oleh **Supervisor** dan **SRV Engineer**.
  - **Modul Inventory & Gudang:** Dilarang mengedit stok, stock in/out, adjustment, scrap, atau approval disposal.
  - **Equipment Replacement:** Dilarang menyetujui penggantian alat atau mengeluarkan sparepart.

---

## 2. Empat Tim Operasional dan Shift Dinamis

Operasi berjalan dengan empat tim. Tim adalah kelompok personel, bukan kode shift dengan jam atau roster tetap. Jadwal menempatkan operator dan tim pada shift aktual sesuai kebutuhan operasional; waktu mulai, selesai, zona waktu, anggota yang bertugas, serta pengganti dicatat pada penugasan. Jam dan pola rotasi dapat berubah melalui konfigurasi oleh pihak berwenang. Sistem tidak mengasumsikan nama anggota, jumlah operator per tim, hari kerja, atau rentang jam baku.

Setiap catatan operasional merujuk pada shift/penugasan aktual yang berlaku saat kejadian. Timestamp disimpan dalam UTC dan ditampilkan dengan zona waktu lokasi/site yang dikonfigurasi. Shift lintas tengah malam ditautkan ke satu penugasan dengan waktu mulai dan selesai aktual, bukan ditentukan dari kode shift statis.

## 3. Alur Shift Handover Dua Pihak (Two-Party Handover)

Serah terima tugas wajib melibatkan dua pihak yang terotentikasi secara digital:

```mermaid
flowchart TD
    A[Outgoing Operator membuat Draft Handover] --> B[Isi Checklist Fisik, Monitor & Sistem]
    B --> C[Lampirkan Snapshot Open Incidents]
    C --> D[Outgoing Operator SUBMIT Handover]
    D --> E{Incoming Operator Login & Inspeksi}
    E -- Ada Catatan/Koreksi --> F[Rejected with Remarks]
    E -- Verifikasi Sesuai --> G[Incoming Operator ACCEPT Handover]
    G --> H[Handover COMPLETED & Terkunci]
```

### Aturan Integritas & Segregasi Tugas (*Segregation of Duties*):
1. **Pencegahan Self-Handover:** `incoming_operator_id` tidak boleh sama dengan `outgoing_operator_id`, kecuali jalur darurat solo yang eksplisit, beralasan, dan tercatat pada audit trail. Handover normal wajib memiliki penerima yang berbeda.
2. **Emergency Exception:** Jika terjadi situasi darurat (misal: operator tunggal bertugas ganda karena force majeure), harus menggunakan flag eksplisit `is_emergency_solo = true` disertai alasan tertulis yang akan langsung ditandai di audit trail dan dashboard Supervisor.
3. **Carry-Over Insiden Terbuka:** Seluruh insiden yang masih berstatus `Open` atau `Investigating` pada shift sebelumnya otomatis dikaitkan dan diteruskan (*carried forward*) ke shift baru agar tidak ada insiden yang terabaikan.

---

## 4. Siklus Hidup Incident Log (Incident Lifecycle)

Insiden dicatat segera saat terjadi gangguan atau visual anomaly:

```mermaid
stateDiagram-v2
    [*] --> OPEN: Deteksi Gangguan
    OPEN --> INVESTIGATING: Troubleshooting Dasar
    INVESTIGATING --> RESOLVED_OPERATIONAL: Selesai Remote / Reset
    INVESTIGATING --> ESCALATED_TO_CM: Butuh Teknisi Lapangan / Sparepart
    RESOLVED_OPERATIONAL --> CLOSED: Verifikasi Selesai
    ESCALATED_TO_CM --> CLOSED: CM Work Order Selesai & Terverifikasi
```

### Kategori & Severity Insiden
- **Kategori KPI utama:** Keamanan, Keselamatan, Operasional, dan Teknis. Kategori utama dan subkategori dapat dikonfigurasi; perubahan berlaku untuk klasifikasi baru dan tidak menulis ulang kategori historis.
- **Tipe/subkategori insiden:**
  - `CAMERA_OFFLINE` (Kamera mati total / No Ping)
  - `VIDEO_LOSS` (Sinyal video hilang / black screen / RTSP stream timeout)
  - `PTZ_MALFUNCTION` (Kamera PTZ macet / motor error)
  - `NVR_STORAGE_FAILURE` (Gagal rekam / HDD degraded / storage full)
  - `NETWORK_SWITCH_FAILURE` (PoE drop / switch cascade offline)
  - `POWER_FAILURE` (UPS failure / genset switchover drop)
  - `PHYSICAL_TAMPERING` (Kamera diputar sengaja / lensa terhalang / kabel terpotong)
- **Tingkat Keparahan (Severity):**
  - `CRITICAL`: Kamera gerbang utama, server VMS, atau seluruh switch site mati.
  - `HIGH`: Kamera perimeter utama atau NVR gagal merekam.
  - `MEDIUM`: Kamera sekunder atau video intermittent.
  - `LOW`: Kualitas gambar sedikit blur atau indikator non-kritis.

---

## 5. Hubungan Incident ke CM Work Order

Jika insiden tidak dapat diselesaikan melalui prosedur kendali operasional dasar (misal: ping test atau soft reboot port PoE) dan membutuhkan inspeksi fisik, perbaikan kabel, atau penggantian hardware:

1. **Aksi Eskalasi:** Operator CCTV memilih aksi "Eskalasi ke CM" pada detail insiden.
2. **Penciptaan Tiket CM:** Sistem membuat entitas `WorkOrder` tipe `CM` (Corrective Maintenance) yang terhubung via `work_orders.incident_id = incident.id` dan `incidents.work_order_id = work_order.id`.
3. **Transisi Status:** Status Incident berubah menjadi `ESCALATED_TO_CM`.
4. **Masuk ke Antrian Kanban:** Tiket CM Work Order otomatis muncul di kolom `Submitted` pada Kanban Board bagi **Supervisor** untuk ditugaskan (*assigned*) ke **SRV Engineer**.
5. **Traceability Penggantian Alat:** Jika SRV Engineer membutuhkan penggantian kamera/switch/adaptor, proses Equipment Replacement mengikuti alur standar [`WORKFLOWS.md`](file:///d:/project/surveillance-ops/docs/srv-operation-blueprint/WORKFLOWS.md) Bagian B.
6. **Sinkronisasi Penutupan:** Saat Supervisor memverifikasi penyelesaian CM Work Order (`Completed` / `Closed`), insiden asal secara otomatis dinyatakan `RESOLVED` / `CLOSED` dengan mencatat referensi nomor CM dan teknisi pelaksana.

---

## 6. Laporan Insiden Sistem (System Incident Report)

Laporan insiden sistem menyajikan data pertanggungjawaban operasional:
- Rekapitulasi insiden menurut kategori utama/subkategori, severity, tim/shift aktual, site/lokasi, kamera/perangkat, dan periode.
- Catat stakeholder/organisasi yang dieskalasi, level dan alasan eskalasi, aktor, timestamp, kanal/referensi komunikasi, acknowledgement, serta tindak lanjut. Matriks penerima dan target waktu eskalasi dikonfigurasi setelah disetujui; target tetap TBD.
- Referensi lokasi footage mencakup site, area, kamera/kanal, rentang waktu, zona waktu, dan referensi storage/request bila tersedia. Akses footage memerlukan izin tersendiri dan diaudit.
- Rasio insiden terselesaikan mandiri vs insiden yang dieskalasi ke CM teknisi.
- Waktu rata-rata eskalasi (*Mean Time to Escalate* - MTTE) dari deteksi pertama hingga tiket CM terbit.
- Ekspor laporan dalam format PDF, CSV, dan tampilan ramah cetak (*print-friendly*). PDF mencatat filter/periode, waktu pembuatan, pembuat, dan definisi metrik; ekspor menghormati izin baris dan tidak menyematkan footage mentah secara default.
