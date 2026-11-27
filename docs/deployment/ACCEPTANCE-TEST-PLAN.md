# Rencana Uji Penerimaan Staging (Acceptance Test Plan — UAT) — SRV Operation

**Target Lingkungan:** Staging (`https://staging-srv.internal-domain.net`)  
**Tujuan Dokumen:** Memandu pengujian penerimaan pengguna (*User Acceptance Testing*) terhadap seluruh peran pengguna (*roles*) dan alur kerja (*workflows*) utama sebelum mendapatkan persetujuan *Production Sign-off*.  
**Prinsip Uji:** Menilai kepatuhan fungsional nyata, integritas audit, segregasi tugas, dan ketahanan pembatasan hak akses (*security boundaries*).

---

## 1. Matriks Akun Penguji Berdasarkan Peran (Test Persona Matrix)

Sebelum pelaksanaan UAT dimulai di staging, siapkan 6 akun penguji dengan kata sandi uji standar (misal: `StagingSecret2026!`):

| Role ID | Peran Akun | Nama Akun Uji | Username / Email | Tanggung Jawab Pengujian |
| :--- | :--- | :--- | :--- | :--- |
| **UAT-ADM** | Administrator | Admin Staging | `admin.staging@srv-ops.local` | Manajemen pengguna, konfigurasi sistem, verifikasi ketiadaan akses Kanban. |
| **UAT-SPV** | Supervisor | Supervisor Staging | `spv.staging@srv-ops.local` | Otoritas penuh Kanban, penugasan tiket CM, persetujuan review, penutupan WO. |
| **UAT-ENG** | SRV Engineer | Teknisi Lapangan | `engineer.staging@srv-ops.local` | Akses Kanban, eksekusi tiket CM, pengajuan review `Pending Approval`. |
| **UAT-OPR-A** | Operator CCTV (Outgoing) | Operator Dinas Pagi | `operator.a@srv-ops.local` | Pencatatan insiden, eskalasi ke CM, penyusunan & submit serah terima shift. |
| **UAT-OPR-B** | Operator CCTV (Incoming) | Operator Dinas Sore | `operator.b@srv-ops.local` | Verifikasi serah terima tugas shift, uji segregasi tugas (*acceptance*). |
| **UAT-VIW** | Viewer / Reporter | Auditor / Manajemen | `viewer.staging@srv-ops.local` | Tinjauan laporan pasif, verifikasi larangan mutasi data dan larangan Kanban. |

---

## 2. Skenario Pengujian Penerimaan Pengguna (Acceptance Test Scenarios)

### Skenario 1: Pembatasan Hak Akses Kanban (Kanban Role Boundary)
- **Tujuan:** Memastikan antarmuka operasional Kanban hanya dapat dibuka oleh Supervisor dan SRV Engineer.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-KAN-01** | `UAT-SPV` | Login dan akses menu `/kanban`. | Papan Kanban terbuka, menampilkan 7 kolom CM dan tombol transisi. | [ ] |
| **TC-KAN-02** | `UAT-ENG` | Login dan akses menu `/kanban`. | Papan Kanban terbuka dan menampilkan kartu pekerjaan. | [ ] |
| **TC-KAN-03** | `UAT-OPR-A` | Buka URL langsung `https://.../kanban`. | Sistem menolak akses dengan halaman **403 Forbidden**. Menu Kanban tidak muncul di sidebar. | [ ] |
| **TC-KAN-04** | `UAT-ADM` | Buka URL langsung `https://.../kanban`. | Sistem menolak akses dengan halaman **403 Forbidden** (sesuai DEC-003). | [ ] |
| **TC-KAN-05** | `UAT-VIW` | Buka URL langsung `https://.../kanban`. | Sistem menolak akses dengan halaman **403 Forbidden**. | [ ] |
| **TC-KAN-06** | Guest (Tanpa Login) | Akses URL `/kanban` via Incognito browser. | Sistem me-redirect pengguna ke halaman `/login`. | [ ] |

---

### Skenario 2: Alur Log Insiden Ruang Kendali (Incident Log Workflow)
- **Tujuan:** Memverifikasi pencatatan gangguan pengawasan dan pembatasan wewenang teknis Operator CCTV.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-INC-01** | `UAT-OPR-A` | Buka menu `/incidents/create`, isi insiden kamera mati (Camera Offline, High, CAM-LOBBY-01). | Data tersimpan, nomor otomatis `INC-YYYYMMDD-XXXX` terbentuk, audit event `created` tercatat. | [ ] |
| **TC-INC-02** | `UAT-OPR-A` | Kosongkan field wajib (Title & Incident Type) lalu tekan Submit. | Validasi form server-side muncul memberi peringatan error. Data tidak tersimpan. | [ ] |
| **TC-INC-03** | `UAT-OPR-A` | Ubah status insiden dari `Open` menjadi `Investigating`. | Status berhasil terupdate; audit log `status_changed` terekam dengan timestamp akurat. | [ ] |
| **TC-INC-04** | `UAT-OPR-A` | Coba akses menu manajemen user `/users` atau edit role. | Sistem menolak dengan **403 Forbidden**. | [ ] |

---

### Skenario 3: Eskalasi Insiden ke CM Work Order & Anti-Duplikasi
- **Tujuan:** Memvalidasi pembentukan tiket CM di Kanban dan pencegahan pembuatan tiket ganda.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-ESC-01** | `UAT-OPR-A` | Pada halaman insiden aktif, klik tombol "Escalate to CM Work Order". | Insiden berubah status menjadi `Escalated`. Tiket CM otomatis terbentuk dengan awalan `CM-YYYYMMDD-XXXX`. | [ ] |
| **TC-ESC-02** | `UAT-SPV` | Buka board Kanban `/kanban`. | Tiket CM baru langsung tampak di kolom `Submitted` dengan label referensi nomor insiden asal. | [ ] |
| **TC-ESC-03** | `UAT-OPR-A` | Coba lakukan eskalasi ulang (klik tombol eskalasi kedua kali atau kirim request API berulang). | Sistem mendeteksi konflik dan menolak dengan **409 Conflict** / peringatan "Incident has already been escalated". Tidak ada tiket duplikat. | [ ] |

---

### Skenario 4: Siklus Hidup CM & Sinkronisasi Status Otomatis
- **Tujuan:** Memverifikasi alur transisi CM dan update status otomatis pada insiden asal.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-WO-01** | `UAT-SPV` | Tugaskan tiket CM dari `Submitted` ke `Assigned` kepada `UAT-ENG`. | Status WO berubah ke `Assigned`. Event audit `assigned` tercatat. | [ ] |
| **TC-WO-02** | `UAT-ENG` | Ubah status tiket CM ke `In Progress`. | Status tiket berpindah ke kolom `In Progress` di Kanban. | [ ] |
| **TC-WO-03** | `UAT-ENG` | Pekerjaan selesai, ajukan transisi ke `Pending Approval`. | Status tiket berpindah ke kolom `Pending Approval`. | [ ] |
| **TC-WO-04** | `UAT-SPV` | Verifikasi hasil kerja dan tandai `Completed`. | Tiket berpindah ke `Completed`. **Insiden asal otomatis berubah menjadi `Resolved`** dengan catatan referensi nomor tiket CM. | [ ] |
| **TC-WO-05** | `UAT-SPV` | Tutup tiket CM (`Closed`). | Tiket berpindah ke kolom arsip `Closed`. **Insiden asal otomatis berubah menjadi `Closed`**. | [ ] |

---

### Skenario 5: Serah Terima Shift Dua Pihak (Dual-Custody Shift Handover)
- **Tujuan:** Memverifikasi pembekuan snapshot insiden terbuka dan penegakan segregasi tugas.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-SHO-01** | `UAT-OPR-A` | Buat draft handover di `/handovers/create`, centang checklist kesiapan ruang monitor, isi catatan dinas. | Draft tersimpan dengan nomor `SHO-YYYYMMDD-SHIFT_X-XXXX`. Status `Draft`. | [ ] |
| **TC-SHO-02** | `UAT-OPR-A` | Klik "Submit Handover". | Status menjadi `Submitted`. **Seluruh insiden terbuka saat itu otomatis dibekukan ke tabel snapshot**. | [ ] |
| **TC-SHO-03** | `UAT-OPR-A` | Coba klik tombol "Accept & Verify" pada handover yang baru saja dibuatnya sendiri. | **Sistem menolak keras (Segregation of Duties Violation)**. Pesan error muncul: *"Incoming operator cannot be the same person as outgoing operator"*. | [ ] |
| **TC-SHO-04** | `UAT-OPR-B` | Login sebagai Operator Incoming, buka handover terkait, klik "Accept & Verify". | Serah terima berhasil disahkan. Status menjadi `Accepted`. Nama incoming operator dan waktu verifikasi tercatat permanen. | [ ] |
| **TC-SHO-05** | `UAT-OPR-B` | Uji alur penolakan: pada handover lain yang diajukan, klik "Reject" dengan mengisi alasan perbedaan temuan. | Status menjadi `Rejected` dengan alasan penolakan wajib tersimpan di log audit. | [ ] |

---

### Skenario 6: Empat Tim dan Penugasan Shift Dinamis
- **Tujuan:** Memastikan tim tidak terikat pada roster/jam tetap, dan insiden serta handover memakai penugasan aktual.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-SFT-01** | `UAT-ADM` | Periksa konfigurasi tim. | Empat tim dapat diidentifikasi tanpa kode/rentang jam shift baku. | [ ] |
| **TC-SFT-02** | `UAT-ADM` | Buat atau ubah penugasan operator dengan waktu mulai/selesai aktual dan zona waktu site. | Penugasan tersimpan dengan aktor dan riwayat perubahan; tidak ada jam default yang dipaksakan. | [ ] |
| **TC-SFT-03** | `UAT-OPR-A` | Buat incident saat penugasan aktif dan periksa detailnya. | Incident tertaut ke penugasan/tim aktual dan timestamp yang benar, termasuk penugasan lintas tengah malam bila digunakan. | [ ] |
| **TC-SFT-04** | `UAT-OPR-A`, `UAT-OPR-B` | Submit dan accept handover antara penugasan aktual yang berurutan. | Snapshot checklist dan insiden terbuka tersimpan; outgoing/incoming, tim, waktu submit/accept, dan audit event tercatat. | [ ] |
| **TC-SFT-05** | `UAT-OPR-A` | Coba handover normal kepada diri sendiri. | Sistem menolak self-handover; jalur darurat hanya tersedia dengan alasan dan audit trail. | [ ] |

---

### Skenario 7: Laporan Rekapitulasi Insiden & Ekspor PDF/CSV
- **Tujuan:** Memverifikasi keakuratan metrik, MTTE, filter, dan keamanan stream CSV.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-REP-01** | `UAT-SPV` | Buka menu `/reports/incidents`, atur filter tanggal 7 hari terakhir. | Kartu ringkasan menampilkan Total Incidents, Active/In Triage, Escalated, Resolved, dan nilai **MTTE (Mean Time to Escalate)** yang akurat. | [ ] |
| **TC-REP-02** | `UAT-SPV` | Klik tombol "Export CSV". | Berkas `incident-report-YYYYMMDD-to-YYYYMMDD.csv` terunduh. Header CSV valid (`Incident Number`, `Occurred At`, `Shift`, dll) dan data tersanitasi. | [ ] |
| **TC-REP-03** | `UAT-VIW` | Akses menu `/reports/incidents`. | Halaman laporan dapat dilihat secara read-only. | [ ] |
| **TC-REP-04** | `UAT-ADM` | Akses langsung `/reports/incidents/export` tanpa role yang memiliki izin generate report. | Sistem mengembalikan **403 Forbidden**. | [ ] |
| **TC-REP-05** | `UAT-SPV` | Ekspor laporan insiden ke PDF dengan filter kategori, lokasi, periode, dan tim aktual. | PDF memuat filter, definisi metrik, waktu dan pembuat; izin baris dihormati dan footage mentah tidak disematkan tanpa otorisasi terpisah. | [ ] |

---

### Skenario 8: Konsistensi Master Katalog & Audit Trail
- **Tujuan:** Memastikan penambahan modul operasional tidak merusak master data inventaris yang telah ada.

| Langkah Pengujian | Peran Penguji | Aksi Penguji | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-INV-01** | `UAT-ADM` | Akses master item di katalog. | Seluruh master item (`Item`, `Brand`, `Category`, `Unit`, `Location`) tampil normal dan stabil. | [ ] |
| **TC-INV-02** | `UAT-SPV` | Periksa riwayat log audit pada detail insiden. | Setiap pergantian status, eskalasi, atau penutupan tercatat lengkap dengan identitas aktor dan catatan waktu. | [ ] |

---

## 3. Lembar Pengesahan UAT Staging (Sign-off Sheet)

Pengujian UAT dianggap **DITERIMA (PASSED)** jika seluruh skenario uji di atas berstatus centang `[X]`.

| Peran Jabatan | Nama Penanggung Jawab | Keputusan (Pass / Fail) | Tanda Tangan / Tanggal |
| :--- | :--- | :---: | :--- |
| **Lead QA / Tester** | _______________________ | [ ] PASS &nbsp; [ ] FAIL | ____________________ |
| **Supervisor Operasional** | _______________________ | [ ] PASS &nbsp; [ ] FAIL | ____________________ |
| **SRV Technical Lead** | _______________________ | [ ] PASS &nbsp; [ ] FAIL | ____________________ |
| **Product Owner** | _______________________ | [ ] PASS &nbsp; [ ] FAIL | ____________________ |
