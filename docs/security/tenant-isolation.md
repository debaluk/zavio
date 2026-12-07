# Keamanan dan Isolasi Tenant

## Prinsip wajib
- Tenant aktif berasal dari sesi server yang diverifikasi terhadap membership, bukan tenant_id bebas pada request.
- Setiap endpoint memeriksa autentikasi, status akun, status membership, dan permission.
- Query data tenant selalu dibatasi tenant aktif.
- Data lintas Entity dan Business Unit juga diperiksa sesuai lingkup user.
- UUID tidak menggantikan authorization.
- Jangan mengirim secret, kredensial, atau data yang tidak dibutuhkan ke browser.

## Fondasi yang tersedia
- User global dengan flag pengelola platform.
- Keanggotaan user ke banyak tenant.
- Pemilihan tenant aktif melalui sesi.
- Middleware konteks tenant dan permission.
- UUID pada entitas inti.

## Wajib sebelum produksi
1. Terapkan global scope/repository policy untuk seluruh model tenant.
2. Tambahkan composite foreign key tenant/entity pada seluruh tabel transaksi.
3. Aktifkan dan uji PostgreSQL Row Level Security untuk tabel yang sesuai.
4. Set/reset tenant context dengan aman untuk queue worker dan koneksi persisten.
5. Tambahkan audit log append-only untuk perubahan master dan transaksi.
6. Tambahkan rate limit login, MFA opsional, kebijakan password, HTTPS, secure cookie, dan session rotation.
7. Uji akses silang tenant/entity/BU dengan test negatif.
8. Terapkan backup terenkripsi, PITR, dan uji restore.

Middleware fondasi awal bukan pengganti audit keamanan menyeluruh. Setiap modul baru wajib menambahkan policy dan test isolasi sebelum dipakai.
