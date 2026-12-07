# Keamanan dan Isolasi Tenant

## Prinsip wajib
- Tenant aktif berasal dari sesi server yang diverifikasi terhadap membership, bukan tenant_id bebas pada request.
- Setiap endpoint memeriksa autentikasi, status akun, status membership, dan permission.
- Query data tenant selalu dibatasi tenant aktif.
- Data lintas Entity dan Business Unit juga diperiksa sesuai lingkup user.
- UUID tidak menggantikan authorization.
- Jangan mengirim secret, kredensial, atau data yang tidak dibutuhkan ke browser.

## Batas Platform Control Plane dan Tenant Data Plane
- Platform Administrator hanya memiliki kewenangan pengelolaan Control Plane.
- Flag `is_platform_admin` tidak boleh menjadi bypass umum untuk permission operasional Tenant.
- Platform Administrator tidak otomatis menjadi anggota Tenant dan tidak otomatis dapat memilih atau membuka workspace Tenant.
- Akses bantuan ke Tenant hanya melalui mekanisme Platform Support yang terpisah.
- Platform Support wajib membatasi petugas, Tenant sasaran, alasan/tiket, otorisasi sesuai kebijakan, lingkup permission, dan masa berlaku.
- Aktivitas selama sesi Platform Support harus tercatat dalam audit trail yang dapat ditelusuri; akses harus dapat dihentikan/dicabut.
- Tidak boleh ada akses support permanen atau impersonation tanpa identitas petugas dan jejak audit.

## Fondasi yang tersedia
- User global dengan flag pengelola platform.
- Keanggotaan user ke banyak tenant.
- Pemilihan tenant aktif melalui sesi.
- Middleware konteks tenant dan permission.
- UUID pada entitas inti.
- TenantContext menggunakan scoped binding.

## Wajib sebelum produksi
1. Terapkan global scope/repository policy untuk seluruh model tenant.
2. Tambahkan composite foreign key tenant/entity pada seluruh tabel transaksi.
3. Aktifkan dan uji PostgreSQL Row Level Security untuk tabel yang sesuai.
4. Set/reset tenant context dengan aman untuk queue worker dan koneksi persisten.
5. Tambahkan audit log append-only untuk perubahan master, transaksi, dan sesi Platform Support.
6. Tambahkan pemeriksaan status akun pada seluruh request terautentikasi, bukan hanya saat login.
7. Tambahkan rate limit login, MFA opsional, kebijakan password, HTTPS, secure cookie, dan session rotation.
8. Uji akses silang tenant/entity/BU dengan test negatif, termasuk pemisahan Platform Admin dan Tenant.
9. Terapkan backup terenkripsi, PITR, dan uji restore.
10. Implementasikan Platform Support dengan lingkup dan masa berlaku terbatas serta audit trail sebelum fitur akses bantuan diaktifkan.

Middleware fondasi awal bukan pengganti audit keamanan menyeluruh. Setiap modul baru wajib menambahkan policy dan test isolasi sebelum dipakai.
