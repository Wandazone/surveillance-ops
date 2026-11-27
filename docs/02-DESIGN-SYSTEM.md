# UI Design System — SRV Operation

Dokumen ini adalah acuan visual dan interaksi untuk seluruh antarmuka SRV Operation. Gunakan bersama [Master Specification](MASTER-SPECIFICATION.md), [RBAC Matrix](srv-operation-blueprint/RBAC-MATRIX.md), dan [Workflows](srv-operation-blueprint/WORKFLOWS.md). Persyaratan bisnis, alur kerja, dan izin selalu mengikuti dokumen sumber tersebut serta implementasi yang telah diverifikasi.

## Arah Produk

- Tampilan tenang, jelas, dan berorientasi konten dengan inspirasi Notion serta ketegasan aplikasi operasi enterprise.
- Kepadatan seimbang: informasi operasional mudah dipindai tanpa membuat form terasa sesak.
- Mendukung tema terang dan gelap melalui token semantik.
- Mengutamakan keterbacaan status, tindakan penting, kepemilikan data, dan jejak aktivitas.
- Antarmuka membantu pekerjaan; aturan bisnis dan otorisasi tetap ditegakkan di server/domain layer.

## Navigasi dan Akses

Navigasi produk:

- Dashboard
- Surveillance Operations dan Incident Log
- Work Orders
- Kanban
- Equipment Replacement
- Inventory
- Assets
- Approval
- Reports
- Administration, jika diizinkan

Kanban hanya tersedia bagi Supervisor dan SRV Engineer. Sembunyikan tautan bagi peran lain dan tetap tolak akses pada backend. Item navigasi dan tindakan harus mengikuti izin serta cakupan departemen, tim, dan record yang berlaku.

## Kerangka Halaman

- Sidebar yang dapat diciutkan, header atas, menu pengguna, dan pengalih tema.
- Area konten memiliki judul halaman, konteks singkat, breadcrumb bila membantu, serta aksi utama yang jelas.
- Gunakan lebar konten yang sesuai: halaman tabel memanfaatkan ruang, form kompleks menjaga lebar baca.
- Pertahankan shell dan pola navigasi yang sama pada semua modul.
- Responsif pada desktop, tablet, dan ponsel; pada layar sempit prioritaskan aksi inti dan gunakan tabel bertumpuk atau gulir horizontal.

## Hirarki Visual dan Token

Gunakan skala jarak konsisten berbasis 4 px (4, 8, 12, 16, 24, 32). Batasi variasi ukuran teks dan gunakan bobot untuk membedakan judul, bagian, isi, metadata, dan bantuan.

Gunakan token semantik untuk `background`, `surface`, `surface-muted`, `text-primary`, `text-secondary`, `border`, `accent`, `success`, `warning`, `danger`, `info`, `focus-ring`, serta warna status. Komponen tidak boleh menyebarkan warna khusus tema secara langsung. Pastikan kontras memadai dalam tema terang dan gelap.

## Pola Komponen

- **Page header:** judul, keterangan ringkas, breadcrumb opsional, dan aksi utama.
- **Tabel/list:** pencarian, filter, pengurutan, paginasi, keadaan kosong/error/loading, serta aksi baris di sisi kanan. Aksi massal hanya bila aman dan jelas.
- **Form:** field berkelompok, label semantik, penanda wajib, petunjuk seperlunya, validasi inline, dan aksi simpan/batal.
- **Status badge:** label konsisten dengan warna semantik; jangan mengandalkan warna saja.
- **Timeline aktivitas:** pelaku, tindakan, waktu, dan rincian singkat yang tidak mengubah sifat append-only catatan audit.
- **Dialog konfirmasi:** untuk tindakan destruktif atau sulit dibatalkan; jelaskan akibatnya. Jangan gunakan modal untuk transaksi kompleks.
- **Unggah bukti:** tipe dan ukuran yang diizinkan, progres, kegagalan, serta akses terkontrol.
- **Kartu KPI:** nilai, periode pembanding/tren bila tersedia, dan definisi yang dapat dibuka. Jangan menampilkan target SLA yang belum disetujui.
- **Kanban card:** ID work order, ringkasan, prioritas, aset/lokasi, penanggung jawab, dan umur/SLA hanya bila datanya tersedia.

## Pola Modul

### Dashboard dan Reports

Tampilkan ringkasan sesuai peran dan cakupan akses, aktivitas terbaru, serta KPI dengan definisi dan rentang tanggal yang jelas. Filter site/aset dan ekspor mengikuti izin. Data kosong, gagal dimuat, dan tidak berizin memiliki pesan serta langkah berikut yang sesuai.

### Surveillance Operations dan Incident Log

Pisahkan informasi operasional milik Security dari informasi diagnosis/pekerjaan teknis milik IT. Tampilkan status dan verifikasi masing-masing sebagai sumber kebenaran mandiri. Hubungan ke work order, lokasi, aset, stakeholder, dan bukti ditampilkan tanpa membuat satu alur menahan kemajuan alur lainnya.

### Work Orders dan Kanban

Daftar dapat dicari dan difilter; detail menampilkan penugasan, status kanonis, kronologi transisi, aset/lokasi, dan bukti yang berwenang dilihat pengguna. Kanban adalah alternatif visual untuk memindai/mengelola work order dan tetap mengikuti batas akses Supervisor/SRV Engineer.

### Equipment Replacement

Tampilkan tahapan permintaan/persetujuan, work order CM terkait, identitas perangkat lama dan pengganti, ketersediaan/issue stok, perubahan aset, serta penerimaan perangkat lama ke area barang rusak. Inspeksi dan keputusan repair/disposal ditampilkan sebagai tahapan terpisah dengan status dan audit trail yang jelas.

### Inventory dan Assets

Saldo inventori harus dapat ditelusuri ke ledger yang tidak dapat diubah. Sediakan filter item, gudang/lokasi, jenis mutasi, tanggal, dan referensi. Detail aset menampilkan identitas, kondisi/status terkini, riwayat siklus hidup, dan hubungan penggantian.

### Approval

Antrean menonjolkan item menunggu keputusan, pemohon, ringkasan dampak, bukti, dan referensi terkait. Detail keputusan meminta alasan bila diwajibkan dan menampilkan hasil serta riwayat audit.

## Status dan Tindakan

- Status berasal dari model/status kanonis aplikasi; UI tidak membuat status bisnis baru.
- Gunakan kata kerja aksi yang konsisten dan sesuai kewenangan, seperti Submit, Approve, Reject, Assign, Complete, dan Cancel.
- Bedakan aksi utama, sekunder, dan berisiko melalui hierarki visual dan label yang eksplisit.
- Tindakan yang tidak diizinkan tidak dapat dijalankan melalui UI maupun endpoint.
- Jangan menghapus atau menyamarkan riwayat bisnis/audit dari layar yang perlu diaudit.

## Keadaan Antarmuka

Setiap layar utama menyediakan keadaan:

- **Loading:** indikator yang tidak menghilangkan konteks halaman.
- **Empty:** jelaskan bahwa data belum ada dan langkah berikut yang dapat dilakukan pengguna.
- **Error:** jelaskan apa yang gagal dan cara aman untuk mencoba kembali atau meminta bantuan.
- **Permission denied:** nyatakan bahwa akses tidak tersedia tanpa membocorkan data terlarang.
- **Validation:** kaitkan pesan kesalahan dengan field dan pertahankan input yang valid.

## Aksesibilitas dan Gerak

- Navigasi, tabel, filter, dialog, dan alternatif Kanban dapat digunakan dengan keyboard.
- Sediakan fokus yang terlihat, urutan heading yang benar, label semantik, dan nama kontrol yang jelas.
- Pastikan kontras memadai di kedua tema dan status tidak disampaikan hanya dengan warna.
- Hormati preferensi reduced motion.

## Responsif

- Desktop menjadi sasaran utama untuk pekerjaan transaksi dan tabel padat.
- Tablet tetap mendukung tugas inti tanpa kontrol saling menutupi.
- Ponsel mendukung peninjauan dan tindakan sederhana; form transaksi besar dapat memakai susunan bertahap yang tetap menjaga validasi dan konteks.

## Aturan Penerapan

- Periksa komponen dan pola yang sudah ada sebelum menambah varian baru.
- Ikuti styling system dan konvensi frontend yang benar-benar terpasang di repo.
- Jangan menyalin branding, istilah, data contoh, status, izin, atau alur dari referensi visual eksternal.
- Rujukan visual hanya memandu tampilan; perilaku harus cocok dengan spesifikasi, workflow, RBAC, dan bukti implementasi.
- Perubahan layar sebaiknya menyebut Screen ID dari dokumen [UI Screen Map](03-UI-SCREEN-MAP.md).
