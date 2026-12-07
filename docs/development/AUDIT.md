# AUD-001 — Audit Fondasi Keamanan dan Isolasi Tenant

- **Tanggal:** 2026-12-07
- **Area:** Identity, Platform Access, Tenant Isolation
- **Branch pencatatan:** `main`
- **Status:** Remediation implemented; 11 tests passed (22 assertions) on development server.

## Ruang lingkup

Pemeriksaan awal terhadap autentikasi, pemilihan Tenant, middleware konteks Tenant, pemeriksaan permission, dan test fondasi. Audit ini bukan penetration test menyeluruh atau sertifikasi keamanan produksi.

## Temuan

### AUD-001-01 — Platform Admin memperoleh bypass akses Tenant
- **Risiko:** Tinggi.
- **Kondisi awal:** `User::hasTenantAccess()`, `User::hasPermission()`, `EnsureTenantContext`, dan alur pemilihan Tenant memberikan akses otomatis kepada Platform Admin.
- **Dampak:** Batas Control Plane dan Data Plane tidak tegas; akun Platform Admin dapat memasuki workspace operasional Tenant.
- **Keputusan:** Platform Admin hanya mengelola Control Plane. Akses dukungan ke Tenant harus melalui Platform Support yang terpisah.
- **Remediasi:** Bypass dihapus dari pemeriksaan akses, middleware Tenant menolak Platform Admin, dan pemilihan workspace Tenant dibatasi untuk anggota aktif.
- **Status:** Remediated; test terkait lulus.

### AUD-001-02 — Status akun hanya diperiksa saat login
- **Risiko:** Tinggi.
- **Kondisi awal:** Akun yang dinonaktifkan setelah login berpotensi tetap memakai sesi aktif.
- **Dampak:** Pencabutan akses tidak berlaku segera pada request berikutnya.
- **Remediasi:** Middleware memuat ulang status user dari database pada setiap request terautentikasi. Akun nonaktif di-logout dan sesi diinvalidasi.
- **Status:** Remediated; test terkait lulus.

### AUD-001-03 — Permission membaca tenant_id langsung dari session
- **Risiko:** Sedang.
- **Kondisi awal:** Middleware permission menggunakan `active_tenant_id` dari session secara langsung.
- **Dampak:** Ada dua sumber konteks Tenant dan risiko ketidakkonsistenan antar-middleware.
- **Remediasi:** Pemeriksaan permission menggunakan `TenantContext` yang sudah ditetapkan setelah validasi membership.
- **Status:** Remediated; seluruh test fondasi lulus.

### AUD-001-04 — Platform Support belum tersedia
- **Risiko:** Tinggi jika dukungan operasional lintas Tenant dibutuhkan.
- **Kondisi awal:** Mekanisme akses dukungan yang terpisah, terbatas, dan dapat diaudit belum tersedia.
- **Dampak:** Belum ada jalur aman untuk dukungan operasional tanpa memberikan akses permanen kepada Platform Admin.
- **Rekomendasi:** Rancang dan implementasikan grant support dengan operator, Tenant sasaran, alasan/tiket, ruang lingkup, otorisasi sesuai kebijakan, waktu mulai/akhir, audit aktivitas, dan pencabutan.
- **Status:** Open — belum diimplementasikan.

### AUD-001-05 — Test negatif keamanan belum memadai
- **Risiko:** Sedang.
- **Kondisi awal:** Test belum mencakup Platform Admin yang ditolak dari workspace Tenant dan akun yang dinonaktifkan saat sesi aktif.
- **Remediasi:** Menambahkan test untuk skenario tersebut dan mengubah test manajemen organisasi agar memakai membership serta permission Tenant eksplisit.
- **Status:** Remediated — 11 test lulus dengan 22 assertions pada development server.

## Hasil validasi AUD-001

Perintah `php artisan test` pada development server menghasilkan:
- TenantContextTest: 2 test lulus.
- AuthenticationTest: 7 test lulus.
- OrganizationManagementTest: 2 test lulus.
- Total: **11 test lulus, 22 assertions**.

## Batas audit

Audit ini belum mencakup seluruh model/query tenant, queue, storage, export, PostgreSQL RLS, konfigurasi produksi, maupun penetration test. Kelulusan test otomatis bukan pengganti pemeriksaan keamanan produksi.

---

# AUD-002 — Audit Tenant dan Organization Foundation

- **Tanggal:** 2026-12-07
- **Area:** Tenant, Membership, Entity, Business Unit, Organization Scope
- **Branch pencatatan:** `main`
- **Status:** Review selesai; temuan terbuka menunggu keputusan dan remediasi.

## Ruang lingkup

Review terhadap model `Tenant`, `TenantUser`, `Entity`, dan `BusinessUnit`; migration fondasi; relasi organisasi; validasi controller; serta penerapan pembatasan tenant dan scope organisasi.

## Kontrol yang sudah baik

### AUD-002-01 — Relasi Business Unit dibatasi ke Entity dalam Tenant yang sama
- **Risiko:** Tidak ada temuan pada kontrol database yang direview.
- **Kondisi:** Migration menggunakan composite foreign key `(tenant_id, entity_id)` ke `entities(tenant_id, id)`.
- **Dampak positif:** Business Unit tidak dapat secara struktural menunjuk Entity milik Tenant lain, termasuk jika validasi aplikasi terlewati.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan pada database development.

### AUD-002-02 — Kode Entity dan Business Unit memiliki uniqueness scope
- **Risiko:** Tidak ada temuan pada constraint yang direview.
- **Kondisi:** Entity memiliki unique key `(tenant_id, code)`; Business Unit memiliki unique key `(entity_id, code)`.
- **Dampak positif:** Kode dapat digunakan kembali di Tenant atau Entity berbeda tanpa benturan global.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan.

### AUD-002-03 — Membership dan Role dibatasi dengan composite foreign key
- **Risiko:** Tidak ada temuan pada integritas relasi yang direview.
- **Kondisi:** Tabel `tenant_user_roles` mengikat pasangan membership dan role melalui `tenant_id` yang sama.
- **Dampak positif:** Membership Tenant A tidak dapat dipasangkan dengan Role Tenant B melalui penulisan data yang melanggar constraint.
- **Status:** Kontrol tersedia pada migration; perlu diuji setelah migration dijalankan.

## Temuan terbuka

### AUD-002-04 — Entity dan Business Unit scope belum diterapkan pada authorization
- **Risiko:** Tinggi sebelum fitur pembatasan akses per Entity/Business Unit digunakan.
- **Kondisi:** Migration sudah menyediakan tabel `tenant_user_entities` dan `tenant_user_business_units`, tetapi model/controller yang direview belum menggunakan relasi tersebut untuk membatasi akses. Pemeriksaan permission saat ini masih pada tingkat Tenant melalui `User::hasPermission()`.
- **Dampak:** User yang memiliki permission pada Tenant berpotensi melihat atau mengelola seluruh Entity dan Business Unit di Tenant tersebut, walaupun nantinya ditetapkan hanya boleh mengakses sebagian scope.
- **Keputusan:** Scope kosong berarti tidak memiliki akses ke Entity maupun Business Unit. Akses seluruh Tenant hanya boleh diberikan melalui kewenangan tenant-wide yang dinyatakan secara eksplisit, bukan karena assignment scope kosong.
- **Rekomendasi lanjutan:** Definisikan aturan pewarisan scope Entity ke Business Unit dan penggabungan beberapa Role sebelum implementasi. Terapkan satu mekanisme scope yang konsisten pada query, policy/middleware, dan operasi tulis.
- **Status:** Prinsip default-deny disetujui; implementasi dan detail pewarisan scope masih terbuka.

### AUD-002-05 — Business Unit dapat dibuat di bawah Entity nonaktif
- **Risiko:** Sedang.
- **Kondisi:** Validasi `storeBusinessUnit()` memastikan Entity berasal dari Tenant aktif yang sama, tetapi belum mensyaratkan `entities.is_active = true`.
- **Dampak:** Struktur organisasi baru dapat ditambahkan di bawah Entity yang sudah dinonaktifkan.
- **Rekomendasi:** Tentukan kebijakan status organisasi. Jika Entity nonaktif tidak boleh menerima unit baru, tambahkan syarat `is_active = true` pada validasi dan test negatif.
- **Status:** Open — menunggu penetapan kebijakan status.

### AUD-002-06 — Tampilan organisasi belum membedakan data aktif dan nonaktif
- **Risiko:** Rendah–Sedang.
- **Kondisi:** Query halaman organisasi memuat seluruh Entity dan relasi Business Unit tanpa filter status aktif.
- **Dampak:** Data nonaktif dapat tampil bercampur dengan organisasi operasional aktif; pengguna dapat salah menganggap data tersebut masih berlaku.
- **Rekomendasi:** Tentukan kebutuhan tampilan: default hanya aktif dengan filter/opsi arsip untuk nonaktif, atau tampilkan seluruh data dengan status yang terlihat jelas.
- **Status:** Open — keputusan UI/UX diperlukan.

### AUD-002-07 — Penyimpanan logo belum konsisten menggunakan transaksi dan kompensasi file
- **Risiko:** Rendah.
- **Kondisi:** Penyimpanan logo Entity dan Business Unit dilakukan setelah record dibuat; penyimpanan logo Tenant mengganti path lalu menyimpan model. Operasi file dan database tidak berada dalam satu transaksi/kompensasi menyeluruh.
- **Dampak:** Kegagalan di antara operasi file dan database dapat meninggalkan file yatim atau path yang tidak sesuai.
- **Rekomendasi:** Saat alur upload dikembangkan lebih lanjut, gunakan penanganan kegagalan yang menghapus file baru jika penyimpanan database gagal; hapus file lama hanya setelah perubahan database berhasil. Pertimbangkan transaksi database untuk perubahan record.
- **Status:** Open — penyempurnaan reliability, bukan blocker untuk audit isolasi Tenant.

## Kesimpulan AUD-002

Pemisahan Tenant pada relasi Entity dan Business Unit sudah didukung oleh composite foreign key dan uniqueness constraint pada migration. Namun, pembatasan akses sampai tingkat Entity dan Business Unit belum aktif meskipun tabel scope sudah disiapkan. Hal ini menjadi temuan utama yang harus dibereskan sebelum ZAVIO mengaktifkan pengguna dengan akses organisasi terbatas.

Belum ada migration yang dijalankan pada database development. Karena itu, validasi constraint database masih bersifat review statis terhadap migration dan wajib dilanjutkan dengan pengujian setelah struktur database disetujui dan diterapkan.

## Batas audit

Review ini belum mencakup implementasi query seluruh modul, kebijakan arsip/penghapusan organisasi, audit trail perubahan master, concurrency, dan pengujian langsung constraint PostgreSQL.


## Keputusan Arsitektur — Organization Access Scope

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:** Prinsip **default-deny** untuk scope Entity dan Business Unit.
1. Membership Tenant tidak otomatis memberikan akses ke seluruh Entity atau Business Unit.
2. Scope Entity/Business Unit yang kosong berarti user tidak memiliki akses ke objek organisasi tersebut.
3. Akses seluruh Tenant hanya boleh diberikan melalui kewenangan tenant-wide yang eksplisit.
4. Implementasi harus memeriksa scope pada pembacaan data dan operasi tulis, bukan hanya menyembunyikan menu atau tombol.
5. Detail pewarisan assignment Entity ke Business Unit dan penggabungan beberapa Role harus ditetapkan dalam desain authorization sebelum kode scope dibuat.

Keputusan ini menjadi dasar remediasi AUD-002 dan audit Role & Permission berikutnya.
