# Panduan & Kesiapan Deployment Staging (Staging Readiness Guide) — SRV Operation

**Target Repositori:** `d:/project/surveillance-ops`  
**Target Environment:** Staging Server (`APP_ENV=staging`)  
**Stack Aplikasi:** Laravel 12 / PHP 8.3 / Vite / Tailwind CSS / Spatie Permission  
**Dokumen Rujukan:** [`docs/audit/FINAL-VALIDATION-REPORT.md`](file:///d:/project/surveillance-ops/docs/audit/FINAL-VALIDATION-REPORT.md)  
**Status Evaluasi:** **READY FOR STAGING (Memerlukan Konfigurasi Server Staging)**

---

## 1. Verifikasi Terhadap Laporan Audit Akhir

Berdasarkan audit pada [`FINAL-VALIDATION-REPORT.md`](file:///d:/project/surveillance-ops/docs/audit/FINAL-VALIDATION-REPORT.md), repositori telah diverifikasi dengan bukti konkret:
- **Test Suite Otomatis:** 66 tests (276 assertions) 100% lulus dalam durasi 46.5 detik ([`docs/audit/test-results.xml`](file:///d:/project/surveillance-ops/docs/audit/test-results.xml)).
- **Batasan Akses Otoritatif (Kanban Boundary):** Terbukti menolak akses non-authorized roles (Admin, Operator CCTV, Warehouse, Viewer) dengan respons `403 Forbidden` pada level kernel routing & middleware.
- **Pemisahan Tugas (Segregation of Duties):** Validasi dual-custody shift handover memblokir operator keluar (*outgoing*) melakukan konfirmasi terhadap catatannya sendiri.
- **Integritas Transaksi:** Operasi eskalasi tiket CM dan serah terima shift menggunakan *pessimistic row locking* (`lockForUpdate`) dan *database transactions* untuk mencegah inkonsistensi saat concurrency tinggi.
- **Kompilasi Frontend:** Aset Vite (`app-BBXjkbKU.css`, `app-P4X5KTt9.js`, webfonts) terkompilasi bersih tanpa *unresolved imports* atau *syntax errors*.

---

## 2. Arsitektur Isolasi Lingkungan Staging

Staging **wajib** dipisahkan secara fisik/logis dari lingkungan produksi:

```
┌────────────────────────────────────────────────────────────────────────┐
│                        STAGING SERVER / ENVIRONMENT                    │
│                                                                        │
│  [Nginx / Caddy Proxy (HTTPS)]                                         │
│            │                                                           │
│            ▼                                                           │
│  [PHP-FPM 8.3 - SRV Operation App]                                    │
│       ├── .env.staging (APP_ENV=staging, APP_DEBUG=false)             │
│       ├── Storage Disk (storage/app/public/staging)                    │
│       └── Queue Worker (supervisord / artisan queue:work)              │
│            │                                                           │
│            ▼                                                           │
│  [Staging Isolated Database] (e.g. srv_ops_staging)                    │
│       ├── Dedicated Staging User (non-root, restricted host)          │
│       └── Clean Seeder Data / Sanitized Baseline                      │
└────────────────────────────────────────────────────────────────────────┘
```

> [!IMPORTANT]
> **Larangan Mutlak:** Dilarang menghubungkan staging ke database produksi, menggunakan kredensial produksi, atau mengaktifkan `APP_DEBUG=true` di server staging publik.

---

## 3. Checklist Kesiapan Konfigurasi Lingkungan (`.env.staging`)

Gunakan template di bawah ini saat menyiapkan file `.env` di server staging.  
*(Catatan Keamanan: Nilai sensitif wajib diisi via Secret Manager atau saat setup server, jangan di-commit ke Git)*.

```dotenv
# ==============================================================================
# SRV OPERATION — STAGING ENVIRONMENT CONFIGURATION
# ==============================================================================
APP_NAME="SRV Operation (Staging)"
APP_ENV=staging
APP_KEY=base64:GENERATE_VIA_PHP_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://staging-srv.internal-domain.net

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

# Waktu Operasional Resmi Ruang Kendali
BUSINESS_TIMEZONE=Asia/Jakarta

# Database Staging Terisolasi (Contoh MySQL/PostgreSQL/SQLite Dedicated)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=srv_ops_staging
DB_USERNAME=srv_staging_user
DB_PASSWORD="PLACEHOLDER_SECURE_STAGING_PASSWORD"

# Keamanan Sesi & Cookie (Wajib HTTPS di Staging)
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Logging Berkas Khusus Staging
LOG_CHANNEL=daily
LOG_LEVEL=info
LOG_DAILY_DAYS=14

# Antrian & Cache
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

# Mail Catcher Khusus Staging (Mailpit / Mailtrap / Log)
MAIL_MAILER=log
MAIL_FROM_ADDRESS="srv-staging-noreply@internal-domain.net"
MAIL_FROM_NAME="${APP_NAME}"

# Seeder Administrator Awal Staging
SEED_DEVELOPMENT_ADMIN=false
```

---

## 4. Checklist Teknis Deployment Staging

### A. Izin Berkas (File System Permissions)
Server web (misal `www-data` atau `nginx`) wajib memiliki hak akses tulis hanya pada direktori tertentu:
```bash
# Set kepemilikan direktori
sudo chown -R www-data:www-data /var/www/surveillance-ops

# Set izin direktori aplikasi umum (read & execute)
sudo find /var/www/surveillance-ops -type d -exec chmod 755 {} \;
sudo find /var/www/surveillance-ops -type f -exec chmod 644 {} \;

# Set izin direktori tulis (storage & cache)
sudo chmod -R 775 /var/www/surveillance-ops/storage
sudo chmod -R 775 /var/www/surveillance-ops/bootstrap/cache
```

### B. Tahapan Eksekusi Deployment (Step-by-Step Runbook)

1. **Unduh Kode Rilis / Pull Branch Staging:**
   ```bash
   git fetch origin
   git checkout release/staging-v1.0.0
   ```

2. **Instalasi Dependensi PHP (Optimized Production Mode):**
   ```bash
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   ```

3. **Kompilasi Aset Frontend (Production Bundle):**
   ```bash
   npm ci
   npm run build
   ```

4. **Jalankan Migrasi Database:**
   ```bash
   # Pastikan parameter --force digunakan hanya pada database staging yang terkonfirmasi
   php artisan migrate --force
   ```

5. **Semai Master Data Role & 4 Shift (Idempotent):**
   ```bash
   php artisan db:seed --class=RolePermissionSeeder --force
   php artisan db:seed --class=ShiftSeeder --force
   ```

6. **Tautkan Symlink Storage (Jika Menggunakan Upload Publik):**
   ```bash
   php artisan storage:link
   ```

7. **Optimasi & Caching Konfigurasi:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

8. **Restart Service & Queue Worker:**
   ```bash
   sudo systemctl restart php8.3-fpm
   sudo supervisorctl restart srv-ops-worker:*
   ```

---

## 5. Status Kesiapan: Apa yang Sudah Siap vs Butuh Konfigurasi Manual

| Komponen | Status di Repositori | Kebutuhan Konfigurasi Manual di Server Staging |
| :--- | :---: | :--- |
| **Kode Aplikasi & Domain Services** | **Siap (Ready)** | Tidak ada perubahan kode yang dibutuhkan. |
| **Skema Migrasi Database** | **Siap (Ready)** | Membutuhkan pembuatan database terpisah `srv_ops_staging` dan grant user di server DB. |
| **Master Data Shift & RBAC** | **Siap (Ready)** | Seeder `RolePermissionSeeder` dan `ShiftSeeder` siap dieksekusi via `db:seed`. |
| **Kompilasi Asset Frontend** | **Siap (Ready)** | Node.js v20+ dan `npm run build` wajib dijalankan di server atau pipeline CI/CD. |
| **Konfigurasi Lingkungan (`.env`)** | **Template Siap** | Sysadmin wajib menyetel `APP_KEY`, password DB staging, dan `APP_URL` HTTPS riil. |
| **Web Server / Reverse Proxy** | **Belum Dikonfigurasi** | Membutuhkan konfigurasi virtual host Nginx/Caddy dengan sertifikat SSL/TLS valid. |
| **Queue Worker Daemon** | **Belum Dikonfigurasi** | Membutuhkan pengaturan Supervisor jika proses asynchronous diaktifkan. |

---

## 6. Rekomendasi Kesiapan Staging

Aplikasi **SIAP DIJALANKAN DI STAGING** segera setelah SysAdmin/DevOps menyelesaikan:
1. Pembuatan database staging terisolasi.
2. Penyetelan file `.env.staging` (termasuk generate `APP_KEY`).
3. Konfigurasi virtual host HTTPS pada web server staging.
