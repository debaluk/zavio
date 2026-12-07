# Gambaran Arsitektur ZAVIO

## Arah arsitektur
ZAVIO dimulai sebagai **modular monolith Laravel**. Satu aplikasi dan satu alur deployment lebih mudah dipelihara daripada memecah layanan terlalu dini. Batas domain tetap tegas agar modul dapat dikembangkan dan diuji secara terpisah.

## Lapisan platform
1. **Control Plane**: registrasi tenant, identitas platform, paket/fitur, provisioning, dan pemetaan lokasi database.
2. **Data Plane**: data operasional tenant.
3. **Application Layer**: Laravel, domain services, HTTP/Livewire interface.
4. **Infrastructure**: PostgreSQL, Redis/queue, object storage, Nginx, backup, monitoring.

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

## Batas kewenangan Platform dan Tenant

### Platform Administrator
Platform Administrator bekerja pada Control Plane untuk mengelola layanan ZAVIO, seperti Tenant, konfigurasi platform, paket/fitur, dan provisioning. Status Platform Admin **tidak otomatis memberikan permission operasional pada Data Plane Tenant**.

### Tenant Administrator dan Tenant User
Tenant Administrator mengelola organisasi, membership, role, dan konfigurasi dalam lingkup Tenant yang menjadi kewenangannya. Tenant User menjalankan fungsi sesuai permission dan lingkup Entity/Business Unit yang diberikan.

### Platform Support
Kebutuhan bantuan operasional lintas Tenant dilakukan melalui mekanisme Platform Support yang terpisah, bukan melalui bypass permission umum atau akses permanen Platform Admin. Mekanisme ini wajib memiliki:
- Identitas petugas dan Tenant sasaran.
- Alasan/tiket dan otorisasi sesuai kebijakan.
- Lingkup akses dan masa berlaku yang terbatas.
- Audit trail aktivitas selama akses bantuan.
- Mekanisme penghentian/pencabutan akses.

Rincian workflow, approval, dan model audit Platform Support ditetapkan dalam desain teknis tersendiri sebelum implementasi.

## Aturan desain
- Tenant adalah batas isolasi pelanggan.
- Entity adalah badan hukum; satu tenant dapat memiliki beberapa Entity.
- Satu Entity memiliki satu COA operasional bersama seluruh Business Unit.
- Business Unit memiliki satu jenis bisnis utama dan menjadi dimensi analitik transaksi.
- Multi-Entity memakai COA masing-masing Entity; konsolidasi menggunakan Group COA.
- Primary key domain menggunakan UUID; kode bisnis dan nomor dokumen bukan primary key.
- Satu user dapat menjadi anggota beberapa tenant dan memperoleh lingkup akses berbeda.
- Logika akuntansi tidak ditempatkan di JavaScript atau Blade.
- Dokumen keuangan yang sudah diposting tidak diedit langsung; koreksi memakai reversal/adjustment.

## UI
Satu authenticated shell: sidebar, topbar, konteks organisasi, breadcrumb, dan area konten. Menu berdasarkan permission. Desktop diprioritaskan untuk pekerjaan data berat, tetap responsif untuk layar kecil.

## Logo dan ekspor
Logo Tenant, Entity, dan Business Unit menjadi konfigurasi kop laporan. Ekspor besar berjalan asynchronous melalui queue. Satu Export Job dapat menghasilkan satu workbook dengan beberapa sheet, status proses, pemilik, lingkup tenant, masa simpan, dan validasi akses saat diunduh.
