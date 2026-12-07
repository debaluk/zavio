# Keamanan dan Isolasi Tenant

## Prinsip wajib
- Tenant aktif berasal dari sesi server yang diverifikasi terhadap membership, bukan tenant_id bebas pada request.
- Setiap endpoint memeriksa autentikasi, status akun, status membership, dan permission.
- Query data tenant selalu dibatasi tenant aktif.
- Data lintas Entity dan Business Unit juga diperiksa sesuai lingkup user.
- UUID tidak menggantikan authorization.
- Jangan mengirim secret, kredensial, atau data yang tidak dibutuhkan ke browser.

## Batas akses Platform Admin
- Platform Admin hanya mengelola Control Plane, termasuk pengelolaan Tenant dan konfigurasi platform.
- Status Platform Admin tidak memberikan membership, akses workspace, atau permission operasional Tenant secara otomatis.
- Platform Admin tidak dapat memilih Tenant untuk masuk ke workspace operasional.
- Dukungan operasional ke Tenant harus menggunakan mekanisme Platform Support yang terpisah, memiliki alasan/tiket, Tenant sasaran, ruang lingkup, batas waktu, otorisasi sesuai kebijakan, audit aktivitas, dan mekanisme pencabutan.
- Platform Support belum dianggap tersedia sampai alur pemberian, penggunaan, pencatatan, kedaluwarsa, dan pencabutannya diimplementasikan serta diuji.

## Fondasi yang tersedia
- User global dengan flag pengelola platform.
- Keanggotaan user ke banyak tenant.
- Pemilihan tenant aktif melalui sesi dan validasi membership aktif.
- Middleware konteks tenant, status akun, dan permission.
- UUID pada entitas inti.
- TenantContext menjadi sumber konteks tunggal untuk pemeriksaan permission setelah middleware tenant memvalidasi membership.

## Wajib sebelum produksi
1. Terapkan global scope/repository policy untuk seluruh model tenant.
2. Tambahkan composite foreign key tenant/entity pada seluruh tabel transaksi.
3. Aktifkan dan uji PostgreSQL Row Level Security untuk tabel yang sesuai.
4. Set/reset tenant context dengan aman untuk queue worker dan koneksi persisten.
5. Tambahkan audit log append-only untuk perubahan master dan transaksi.
6. Tambahkan rate limit login, MFA opsional, kebijakan password, HTTPS, secure cookie, dan session rotation.
7. Uji akses silang tenant/entity/BU dengan test negatif.
8. Rancang dan implementasikan Platform Support sebelum kebutuhan dukungan operasional lintas Tenant diaktifkan.
9. Terapkan backup terenkripsi, PITR, dan uji restore.

Middleware fondasi awal bukan pengganti audit keamanan menyeluruh. Setiap modul baru wajib menambahkan policy dan test isolasi sebelum dipakai.
