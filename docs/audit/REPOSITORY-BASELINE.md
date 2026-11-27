# Audit Baseline Repository — SRV Operation

**Tanggal Audit:** 2026-10-27  
**Status Audit:** Verified & Reproducible  
**Target Workspace:** `d:/project/surveillance-ops`

---

## 1. Identifikasi Stack & Konfigurasi Runtime

Berdasarkan inspeksi langsung pada file konfigurasi repositori ([`composer.json`](file:///d:/project/surveillance-ops/composer.json), [`package.json`](file:///d:/project/surveillance-ops/package.json), [`vite.config.js`](file:///d:/project/surveillance-ops/vite.config.js), [`phpunit.xml`](file:///d:/project/surveillance-ops/phpunit.xml)):

| Komponen Arsitektur | Teknologi / Paket Terpasang | Versi Aktual | Verifikasi Kode / Lokasi File |
| :--- | :--- | :--- | :--- |
| **Backend Framework** | Laravel Framework | `^13.17` (Laravel 12/13 baseline) | [`composer.json:10`](file:///d:/project/surveillance-ops/composer.json#L10) |
| **PHP Runtime** | PHP CLI / CGI | `^8.3` (Running on PHP 8.3 Windows) | [`composer.json:9`](file:///d:/project/surveillance-ops/composer.json#L9) |
| **Database (Test & Local)** | SQLite (in-memory / file `database.sqlite`) | SQLite 3 | [`phpunit.xml:24-26`](file:///d:/project/surveillance-ops/phpunit.xml#L24-L26) |
| **Database (Target Prod)** | MySQL / MariaDB | MySQL 8.0+ / MariaDB 10.4+ | [`.env.example:13-17`](file:///d:/project/surveillance-ops/.env.example#L13-L17) |
| **Authentication** | Session-based stateful authentication | Custom session controller with active-user check | [`app/Http/Controllers/Auth/AuthenticatedSessionController.php`](file:///d:/project/surveillance-ops/app/Http/Controllers/Auth/AuthenticatedSessionController.php) |
| **Authorization (RBAC)** | Spatie Laravel Permission | `^8.3` | [`composer.json:12`](file:///d:/project/surveillance-ops/composer.json#L12) & [`database/seeders/RolePermissionSeeder.php`](file:///d:/project/surveillance-ops/database/seeders/RolePermissionSeeder.php) |
| **Routing System** | Laravel Web Middleware Routes | Web sessions + CSRF + Authenticated + Active check | [`routes/web.php`](file:///d:/project/surveillance-ops/routes/web.php) |
| **Frontend Assets** | Tailwind CSS + Vite | Vite `v8.3.0`, Tailwind CSS | [`package.json:15-18`](file:///d:/project/surveillance-ops/package.json#L15-L18), [`vite.config.js`](file:///d:/project/surveillance-ops/vite.config.js) |
| **UI Templating** | Blade Components + Stitch Design System | Laravel Blade Views | [`resources/views/`](file:///d:/project/surveillance-ops/resources/views) |
| **Testing Framework** | PHPUnit | `^12.5.12` | [`composer.json:22`](file:///d:/project/surveillance-ops/composer.json#L22), [`phpunit.xml`](file:///d:/project/surveillance-ops/phpunit.xml) |
| **Code Formatter** | Laravel Pint | `^1.27` | [`composer.json:19`](file:///d:/project/surveillance-ops/composer.json#L19) |
| **Migration System** | Laravel Database Migrations | 10 file migration aktif | [`database/migrations/`](file:///d:/project/surveillance-ops/database/migrations) |

---

## 2. Struktur Database & Migrasi Eksisting

Repositori memiliki 10 file migrasi yang telah terstruktur rapi:

1. [`0001_01_01_000000_create_users_table.php`](file:///d:/project/surveillance-ops/database/migrations/0001_01_01_000000_create_users_table.php): Tabel `users`, `password_reset_tokens`, `sessions`.
2. [`0001_01_01_000001_create_cache_table.php`](file:///d:/project/surveillance-ops/database/migrations/0001_01_01_000001_create_cache_table.php): Tabel `cache`, `cache_locks`.
3. [`0001_01_01_000002_create_jobs_table.php`](file:///d:/project/surveillance-ops/database/migrations/0001_01_01_000002_create_jobs_table.php): Tabel `jobs`, `job_batches`, `failed_jobs`.
4. [`2026_09_17_040431_create_permission_tables.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_17_040431_create_permission_tables.php): Tabel Spatie Permission (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`).
5. [`2026_09_17_040500_create_organization_foundation_tables.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_17_040500_create_organization_foundation_tables.php): Tabel `departments`, `locations`, penambahan kolom `department_id` (nullable) dan `is_active` (default true) pada `users`.
6. [`2026_09_18_031741_create_categories_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031741_create_categories_table.php): Tabel `categories`.
7. [`2026_09_18_031745_create_brands_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031745_create_brands_table.php): Tabel `brands`.
8. [`2026_09_18_031749_create_units_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031749_create_units_table.php): Tabel `units`.
9. [`2026_09_18_031753_create_items_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031753_create_items_table.php): Tabel `items` (master barang inventaris).
10. [`2026_09_18_031756_create_item_variants_table.php`](file:///d:/project/surveillance-ops/database/migrations/2026_09_18_031756_create_item_variants_table.php): Tabel `item_variants`.

---

## 3. Hasil Eksekusi Baseline Build & Test

### A. Frontend Production Build (`npm run build`)
Perintah `npm run build` berhasil dijalankan secara bersih tanpa error:
```text
> build
> vite build

vite v8.3.0 building client environment for production...
transforming...
✓ 3 modules transformed.
rendering chunks...
computing gzip size...
public/build/manifest.json                            1.29 kB │ gzip:  0.32 kB
public/build/fonts-manifest.json                      5.38 kB │ gzip:  0.69 kB
public/build/assets/inter-400-normal-C38fXH4l.woff2  23.66 kB
public/build/assets/inter-500-normal-Cerq10X2.woff2  24.27 kB
public/build/assets/inter-600-normal-LgqL8muc.woff2  24.45 kB
public/build/assets/fonts-BG5cRMho.css                2.19 kB │ gzip:  0.37 kB
public/build/assets/app-qQLA0bwR.css                 74.20 kB │ gzip: 14.33 kB
public/build/assets/app-P4X5KTt9.js                   0.49 kB │ gzip:  0.24 kB
✓ built in 1.06s
```

### B. Test Suite Baseline (`php artisan test`)
Pengujian otomatis menggunakan PHPUnit 12 dijalankan pada SQLite in-memory:
```text
Pass: 24 tests, 101 assertions
Duration: 7.29 seconds
Failures: 0
Errors: 0
```
Rincian cakupan test baseline:
- [`tests/Feature/AuthenticationFoundationTest.php`](file:///d:/project/surveillance-ops/tests/Feature/AuthenticationFoundationTest.php): Login form, autentikasi sukses, proteksi user non-aktif, logout, guest redirection. (5 tests)
- [`tests/Feature/AuthorizationFoundationTest.php`](file:///d:/project/surveillance-ops/tests/Feature/AuthorizationFoundationTest.php): Admin permissions, seeder idempotency, middleware `active`, sinkronisasi permission. (4 tests)
- [`tests/Feature/KanbanAccessBoundaryTest.php`](file:///d:/project/surveillance-ops/tests/Feature/KanbanAccessBoundaryTest.php): Verifikasi ketat akses Kanban (Supervisor & SRV Engineer diizinkan; Admin, Warehouse, Viewer, Guest, Inactive diblokir 403; link navigasi tersembunyi). (12 tests)
- [`tests/Feature/MasterItemTest.php`](file:///d:/project/surveillance-ops/tests/Feature/MasterItemTest.php): CRUD & validasi model master item. (2 tests)
- [`tests/Unit/ExampleTest.php`](file:///d:/project/surveillance-ops/tests/Unit/ExampleTest.php): Basic assertions. (1 test)

**Kesimpulan Baseline:**
Repositori berada dalam kondisi kerja yang sangat sehat (*green baseline*). Tidak ditemukan kegagalan build maupun test existing. Seluruh dependensi terkunci secara deterministik dalam `composer.lock` dan `package-lock.json`.
