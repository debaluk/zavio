# AUD-001 — Audit Fondasi Keamanan dan Isolasi Tenant

- **Tanggal:** 2026-12-07
- **Area:** Identity, Platform Access, Tenant Isolation
- **Branch pencatatan:** `main`
- **Status:** Remediation in progress; automated test execution pending.

## Ruang lingkup
Pemeriksaan awal terhadap autentikasi, pemilihan Tenant, middleware konteks Tenant, pemeriksaan permission, dan test fondasi. Audit ini bukan penetration test menyeluruh atau sertifikasi keamanan produksi.

## Temuan

### AUD-001-01 — Platform Admin memperoleh bypass akses Tenant
- **Risiko:** Tinggi.
- **Kondisi awal:** `User::hasTenantAccess()`, `User::hasPermission()`, `EnsureTenantContext`, dan alur pemilihan Tenant memberikan akses otomatis kepada Platform Admin.
- **Dampak:** Batas Control Plane dan Data Plane tidak tegas; akun Platform Admin dapat memasuki workspace operasional Tenant.
- **Keputusan:** Platform Admin hanya mengelola Control Plane. Akses dukungan ke Tenant harus melalui Platform Support yang terpisah.
- **Remediasi:** Bypass dihapus dari pemeriksaan akses, middleware Tenant menolak Platform Admin, dan pemilihan workspace Tenant dibatasi untuk anggota aktif.
- **Status:** Implemented; test ditambahkan, eksekusi test menunggu verifikasi server.

### AUD-001-02 — Status akun hanya diperiksa saat login
- **Risiko:** Tinggi.
- **Kondisi awal:** Akun yang dinonaktifkan setelah login berpotensi tetap memakai sesi aktif.
- **Dampak:** Pencabutan akses tidak berlaku segera pada request berikutnya.
- **Remediasi:** Middleware memuat ulang status user dari database pada setiap request terautentikasi. Akun nonaktif di-logout dan sesi diinvalidasi.
- **Status:** Implemented; test ditambahkan, eksekusi test menunggu verifikasi server.

### AUD-001-03 — Permission membaca tenant_id langsung dari session
- **Risiko:** Sedang.
- **Kondisi awal:** Middleware permission menggunakan `active_tenant_id` dari session secara langsung.
- **Dampak:** Ada dua sumber konteks Tenant dan risiko ketidakkonsistenan antar-middleware.
- **Remediasi:** Pemeriksaan permission menggunakan `TenantContext` yang sudah ditetapkan setelah validasi membership.
- **Status:** Implemented; test existing dan baru menunggu eksekusi.

### AUD-001-04 — Platform Support belum tersedia
- **Risiko:** Tinggi jika dukungan operasional lintas Tenant dibutuhkan.
- **Kondisi awal:** Mekanisme akses dukungan yang terpisah, terbatas, dan dapat diaudit belum tersedia.
- **Dampak:** Belum ada jalur aman untuk dukungan operasional tanpa memberikan akses permanen kepada Platform Admin.
- **Rekomendasi:** Rancang dan implementasikan grant support dengan operator, Tenant sasaran, alasan/tiket, ruang lingkup, otorisasi sesuai kebijakan, waktu mulai/akhir, audit aktivitas, dan pencabutan.
- **Status:** Open — belum diimplementasikan.

### AUD-001-05 — Test negatif keamanan belum memadai
- **Risiko:** Sedang.
- **Kondisi awal:** Test belum mencakup Platform Admin yang ditolak dari workspace Tenant dan akun yang dinonaktifkan saat sesi aktif.
- **Remediasi:** Menambahkan test untuk dua skenario tersebut dan mengubah test manajemen organisasi agar memakai membership serta permission Tenant eksplisit.
- **Status:** Test ditambahkan; hasil eksekusi menunggu verifikasi server.

## Batas audit
Audit ini belum mencakup seluruh model/query tenant, queue, storage, export, PostgreSQL RLS, konfigurasi produksi, maupun penetration test. Temuan yang sudah diremediasi pada kode belum dinyatakan selesai sampai test dijalankan dan hasilnya diverifikasi.
