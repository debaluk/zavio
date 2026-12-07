# AUD-001 — Audit Fondasi Autentikasi, Tenant, dan Otorisasi

- **Tanggal:** 2026-12-07
- **Area:** Platform Identity, Tenant Isolation, Authentication, Authorization
- **Jenis:** Audit fondasi aplikasi dan pemeriksaan keamanan awal
- **Branch:** `audit/foundation-aud-001`
- **Status:** Completed — static review and current automated test suite passed; remediation remains open
- **Migration:** Tidak ada perubahan skema pada audit ini

## 1. Tujuan

Memeriksa fondasi autentikasi, pemilihan Tenant, konteks Tenant, middleware permission, relasi Role-Permission, dan batas kewenangan Platform Admin sebelum pengembangan modul operasional dilanjutkan.

## 2. Ruang lingkup dan bukti

File yang diperiksa:
- `app/Http/Middleware/EnsureTenantContext.php`
- `app/Http/Middleware/EnsureTenantPermission.php`
- `app/Http/Middleware/EnsurePlatformAdministrator.php`
- `app/Support/TenantContext.php`
- `app/Providers/AppServiceProvider.php`
- `app/Models/User.php`
- `app/Models/TenantUser.php`
- `app/Models/Role.php`
- `app/Models/Permission.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Controllers/DashboardController.php`
- `routes/web.php`
- `bootstrap/app.php`
- Migration fondasi `2026_12_07_000001_create_zavio_foundation_tables.php`

Validasi otomatis terakhir:
- `php artisan test`
- **8 tests passed, 17 assertions, 0 failed**
- Test yang lulus: TenantContextTest (2), AuthenticationTest (4), OrganizationManagementTest (2).

Pengujian tersebut membuktikan skenario yang tercakup di suite saat ini, bukan sertifikasi keamanan menyeluruh.

## 3. Temuan

### AUD-001-01 — Platform Admin memiliki jalur akses operasional lintas Tenant

- **Prioritas:** High
- **Status:** Open — perlu remediation
- **Bukti:**
  - `User::hasTenantAccess()` dan `User::hasPermission()` langsung mengembalikan true untuk `is_platform_admin`.
  - `DashboardController::selectTenant()` menampilkan seluruh Tenant aktif kepada Platform Admin.
  - `DashboardController::storeTenant()` mengizinkan Platform Admin memilih Tenant aktif tanpa membership.
  - `EnsureTenantContext` memiliki pengecualian membership untuk Platform Admin.
- **Risiko:** Batas Control Plane dan Data Plane menjadi kabur; akun pengelola platform dapat memasuki workspace dan memperoleh akses operasional Tenant tanpa mekanisme support khusus.
- **Keputusan desain yang disetujui:** Platform Admin dibatasi pada pengelolaan platform. Akses bantuan ke Tenant dilakukan melalui mekanisme Platform Support yang eksplisit dan tercatat.
- **Rekomendasi:** Hilangkan akses operasional Tenant otomatis dari Platform Admin. Rancang Platform Support sebagai alur terpisah dengan penugasan/otorisasi, Tenant sasaran, alasan, masa berlaku, pencatatan aktivitas, dan pencabutan akses. Jangan mengimplementasikan impersonation atau bypass permission umum sebagai pengganti alur tersebut.
- **Validasi wajib:** Uji Platform Admin tidak dapat membuka workspace Tenant secara langsung; akses support yang sah dapat dibatasi dan seluruh aktivitasnya tercatat.

### AUD-001-02 — Status akun tidak diperiksa ulang pada setiap request terautentikasi

- **Prioritas:** High
- **Status:** Open — perlu remediation
- **Bukti:** `AuthenticatedSessionController::store()` memeriksa `is_active` saat login, tetapi middleware yang diperiksa untuk route terautentikasi tidak memeriksa ulang status akun.
- **Risiko:** Sesi yang sudah aktif dapat tetap digunakan setelah akun dinonaktifkan.
- **Rekomendasi:** Tambahkan pemeriksaan status akun pada jalur middleware autentikasi terpusat untuk seluruh route terproteksi, termasuk route Platform dan Tenant. Pastikan penanganan akun nonaktif mengakhiri atau menolak sesi dengan aman.
- **Validasi wajib:** Buat sesi saat akun aktif, nonaktifkan akun, lalu pastikan request berikutnya ditolak.

### AUD-001-03 — Middleware permission membaca Tenant ID langsung dari session

- **Prioritas:** Medium
- **Status:** Open — hardening
- **Bukti:** `EnsureTenantPermission` mengambil `active_tenant_id` dari session, sedangkan `EnsureTenantContext` sudah memvalidasi Tenant dan menetapkan `TenantContext`.
- **Risiko:** Otorisasi bergantung pada nilai session dan urutan middleware, serta memiliki dua sumber konteks Tenant.
- **Catatan positif:** Pada route saat ini, middleware `tenant.permission` berada di dalam grup route `tenant.context`, sehingga urutan pemanggilan yang diperiksa sudah benar.
- **Rekomendasi:** Gunakan `TenantContext` yang sudah divalidasi sebagai sumber Tenant ID untuk pemeriksaan permission. Tolak akses bila konteks tidak tersedia.
- **Validasi wajib:** Uji route permission tanpa konteks Tenant dan dengan session Tenant yang tidak valid.

### AUD-001-04 — Mekanisme Platform Support dan audit trail akses bantuan belum tersedia

- **Prioritas:** High sebelum fitur support diaktifkan
- **Status:** Open — desain dan implementasi belum tersedia
- **Bukti:** Route dan middleware yang diperiksa hanya menunjukkan Platform Admin dan Tenant Context; belum ditemukan alur Platform Support, persetujuan/otorisasi support, masa berlaku, atau audit event khusus.
- **Risiko:** Bantuan operasional lintas Tenant tidak dapat dibatasi dan ditelusuri secara memadai.
- **Rekomendasi:** Rancang alur Platform Support terpisah. Catat sekurang-kurangnya petugas, Tenant sasaran, alasan/tiket, pemberi otorisasi bila diwajibkan kebijakan, waktu mulai/akhir, tindakan, dan pencabutan. Batasi akses sesuai tujuan bantuan dan jangan memberi akses permanen.
- **Catatan:** Temuan ini merupakan kebutuhan desain yang disetujui, bukan klaim bahwa fitur support yang belum dibuat sedang berjalan.

### AUD-001-05 — Cakupan test keamanan belum meliputi seluruh skenario negatif penting

- **Prioritas:** Medium
- **Status:** Open — perlu penambahan test
- **Bukti:** Suite saat ini lulus 8 test (17 assertions), tetapi skenario berikut belum dibuktikan oleh test yang diperiksa:
  1. Akun dinonaktifkan ketika sesi masih aktif.
  2. Platform Admin ditolak dari workspace Tenant tanpa Platform Support.
  3. Permission role dari Tenant lain tidak dapat digunakan.
  4. TenantContext tidak tersedia atau tidak cocok saat permission diperiksa.
  5. Aktivitas Platform Support tercatat dan akses berakhir sesuai masa berlaku.
- **Rekomendasi:** Tambahkan feature tests untuk skenario tersebut sebelum menyatakan fondasi keamanan siap produksi.

## 4. Kontrol yang sudah sesuai

1. `TenantContext` menggunakan scoped binding melalui `AppServiceProvider`, bukan singleton biasa.
2. Route workspace Tenant berada di dalam grup `tenant.context`; middleware permission berada di bawah grup tersebut.
3. Pemilihan Tenant oleh user biasa memvalidasi membership aktif dan status Tenant.
4. Login memeriksa `users.is_active` pada saat autentikasi.
5. Skema `tenant_user_roles` menggunakan composite foreign key untuk memastikan membership dan Role berasal dari Tenant yang sama.
6. Skema pembatasan membership terhadap Entity dan Business Unit sudah disiapkan melalui composite foreign key.
7. Test fondasi saat ini lulus: 8 tests, 17 assertions.

## 5. Batas audit

Audit ini merupakan pemeriksaan fondasi awal berdasarkan file dan test yang tercantum. Audit belum mencakup seluruh controller, model transaksi, query tenant-scoped, PostgreSQL Row Level Security, queue worker, object storage, ekspor, deployment, konfigurasi server, atau penetration testing. Karena itu hasil ini tidak boleh ditafsirkan sebagai persetujuan keamanan produksi.

## 6. Rencana tindak lanjut

Urutan yang direkomendasikan:
1. Terapkan keputusan batas akses Platform Admin dan desain Platform Support.
2. Perkuat pemeriksaan status akun pada seluruh request terautentikasi.
3. Jadikan TenantContext sumber tunggal untuk permission Tenant.
4. Tambahkan feature tests negatif untuk isolasi dan otorisasi.
5. Audit ulang perubahan dan jalankan seluruh test.
6. Catat perubahan kode pada migration (bila ada), changelog, branch, dan commit Git.

## 7. Keputusan arsitektur terkait

**Platform Admin ZAVIO dibatasi pada pengelolaan platform.** Akses bantuan ke Tenant hanya melalui mekanisme Platform Support yang terpisah, memiliki lingkup dan masa berlaku, serta menghasilkan audit trail. Platform Admin tidak otomatis memperoleh permission operasional Tenant.

---
