# Gambaran Arsitektur ZAVIO

## Arah arsitektur
ZAVIO dimulai sebagai **modular monolith Laravel**. Satu aplikasi dan satu alur deployment lebih mudah dipelihara daripada memecah layanan terlalu dini. Batas domain tetap tegas agar modul dapat dikembangkan dan diuji secara terpisah.

## Lapisan platform
1. **Control Plane**: registrasi tenant, identitas platform, paket/fitur, provisioning, dan pemetaan lokasi database.
2. **Data Plane**: data operasional tenant.
3. **Application Layer**: Laravel, domain services, HTTP/Livewire interface.
4. **Infrastructure**: PostgreSQL, Redis/queue, object storage, Nginx, backup, monitoring.

Platform Admin mengelola Control Plane dan tidak otomatis memperoleh akses ke Data Plane atau workspace operasional Tenant. Akses dukungan ke Tenant dirancang sebagai Platform Support terpisah dengan ruang lingkup, batas waktu, alasan, dan audit trail.

Tahap awal memakai satu koneksi PostgreSQL. Shared dan dedicated database nantinya harus memakai skema, migration, dan business logic yang sama. Routing dedicated DB ditambahkan setelah provisioning dan operasional siap.

## Teknologi
- Laravel 12, PHP 8.3+
- Blade untuk server-side rendering
- Livewire untuk interaksi dinamis tanpa React
- Alpine.js untuk interaksi ringan di browser
- Tailwind CSS dan Vite
- PostgreSQL; Redis direkomendasikan untuk queue/cache produksi

## Domain
Platform dan Identity; Organization dan Master Data; Sales dan Purchasing; Inventory; Finance dan Subledger; Accounting dan Journal Engine; Reporting dan Export; Consolidation; Audit dan Reconciliation.

## Aturan desain
- Tenant adalah batas isolasi pelanggan.
- Entity adalah badan hukum; satu tenant dapat memiliki beberapa Entity.
- Satu Entity memiliki satu COA operasional bersama seluruh Business Unit.
- Business Unit memiliki satu jenis bisnis utama dan menjadi dimensi analitik transaksi.
- Multi-Entity memakai COA masing-masing Entity; konsolidasi menggunakan Group COA.
- Primary key domain menggunakan UUID; kode bisnis dan nomor dokumen bukan primary key.
- Satu user dapat menjadi anggota beberapa tenant dan memperoleh lingkup akses berbeda, kecuali akun Platform Admin yang terpisah dari akses workspace operasional.
- Logika akuntansi tidak ditempatkan di JavaScript atau Blade.
- Dokumen keuangan yang sudah diposting tidak diedit langsung; koreksi memakai reversal/adjustment.

## UI
Satu authenticated shell: sidebar, topbar, konteks organisasi, breadcrumb, dan area konten. Menu berdasarkan permission. Desktop diprioritaskan untuk pekerjaan data berat, tetap responsif untuk layar kecil.

## Logo dan ekspor
Logo Tenant, Entity, dan Business Unit menjadi konfigurasi kop laporan. Ekspor besar berjalan asynchronous melalui queue. Satu Export Job dapat menghasilkan satu workbook dengan beberapa sheet, status proses, pemilik, lingkup tenant, masa simpan, dan validasi akses saat diunduh.
