# Rencana Pencadangan, Pengujian Pemulihan, & Rollback (Backup, Restore, & Rollback Plan) — SRV Operation

**Target Lingkungan:** Staging (`APP_ENV=staging`)  
**Tujuan Dokumen:** Memberikan panduan operasional standar (*Standard Operating Procedure*) untuk pencadangan (*backup*), pengujian pemulihan (*restore verification*), dan langkah darurat pembalikan rilis (*rollback*) jika ditemukan kegagalan kritis saat deployment staging.  
**Prinsip Dasar:** Non-destruktif, terukur, dapat diulang (*reproducible*), dan meminimalkan waktu pemulihan (*Recovery Time Objective / RTO < 15 menit*).

---

## 1. Kriteria Pemicu Rollback (Rollback Triggers)

Rollback **wajib** dipicu jika salah satu dari kondisi berikut terjadi selama deployment staging:

1. **Gagal Migrasi Database:** Eksekusi `php artisan migrate` mengalami error fatal yang menyebabkan skema database tidak lengkap (*inconsistent state*).
2. **Crash Aplikasi Pasca-Deployment:** Server mengembalikan kode status `HTTP 500 Internal Server Error` secara persisten pada halaman utama atau alur kritis.
3. **Pelanggaran Batasan Otoritas (Security Regression):** Role yang tidak berhak (misal Operator CCTV atau Admin) mendadak dapat mengakses board Kanban (`/kanban`).
4. **Kegagalan Integritas Transaksi:** Eskalasi tiket CM atau serah terima shift gagal dieksekusi atau menghasilkan catatan ganda (*data duplication*).
5. **Gagal Kompilasi Aset Frontend:** Halaman web tidak dapat memuat file CSS/JS akibat kegagalan build Vite.

---

## 2. Prosedur Pencadangan Pra-Deployment (Pre-Deployment Backup)

Sebelum perintah `git pull` atau `php artisan migrate` dijalankan di staging, tim operasi **wajib** membuat snapshot penuh:

### A. Catat State Rilis Saat Ini
```bash
# Simpan commit hash aktif ke log deployment
DEPLOY_TIME=$(date +%Y%m%d_%H%M%S)
CURRENT_COMMIT=$(git rev-parse HEAD)
echo "Pre-deployment commit: $CURRENT_COMMIT at $DEPLOY_TIME" > /var/backups/srv-ops/release_${DEPLOY_TIME}.txt
```

### B. Pencadangan Database Staging

Pilih perintah sesuai database staging yang digunakan:

- **Jika Menggunakan MySQL / MariaDB:**
  ```bash
  mkdir -p /var/backups/srv-ops
  mysqldump -u srv_staging_user -p \
      --single-transaction \
      --quick \
      --routines \
      --triggers \
      srv_ops_staging > /var/backups/srv-ops/db_backup_${DEPLOY_TIME}.sql
  
  # Kompres berkas backup
  gzip /var/backups/srv-ops/db_backup_${DEPLOY_TIME}.sql
  ```

- **Jika Menggunakan PostgreSQL:**
  ```bash
  pg_dump -U srv_staging_user -Fc srv_ops_staging > /var/backups/srv-ops/db_backup_${DEPLOY_TIME}.dump
  ```

- **Jika Menggunakan SQLite:**
  ```bash
  cp /var/www/surveillance-ops/database/database.sqlite /var/backups/srv-ops/sqlite_${DEPLOY_TIME}.sqlite
  ```

### C. Pencadangan Berkas Konfigurasi & Berkas Unggahan
```bash
# Backup file konfigurasi .env
cp /var/www/surveillance-ops/.env /var/backups/srv-ops/env_${DEPLOY_TIME}.backup

# Backup direktori storage/app (jika ada lampiran insiden)
tar -czf /var/backups/srv-ops/storage_${DEPLOY_TIME}.tar.gz -C /var/www/surveillance-ops/storage/app .
```

---

## 3. Uji Verifikasi Pemulihan Cadangan (Restore Verification Test)

Sebelum mempercayai berkas backup, lakukan validasi berkala pada database uji sementara (`srv_ops_restore_test`):

```bash
# 1. Buat database uji sementara
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS srv_ops_restore_test;"

# 2. Impor berkas dump ke database uji
gunzip -c /var/backups/srv-ops/db_backup_${DEPLOY_TIME}.sql.gz | mysql -u root -p srv_ops_restore_test

# 3. Verifikasi jumlah tabel dan integritas row
mysql -u root -p srv_ops_restore_test -e "
    SELECT 'shifts' AS tabel, COUNT(*) FROM shifts
    UNION ALL
    SELECT 'incidents', COUNT(*) FROM incidents
    UNION ALL
    SELECT 'work_orders', COUNT(*) FROM work_orders;
"

# 4. Hapus database uji setelah verifikasi sukses
mysql -u root -p -e "DROP DATABASE srv_ops_restore_test;"
```

> [!TIP]
> Keberhasilan impor di atas membuktikan berkas `.sql.gz` valid, tidak korup, dan siap digunakan saat skenario darurat.

---

## 4. Prosedur Teknis Rollback (Step-by-Step Rollback Runbook)

Jika rilis staging dinyatakan gagal, ikuti skenario yang sesuai:

### Skenario A: Rollback Kode Aplikasi (Tanpa Perubahan Skema Database)
Gunakan skenario ini jika kegagalan murni disebabkan oleh bug PHP/JS/CSS dan tidak ada migrasi database yang bermasalah.

1. **Kembalikan Git ke Tag / Commit Sebelumnya:**
   ```bash
   cd /var/www/surveillance-ops
   git checkout $PREVIOUS_STABLE_COMMIT
   ```

2. **Instal Ulang Dependensi Composer & Rebuild Aset:**
   ```bash
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   npm ci
   npm run build
   ```

3. **Bersihkan dan Segarkan Cache:**
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

4. **Restart Layanan:**
   ```bash
   sudo systemctl restart php8.3-fpm
   sudo supervisorctl restart srv-ops-worker:*
   ```

---

### Skenario B: Rollback Migrasi Database Terkontrol
Gunakan skenario ini jika migrasi batch rilis saat ini perlu ditarik kembali secara aman.

1. **Aktifkan Mode Maintenance:**
   ```bash
   php artisan down --secret="staging-bypass-token" --render="errors.503"
   ```

2. **Rollback Batch Migrasi Terakhir:**
   ```bash
   # Tarik kembali 4 migrasi SRV Operation terakhir jika diperlukan:
   # (create_shift_handovers_table, create_work_orders_table, create_incidents_table, create_shifts_table)
   php artisan migrate:rollback --step=4 --force
   ```

3. **Kembalikan Kode ke Versi Stabil Sebelumnya (seperti Skenario A).**

4. **Nonaktifkan Mode Maintenance:**
   ```bash
   php artisan up
   ```

---

### Skenario C: Pemulihan Penuh Bencana (Full Disaster Recovery / Hard Rollback)
Gunakan skenario ini jika database mengalami korupsi atau inkonsistensi parah.

1. **Matikan Traffic Sementara:**
   ```bash
   php artisan down
   sudo systemctl stop php8.3-fpm
   ```

2. **Drop & Recreate Database Staging:**
   ```bash
   mysql -u root -p -e "DROP DATABASE srv_ops_staging; CREATE DATABASE srv_ops_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

3. **Restore Database dari Snapshot Pra-Deployment:**
   ```bash
   gunzip -c /var/backups/srv-ops/db_backup_${DEPLOY_TIME}.sql.gz | mysql -u srv_staging_user -p srv_ops_staging
   ```

4. **Kembalikan File Konfigurasi `.env` & Kode:**
   ```bash
   cp /var/backups/srv-ops/env_${DEPLOY_TIME}.backup /var/www/surveillance-ops/.env
   git checkout $PREVIOUS_STABLE_COMMIT
   composer install --no-dev --optimize-autoloader
   npm run build
   ```

5. **Nyalakan Layanan Kembali:**
   ```bash
   sudo systemctl start php8.3-fpm
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```

---

## 5. Verifikasi Kewarasan Pasca-Rollback (Post-Rollback Sanity Checklist)

Setelah rollback selesai, tim operasi wajib menjalankan verifikasi berikut:
- [ ] Endpoint `/up` (health check) mengembalikan respons `HTTP 200 OK`.
- [ ] Pengguna dapat login ke dashboard `/login`.
- [ ] Halaman `/incidents` dan `/kanban` dapat dimuat tanpa error 500.
- [ ] Log aplikasi di `storage/logs/laravel.log` tidak mencatat exception baru.

---

## 6. Tindak Lanjut Pasca-Insiden (Post-Mortem Requirement)

Setiap peristiwa rollback di staging wajib menghasilkan catatan post-mortem singkat yang mencatat:
1. Waktu terjadinya rollback dan durasi *downtime*.
2. Penyebab akar (*root cause*) kegagalan deployment (misal: mismatch dependensi, timeout migrasi, atau syntax error).
3. Tindakan perbaikan yang wajib diuji pada unit/feature test lokal sebelum rilis staging dijadwalkan ulang.
