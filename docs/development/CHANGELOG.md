# ZAVIO — CHANGELOG

Dokumen ini mencatat perkembangan resmi ZAVIO. Setiap perubahan kode, fitur, database, dokumentasi, dan konfigurasi yang relevan wajib dapat ditelusuri melalui Git.

## Format Entri

Setiap entri minimal memuat:
- ID perubahan
- Tanggal
- Versi
- Modul/area
- Jenis perubahan
- Ringkasan dan rincian
- Referensi migration (jika ada)
- Referensi audit/testing
- Git branch dan commit
- Status

## Riwayat Perubahan

### LOG-001 — Penetapan Development Control

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.0 (baseline dokumentasi)
- **Area:** Development Governance
- **Jenis:** Added / Documentation
- **Status:** Recorded — initial changelog committed

**Ringkasan**

Menetapkan pola pengendalian pengembangan ZAVIO berdasarkan tiga catatan wajib: Migration, Audit, dan Changelog, dengan Git sebagai version control.

**Rincian**
1. Migration mencatat perubahan skema database, termasuk tabel, kolom, index, foreign key, dan rollback.
2. Audit mencatat objek pemeriksaan, temuan, dampak/risiko, rekomendasi, serta hasil pengujian dan validasi.
3. Changelog mencatat perkembangan produk dan perubahan kode.
4. Ketiga catatan menggunakan penomoran independen: `MIG-###`, `AUD-###`, dan `LOG-###`.
5. Perubahan kode harus ditautkan ke branch dan commit Git.
6. Perubahan database harus menggunakan migration. Migration yang sudah diterapkan pada lingkungan bersama tidak diedit sembarangan; koreksi dilakukan melalui migration baru.
7. Fitur tidak dinyatakan selesai sebelum pengujian dan validasi yang sesuai.
8. Perubahan arsitektur yang telah disepakati harus dievaluasi dan disetujui sebelum diterapkan.

**Referensi**
- Migration: tidak ada (entri tata kelola).
- Audit: validasi implementasi belum dilakukan; entri ini mencatat penetapan tata kelola.
- Git branch: `main`.
- Git commit: lihat commit yang membuat file ini pada riwayat Git repository.

---

### LOG-003 — Remediasi Batas Akses Tenant dan Status Akun

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.1
- **Area:** Identity, Tenant Isolation, Authorization
- **Jenis:** Fixed / Security / Tests / Documentation
- **Branch:** `main`
- **Status:** Implemented and verified — 11 tests passed (22 assertions) on development server.

**Ringkasan**

Menerapkan keputusan bahwa Platform Admin hanya mengelola Control Plane dan tidak memperoleh akses workspace operasional Tenant secara otomatis.

**Rincian**
1. Menghapus bypass Platform Admin dari pemeriksaan membership dan permission Tenant.
2. Menolak akses Platform Admin ke middleware konteks Tenant dan pemilihan workspace operasional.
3. Menambahkan middleware pemeriksaan status akun pada setiap request terautentikasi. Status user di-refresh dari database; akun nonaktif di-logout dan sesi diinvalidasi.
4. Menggunakan `TenantContext` sebagai sumber tenant untuk pemeriksaan permission.
5. Mengubah pengujian manajemen organisasi agar menggunakan membership dan permission Tenant yang eksplisit.
6. Menambahkan test negatif untuk akses workspace oleh Platform Admin dan sesi user yang dinonaktifkan.
7. Memperbarui dokumentasi batas Control Plane/Data Plane.

**Referensi**
- Migration: tidak ada.
- Audit: AUD-001; remediation test lulus.
- Testing: `php artisan test` — 11 tests passed, 22 assertions.
- Code commit: `9f3795c` (remediasi akses Tenant).
- Git branch: `main`.

---

### LOG-004 — Audit Tenant dan Organization Foundation

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.2
- **Area:** Tenant, Membership, Entity, Business Unit
- **Jenis:** Audit / Documentation
- **Branch:** `main`
- **Status:** Review recorded; findings open for policy decisions and remediation.

**Ringkasan**

Melakukan review statis terhadap model, migration, relasi organisasi, dan controller untuk memastikan pemisahan Tenant serta menilai kesiapan pembatasan akses Entity dan Business Unit.

**Rincian**
1. Memverifikasi adanya composite foreign key yang memastikan Business Unit dan Entity berada dalam Tenant yang sama.
2. Memverifikasi uniqueness constraint kode Entity per Tenant dan kode Business Unit per Entity.
3. Memverifikasi composite foreign key pada assignment Role terhadap Membership dan Tenant.
4. Mencatat bahwa tabel scope Entity/Business Unit sudah tersedia, tetapi belum diterapkan pada authorization dan query.
5. Mencatat validasi pembuatan Business Unit yang belum menolak Entity nonaktif.
6. Mencatat kebutuhan pembedaan tampilan data aktif dan nonaktif.
7. Mencatat risiko reliability pada alur penyimpanan logo lintas database dan file storage.

**Referensi**
- Migration: `2026_12_07_000001_create_zavio_foundation_tables.php` (review statis; belum dijalankan).
- Audit: AUD-002.
- Testing: validasi database belum dilakukan karena migration belum dijalankan.
- Audit document commit: `9a9074a`.
- Git branch: `main`.


---

### LOG-005 — Keputusan Default-Deny untuk Organization Scope

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.3
- **Area:** Authorization, Entity Scope, Business Unit Scope
- **Jenis:** Architecture Decision / Documentation
- **Branch:** `main`
- **Status:** Decision approved; implementation pending.

**Keputusan**
1. Membership Tenant tidak otomatis memberikan akses ke seluruh Entity atau Business Unit.
2. Scope Entity/Business Unit kosong berarti user tidak memiliki akses ke objek organisasi tersebut.
3. Akses seluruh Tenant hanya diberikan melalui kewenangan tenant-wide yang eksplisit.
4. Scope wajib diperiksa pada query data dan operasi tulis.
5. Aturan pewarisan scope Entity ke Business Unit dan penggabungan beberapa Role harus ditetapkan sebelum implementasi authorization.

**Referensi**
- Audit: AUD-002, bagian Keputusan Arsitektur — Organization Access Scope.
- Migration: belum ada perubahan.
- Code: belum ada perubahan.
- Git branch: `main`.


---

### LOG-006 — Audit Role & Permission

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.4
- **Area:** Identity, Membership, Role, Permission, Organization Scope
- **Jenis:** Audit / Documentation
- **Branch:** `main`
- **Status:** Review recorded; findings open.

**Ringkasan**
Melakukan review statis terhadap model Role, Permission, TenantUser, pemeriksaan permission, middleware, migration, dan test yang tersedia.

**Temuan utama**
1. Role sudah terikat pada Tenant dengan composite foreign key pada assignment membership-role.
2. Permission merupakan katalog global, sedangkan Role dimiliki Tenant.
3. Pemeriksaan permission saat ini hanya pada tingkat Tenant dan belum menerapkan Organization Scope.
4. Belum ada representasi eksplisit untuk akses tenant-wide sesuai keputusan Default-Deny.
5. Kode saat ini menggabungkan permission beberapa Role dengan aturan allow-union.
6. Flag `is_system` belum disertai proteksi pengelolaan Role sistem pada objek yang direview.
7. Test negatif integritas Role lintas Tenant belum tersedia.

**Referensi**
- Audit: AUD-003.
- Migration: `2026_12_07_000001_create_zavio_foundation_tables.php` (review statis; belum dijalankan).
- Testing: belum ada test baru; pengujian PostgreSQL menunggu migration.
- Code: tidak ada perubahan.
- Git branch: `main`.


---

### LOG-007 — Keputusan Allow-Union untuk Permission

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.5
- **Area:** Authorization, Role & Permission
- **Jenis:** Architecture Decision / Documentation
- **Branch:** `main`
- **Status:** Decision approved; implementation pending.

**Keputusan**
1. Permission dari beberapa Role dalam satu Membership Tenant digabungkan dengan aturan Allow-Union.
2. Permission terpenuhi jika minimal satu Role aktif memberikan permission tersebut.
3. Tidak ada deny atau prioritas antar-Role pada baseline.
4. Allow-Union tidak memperluas Organization Scope.
5. Pemeriksaan scope Entity/Business Unit tetap mengikuti prinsip Default-Deny.
6. Akses tenant-wide harus eksplisit.

**Referensi**
- Audit: AUD-003, bagian rekomendasi aturan authorization.
- Code: belum ada perubahan.
- Git branch: `main`.


---

### LOG-008 — Usulan Desain Tenant-Wide Access dan Organization Scope

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.6
- **Area:** Authorization, Tenant-Wide Access, Entity Scope, Business Unit Scope
- **Jenis:** Architecture Proposal / Documentation
- **Branch:** `main`
- **Status:** Proposed; menunggu persetujuan kebijakan.

**Ringkasan**
Mendokumentasikan usulan pemisahan Permission, Organization Scope, dan Tenant-Wide Access sebelum implementasi authorization.

**Pokok usulan**
1. Permission khusus `organization.scope.tenant` sebagai representasi eksplisit akses seluruh organisasi dalam satu Tenant.
2. Assignment Entity mewariskan akses ke seluruh Business Unit di bawahnya, termasuk unit yang dibuat kemudian.
3. Assignment Business Unit hanya memberikan akses ke unit tersebut, bukan unit saudara.
4. Data/master tingkat Entity mensyaratkan assignment Entity atau tenant-wide access; assignment BU saja dibatasi pada data operasional BU.
5. Scope disimpan pada Membership melalui tabel `tenant_user_entities` dan `tenant_user_business_units`, bukan per Role.
6. Query baca, detail, export, pencarian, relasi, dan operasi tulis wajib menerapkan scope yang sama.

**Referensi**
- Audit: AUD-002 dan AUD-003, bagian Rancangan Authorization.
- Migration: tidak ada perubahan.
- Code: tidak ada perubahan.
- Git branch: `main`.


---

### LOG-009 — Persetujuan Aturan Tenant-Wide Access dan Organization Scope

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.7
- **Area:** Authorization, Tenant-Wide Access, Entity Scope, Business Unit Scope
- **Jenis:** Architecture Decision / Documentation
- **Branch:** `main`
- **Status:** Approved; implementation pending.

**Keputusan yang disetujui**
1. Tenant-Wide Access direpresentasikan oleh permission khusus `organization.scope.tenant`. Permission ini hanya memperluas scope organisasi dan tidak menggantikan permission tindakan.
2. Assignment Entity otomatis mencakup seluruh Business Unit di bawah Entity tersebut, termasuk Business Unit yang dibuat kemudian.
3. Assignment Business Unit saja hanya mencakup Business Unit yang ditetapkan dan tidak memberikan akses ke COA atau data keuangan tingkat Entity.

**Ketentuan pendukung**
- Scope tetap melekat pada Membership Tenant, bukan pada Role.
- Assignment Entity dan Business Unit digabungkan dengan union.
- Scope kosong berarti tidak memiliki akses.
- Seluruh query baca dan operasi tulis wajib menerapkan Organization Scope.

**Referensi**
- AUD-002 dan AUD-003, bagian Rancangan Authorization.
- AUDIT.md, bagian Rancangan Authorization — Tenant-Wide Access dan Pewarisan Organization Scope.
- Migration: tidak ada perubahan.
- Code dan test: tidak ada perubahan.


---

### LOG-010 — Rancangan Teknis Authorization Scope Service

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.8
- **Area:** Authorization, Organization Scope, Tenant Isolation
- **Jenis:** Technical Design / Documentation
- **Branch:** `main`
- **Status:** Design documented; implementation pending.

**Ringkasan**
Mendokumentasikan desain layanan pusat `OrganizationAccess` untuk menegakkan Default-Deny, Tenant-Wide Access, pewarisan Entity ke Business Unit, dan pembatasan data tingkat Entity.

**Pokok desain**
1. Scope tetap dibaca dari assignment Membership pada `tenant_user_entities` dan `tenant_user_business_units`.
2. Role menjadi sumber Permission melalui Allow-Union; scope tidak disimpan per Role.
3. Query Entity dan BU harus dibatasi TenantContext dan hasil resolusi scope.
4. Detail dan operasi tulis harus memvalidasi objek target, bukan hanya UUID.
5. Data tingkat Entity mensyaratkan assignment Entity atau tenant-wide permission.
6. Service eksplisit menjadi pusat aturan; Eloquent global scope tidak digunakan sebagai mekanisme utama.
7. Integrasi dimulai dari modul organisasi, lalu diperluas ke endpoint, relasi, export, dan modul lain.

**Referensi**
- AUDIT.md — Rancangan Teknis Authorization Scope Service.
- Tidak ada perubahan kode, migration, database, atau test.


---

### LOG-011 — Fondasi Organization Access Service

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.9
- **Area:** Authorization, Organization Scope, Tenant Isolation
- **Jenis:** Feature / Test / Documentation
- **Branch:** `main`
- **Status:** Implemented in source; execution validation pending.

**Perubahan**
1. Menambahkan relasi Entity dan Business Unit pada model `TenantUser`, dengan pembatasan pivot `tenant_id`.
2. Menambahkan `App\\Support\\Authorization\\OrganizationAccess` untuk resolusi tenant-wide, Entity scope, BU scope, validasi objek, dan query terfilter.
3. Menambahkan permission katalog `organization.scope.tenant` pada `DatabaseSeeder`.
4. Menambahkan `OrganizationAccessTest` untuk aturan Default-Deny, Entity inheritance, BU-only, tenant-wide, dan lintas Tenant.
5. Memperbarui AUDIT.md dengan batas implementasi dan gerbang validasi.

**Validasi**
- Test belum dijalankan; tidak ada klaim test lulus.
- Tidak ada migration baru atau eksekusi migration.
- Database tidak diubah.
- Controller organisasi belum diintegrasikan; enforcement menyeluruh belum tercapai.

**Referensi**
- AUDIT.md — Catatan Implementasi Authorization Scope — Tahap Fondasi.


### LOG-012 — Perbaikan PHP Namespace pada TenantUser

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.10
- **Area:** Identity, Membership, Organization Scope
- **Jenis:** Fixed / Test Support
- **Branch:** `main`
- **Status:** Source corrected; test rerun pending.

**Ringkasan**
Memperbaiki escaping backslash yang tidak valid pada namespace dan import statement model `TenantUser`.

**Rincian**
1. Mengubah namespace dari bentuk backslash ganda yang menyebabkan `ParseError` menjadi namespace PHP yang valid.
2. Memperbaiki seluruh import statement pada file yang sama.
3. Tidak mengubah relasi Membership, Role, Entity, atau Business Unit.
4. Tidak mengubah migration maupun database.

**Validasi**
- Kegagalan sebelumnya terjadi saat PHP memuat `TenantUser.php`; seluruh lima test berhenti sebelum assertion.
- Test `OrganizationAccessTest` perlu dijalankan ulang setelah perubahan ini.
- Belum ada klaim bahwa test telah lulus.

**Referensi**
- Code commit: `1109c0070eba0035ea3a22007b29781fe1c31a1b`.
- Audit: AUDIT.md — implementasi fondasi Authorization Scope.


## LOG-013 — Perbaikan relasi Role pada pemeriksaan Permission
- Memperbaiki relasi `TenantUser::roles()` agar filter `tenant_id` diterapkan pada instance Membership, bukan saat Eloquent membangun relasi kosong melalui `whereHas()`.
- Tujuan: memastikan pemeriksaan permission tenant-wide membaca Role yang benar-benar terpasang pada Membership aktif.
- Validasi test dijalankan oleh pengguna setelah menarik perubahan.


## LOG-014 — Integrasi Scope pada OrganizationController
- Daftar Entity pada halaman organisasi kini menggunakan `OrganizationAccess::entitiesQuery()` agar hanya menampilkan Entity dalam scope Membership.
- Perubahan identitas Tenant dan pembuatan Entity mensyaratkan akses scope tenant-wide, terpisah dari permission tindakan `organization.manage`.
- Pembuatan Business Unit memvalidasi Entity tujuan melalui query scope pengguna, bukan hanya berdasarkan Tenant.
- Menambahkan pengujian bahwa Business Unit tidak dapat dibuat pada Entity di luar scope Membership.
- Validasi test menunggu dijalankan pada environment pengembangan.


---

### LOG-015 — Validasi Migration dan Audit Integrasi Organization Scope

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.11
- **Area:** Database Foundation, Authorization, Organization
- **Jenis:** Validation / Audit / Documentation
- **Branch:** `main`
- **Status:** Migration applied and full test suite passed on development server.

**Validasi development**
1. Migration `2026_12_07_000001_create_zavio_foundation_tables` berstatus `[1] Ran`.
2. `php artisan test` menghasilkan **17 test lulus dengan 48 assertions**:
   - TenantContextTest: 2.
   - AuthenticationTest: 7.
   - OrganizationAccessTest: 5.
   - OrganizationManagementTest: 3.

**Hasil audit lanjutan**
1. Route web yang tersedia saat ini masih terbatas pada Dashboard dan pengelolaan organisasi; modul transaksi, laporan, export, pencarian, dan background job belum tersedia untuk diaudit.
2. Integrasi scope pada daftar Entity dan pembuatan Business Unit telah diperiksa.
3. Ditemukan bahwa assignment BU-only belum dapat ditampilkan melalui halaman organisasi karena view masih menyajikan BU secara nested di bawah daftar Entity. Dicatat sebagai AUD-004-01.
4. Temuan AUD-002-05, AUD-002-06, dan AUD-002-07 tetap terbuka.

**Referensi**
- Audit: AUD-004.
- Migration: `2026_12_07_000001_create_zavio_foundation_tables` — Batch 1, Ran.
- Testing: `php artisan test` — 17 tests passed, 48 assertions (dijalankan pengguna pada development server).
- Tidak ada perubahan kode aplikasi atau skema database pada entri ini.


---

### LOG-016 — Database Blueprint ZAVIO v1.0

- **Tanggal:** 2026-12-07
- **Area:** Database Architecture
- **Jenis:** Added / Architecture Documentation
- **Branch:** `main`
- **Status:** Blueprint drafted; schema migrations not created or executed.

**Ringkasan**
Mendokumentasikan target database ZAVIO per domain, membedakan 19 tabel fondasi yang sudah tersedia dari tabel target yang belum dibuat.

**Cakupan**
- Platform Control Plane dan database registry.
- Organization, fiscal period, numbering, dan metadata logo.
- Master data, sales, purchasing, inventory, finance, accounting/journal engine, AR/AP, audit, attachment, dan period closing.
- Batas Tenant/Entity/Business Unit/Warehouse, relasi inti, constraint, indeks minimum, serta urutan migration.
- Daftar keputusan yang masih terbuka dan tidak boleh diasumsikan.

**Referensi**
- Blueprint: `docs/database/DATABASE_BLUEPRINT_v1.0.md`.
- Migration: tidak ada.
- Database: tidak diubah.
- Git branch: `main`.


---

### LOG-017 — Spesifikasi Database Tahap 1: Organization Configuration

- **Tanggal:** 2026-12-07
- **Area:** Database Architecture / Organization
- **Jenis:** Added / Schema Specification
- **Branch:** `main`
- **Status:** Spesifikasi tersedia; migration belum dibuat atau dijalankan.

**Cakupan**
- Spesifikasi 7 tabel: warehouses, entity_settings, business_unit_settings, fiscal_years, accounting_periods, numbering_profiles, document_sequences.
- Menentukan kolom, tipe PostgreSQL, nullability, primary/foreign keys, unique constraints, indexes, relasi organisasi, dan test wajib.
- Menghapus usulan tabel logo terpisah karena `logo_path` sudah tersedia pada Tenant, Entity, dan Business Unit.
- Warehouse hanya menyimpan BU pemilik; Entity diturunkan dari BU agar tidak menyimpan relasi redundan.

**Referensi**
- `docs/database/STAGE_1_ORGANIZATION_CONFIGURATION_v1.0.md`.
- Tidak ada migration atau perubahan database.


---

### LOG-018 — Implementasi Organization Configuration Tahap 1

- **Tanggal:** 2026-12-07
- **Area:** Organization, Fiscal Calendar, Document Numbering
- **Jenis:** Feature / Database / Models / Tests / Documentation
- **Branch:** `main`
- **Status:** Source committed; migration dan test execution menunggu validasi pengguna pada development.

**Perubahan**
1. Menambahkan migration `2026_12_07_000002_create_organization_configuration_tables` untuk tujuh tabel: warehouses, entity_settings, business_unit_settings, fiscal_years, accounting_periods, numbering_profiles, document_sequences.
2. Menambahkan unique key komposit pada `business_units` untuk menjaga konsistensi Tenant + Entity + BU.
3. Menambahkan tujuh Eloquent model dan relasi pada Entity serta BusinessUnit.
4. Menambahkan `DocumentNumberGenerator` dengan transaksi, upsert, row lock, reset never/yearly/monthly, dan token format terdokumentasi.
5. Menambahkan `OrganizationConfigurationTest` untuk integritas FK, JSON settings, fiscal period, dan generator nomor.
6. Menambahkan dokumentasi MIG-002 dan AUD-005.

**Validasi**
- Assistant tidak menjalankan migration.
- Assistant tidak menjalankan test.
- Tidak ada perubahan database runtime yang dilakukan.
- Pengujian concurrency counter pada PostgreSQL masih diperlukan.

**Referensi**
- Spesifikasi: `docs/database/STAGE_1_ORGANIZATION_CONFIGURATION_v1.0.md`.
- Migration: `docs/database/MIG-002_ORGANIZATION_CONFIGURATION.md`.
- Audit: AUD-005.


---

### LOG-019 — Perbaikan Syntax Test Organization Management

- **Tanggal:** 2026-12-07
- **Area:** Automated Tests
- **Jenis:** Fixed / Test
- **Branch:** `main`
- **Status:** Source corrected; rerun validation pending.

**Ringkasan**
Workflow CI pada commit sebelumnya menemukan PHP parse error di `OrganizationManagementTest.php` akibat fully-qualified class reference yang memiliki escaping backslash ganda.

**Perbaikan**
- Menambahkan import `App\\Models\\BusinessUnit`.
- Mengganti pemanggilan class yang malformed menjadi `BusinessUnit::create()`.

**Validasi**
- CI sebelumnya gagal sebelum PHPUnit menjalankan test.
- Perbaikan sudah masuk ke commit `afc163e`.
- Belum ada hasil CI/test ulang yang dapat dikonfirmasi.


---

### LOG-020 — Implementasi Database Master Data Tahap 2

- **Tanggal:** 2026-12-07
- **Area:** Master Data
- **Jenis:** Feature / Database / Models / Seeder / Tests / Documentation
- **Branch:** `main`
- **Status:** Source committed; migration dan test execution menunggu validasi development.

**Perubahan**
1. Menambahkan migration MIG-003 untuk delapan tabel master data: units_of_measure, item_categories, items, item_uom_conversions, customers, suppliers, payment_methods, tax_codes.
2. Menambahkan delapan model Eloquent beserta relasi dasar.
3. Menambahkan `UnitOfMeasureSeeder` dengan katalog awal sembilan satuan; seeder idempotent dan tidak menimpa data yang sudah ada.
4. Menambahkan relasi master data pada model Tenant.
5. Menambahkan `MasterDataTest` untuk tenant isolation, composite FK, UOM lintas Tenant, uniqueness, dan tax code.
6. Menambahkan dokumentasi spesifikasi Tahap 2, MIG-003, dan AUD-006.

**Validasi**
- Assistant tidak menjalankan migration.
- Assistant tidak menjalankan test.
- Tidak ada perubahan database runtime.
- PostgreSQL-specific CHECK constraints dan integritas migration harus divalidasi pada development/test PostgreSQL.

**Referensi**
- Specification: `docs/database/STAGE_2_MASTER_DATA_v1.0.md`.
- Migration note: `docs/database/MIG-003_MASTER_DATA.md`.
- Audit: AUD-006.


---

### LOG-021 — Penguatan Constraint Master Data PostgreSQL

- **Tanggal:** 2026-12-07
- **Area:** Master Data / Database Integrity
- **Jenis:** Fixed / Database Constraint
- **Branch:** `main`
- **Status:** Source committed; PostgreSQL validation pending.

**Perubahan**
Menambahkan PostgreSQL CHECK constraint untuk membatasi:
- item category dan item type: inventory / service / non_stock;
- payment method type: cash / bank / transfer / card / other;
- tax type: VAT / withholding / other;
- decimal places UOM: 0 sampai 6;
- conversion factor harus positif;
- tax rate 0 sampai 100;
- effective_to tidak boleh sebelum effective_from.

**Catatan**
Constraint database spesifik PostgreSQL ditambahkan saat migration berjalan pada PostgreSQL. SQLite in-memory tetap digunakan untuk feature test, sehingga seluruh constraint PostgreSQL wajib diuji pada PostgreSQL test database sebelum release.


---

### LOG-022 — Implementasi Database Accounting Core Tahap 3

- **Tanggal:** 2026-12-07
- **Area:** Accounting Core
- **Jenis:** Feature / Database / Models / Services / Tests / Documentation
- **Branch:** `main`
- **Status:** Source committed; CI validation in progress. Migration belum dijalankan.

**Perubahan**
1. Menambahkan migration MIG-004 untuk delapan tabel: accounts, account_mappings, journal_entries, journal_lines, journal_reversals, account_period_balances, group_accounts, group_account_mappings.
2. Menambahkan delapan model Eloquent dan relasi.
3. Menambahkan `JournalPostingService` dengan transaksi, locking, validasi akses Entity, periode, tanggal, akun, BU, dan keseimbangan jurnal.
4. Menambahkan `JournalReversalService` yang membentuk jurnal pembalik baru dan menandai jurnal asal reversed.
5. Menambahkan proteksi model agar jurnal posted/reversed tidak dapat diubah melalui Eloquent.
6. Menambahkan `AccountingCoreTest` untuk aturan posting, scope Entity, immutability, dan reversal.
7. Menambahkan spesifikasi fisik Tahap 3, dokumentasi MIG-004, dan AUD-007.

**Validasi**
- CI workflow `php-tests` untuk commit `31457b3` terdeteksi dan sedang berjalan saat pencatatan.
- Assistant tidak menjalankan migration.
- Tidak ada perubahan database runtime.
- Validasi PostgreSQL untuk CHECK, composite FK, dan concurrency masih diperlukan.

**Referensi**
- Specification: `docs/database/STAGE_3_ACCOUNTING_CORE_v1.0.md`.
- Migration note: `docs/database/MIG-004_ACCOUNTING_CORE.md`.
- Audit: AUD-007.


---

### LOG-023 — Koreksi Integritas Accounting Core Berdasarkan CI

- **Tanggal:** 2026-12-07
- **Area:** Accounting Core / Master Data
- **Jenis:** Fixed / Database / Model / CI
- **Branch:** `main`
- **Status:** Fixed; GitHub Actions run 166 berhasil.

**Temuan CI**
1. Composite FK Journal Entry ke Accounting Period gagal pada SQLite karena tabel `accounting_periods` belum memiliki unique candidate key `(tenant_id, entity_id, id)`.
2. Model `UnitOfMeasure` secara default mencari tabel `unit_of_measures`, sedangkan migration membuat `units_of_measure`.

**Perbaikan**
- MIG-004 menambahkan unique key `accounting_periods_tenant_entity_id_unique`; rollback MIG-004 juga menghapus unique key tersebut.
- Model UnitOfMeasure menetapkan nama tabel secara eksplisit menjadi `units_of_measure`.

**Hasil validasi**
- GitHub Actions run 166: PHP test command dan frontend asset build selesai dengan exit code sukses.
- PHPUnit melaporkan 32 warnings karena file `.env` tidak tersedia pada runner; tidak ada test failure pada run ini.
- Migration tetap belum dijalankan pada database pengguna.


---

### LOG-024 — Proteksi Penghapusan Entity pada Periode dan Accounting Core

- **Tanggal:** 2026-12-07
- **Area:** Database Integrity / Organization / Accounting Core
- **Jenis:** Fixed / Database Constraint / Documentation
- **Branch:** `main`
- **Status:** Source diperbarui; migration PostgreSQL belum dijalankan.

**Keputusan**
Entity tidak boleh dihapus secara fisik selama masih memiliki tahun buku, periode akuntansi, COA, mapping akun, atau jurnal. Entity yang tidak digunakan dinonaktifkan, bukan dihapus.

**Perubahan**
1. MIG-002 mengubah foreign key `fiscal_years → entities` menjadi `ON DELETE RESTRICT`.
2. MIG-002 mengubah foreign key `accounting_periods → entities` menjadi `ON DELETE RESTRICT`.
3. MIG-004 mengubah foreign key `accounts → entities`, `account_mappings → entities`, dan `journal_entries → entities` menjadi `ON DELETE RESTRICT`.
4. Cascade pada relasi konfigurasi non-akuntansi tidak diubah.
5. Tidak ada perubahan pada database runtime dan tidak ada migration yang dijalankan.

**Validasi**
- Perlu menjalankan ulang `php artisan migrate --pretend` setelah pull.
- Perlu memeriksa migration pada PostgreSQL dan menguji bahwa Entity dengan periode/COA/jurnal tidak dapat dihapus.
- MIG-002, MIG-003, dan MIG-004 tetap pending sampai pengguna menyetujui eksekusi migration.

**Referensi**
- `docs/database/MIG-002_ORGANIZATION_CONFIGURATION.md`.
- `docs/database/MIG-004_ACCOUNTING_CORE.md`.

---

### LOG-025 — Penguatan Proteksi Penghapusan Histori Akuntansi

- **Tanggal:** 2026-12-07
- **Area:** Database Integrity / Fiscal Calendar / Accounting Core / Consolidation
- **Jenis:** Fixed / Database Constraint / Tests / Documentation
- **Branch:** `main`
- **Status:** Source diperbarui; test dan validasi PostgreSQL menunggu dijalankan setelah pull.

**Perubahan**
1. MIG-002 mengubah relasi `accounting_periods → fiscal_years` menjadi `ON DELETE RESTRICT`.
2. MIG-004 mengubah relasi `journal_lines → journal_entries` menjadi `RESTRICT`.
3. MIG-004 mengubah kedua relasi `journal_reversals → journal_entries` menjadi `RESTRICT`.
4. MIG-004 mengubah relasi `account_period_balances → accounting_periods` menjadi `RESTRICT`.
5. MIG-004 mengubah relasi `group_account_mappings → accounts` menjadi `RESTRICT`.
6. Menambahkan test untuk memastikan Fiscal Year, Journal Entry, Accounting Period, dan Account tidak dapat dihapus ketika masih memiliki dependensi histori terkait.

**Dampak operasional**
- Penghapusan draft atau cache yang memang diperbolehkan harus dilakukan eksplisit melalui service yang memeriksa status dan dependensi.
- Histori posted/reversed tidak boleh dihapus; koreksi dilakukan melalui reversal atau jurnal penyesuaian.
- Tidak ada migration yang dijalankan dan database development pengguna tidak diubah.

**Referensi**
- Migration: MIG-002 dan MIG-004.
- Specification: STAGE_1_ORGANIZATION_CONFIGURATION_v1.0.md dan STAGE_3_ACCOUNTING_CORE_v1.0.md.
- Audit: AUD-009.
- Tests: OrganizationConfigurationTest dan AccountingCoreTest.

---

### LOG-026 — Perbaikan Urutan Self-Referencing Foreign Key MIG-003

- **Tanggal:** 2026-12-07
- **Area:** Database / Master Data / PostgreSQL
- **Jenis:** Bug Fix / Migration
- **Branch:** `main`
- **Status:** Source diperbaiki; menunggu verifikasi dan eksekusi ulang oleh pengguna.

**Temuan**
Percobaan MIG-003 gagal karena foreign key kategori yang mereferensikan `(tenant_id, id)` dibuat sebelum unique constraint komposit tersebut.

**Perubahan**
Deklarasi unique `(tenant_id, id)` dan `(tenant_id, code)` dipindahkan sebelum self-referencing foreign key pada `item_categories`. Desain relasi tetap sama.

**Dampak database**
MIG-002 berhasil. MIG-003 gagal dan MIG-004 belum dijalankan. Kondisi tabel hasil percobaan perlu diverifikasi sebelum mengulang migration. Tidak ada migration rollback atau eksekusi ulang yang dilakukan oleh assistant.

**Referensi:** AUD-010; MIG-003.

### LOG-027 — Perbaikan Urutan Composite Key MIG-004

- **Tanggal:** 2026-12-07
- **Area:** Database / Accounting Core / PostgreSQL
- **Jenis:** Bug Fix / Migration
- **Branch:** `main`
- **Status:** Source diperbaiki; menunggu verifikasi dan eksekusi ulang oleh pengguna.

**Temuan**
Percobaan MIG-004 gagal karena self-referencing FK pada `accounts` dibuat sebelum unique constraint komposit `(tenant_id, entity_id, id)`. Pemeriksaan juga menemukan urutan serupa pada `group_accounts`.

**Perubahan**
Unique composite keys pada kedua tabel dipindahkan sebelum deklarasi self-referencing FK. Bentuk relasi dan kebijakan `RESTRICT` tetap dipertahankan.

**Dampak database**
MIG-003 berhasil pada percobaan kedua. MIG-004 gagal dan belum tercatat berhasil. Kondisi tabel hasil percobaan perlu diverifikasi sebelum retry. Tidak ada rollback atau eksekusi migration yang dilakukan oleh assistant.

**Referensi:** AUD-011; MIG-004.


---

### LOG-028 — Audit Statis Finalisasi Accounting Core sebelum MIG-004

- **Tanggal:** 2026-12-07
- **Area:** Accounting Core / Database Integrity / Consolidation
- **Jenis:** Audit / Documentation / Development Control
- **Branch:** `main`
- **Status:** Audit source selesai; tidak ada perubahan schema yang diperlukan dari temuan statis ini. Validasi PostgreSQL tetap menunggu pengguna.

**Ringkasan**
Melakukan pemeriksaan ulang MIG-004 bersama MIG-001 sampai MIG-003, spesifikasi fisik Tahap 3, catatan MIG-004, dan riwayat audit sebelum migration dijalankan.

**Hasil pemeriksaan**
1. Composite foreign key Tenant + Entity untuk COA, journal, periode, Business Unit, dan mapping konsisten dengan struktur organisasi yang telah dibuat.
2. `journal_reversals.created_by` bersifat wajib dan menggunakan `RESTRICT`, sesuai spesifikasi; tidak diubah menjadi nullable.
3. `group_accounts` merupakan COA konsolidasi milik Tenant. Relasi tenant cascade dipertahankan sebagai perilaku penghapusan data milik Tenant, bukan sebagai penghapusan histori Entity. Kebijakan penghapusan Tenant secara keseluruhan tetap harus mengikuti kebijakan retensi Tenant.
4. Relasi histori yang sudah ditetapkan pada LOG-025 tetap menggunakan `RESTRICT`.
5. Validasi rentang efektif `group_account_mappings` agar tidak tumpang tindih dan pencegahan siklus hierarki akun merupakan validasi service; keduanya belum boleh dianggap selesai hanya karena constraint migration tersedia.
6. Tidak ditemukan alasan untuk mengubah migration MIG-004 hanya berdasarkan temuan statis yang diperiksa.

**Batas validasi**
- Pemeriksaan ini bersifat source review; bukan bukti migration berhasil pada PostgreSQL.
- PostgreSQL composite FK, CHECK constraints, rollback, serta perilaku penghapusan tetap harus diuji pada database development/test.
- MIG-004 tidak dijalankan dan database runtime tidak diubah.

**Referensi**
- Migration: `2026_12_07_000004_create_accounting_core_tables.php`.
- Specification: `docs/database/STAGE_3_ACCOUNTING_CORE_v1.0.md`.
- Migration note: `docs/database/MIG-004_ACCOUNTING_CORE.md`.
- Audit: AUD-012.
- Git commit audit: `c5905aa4c21664cd5812da978ca60f1177886de2`.

---

### LOG-029 — Pemisahan Akun Bootstrap Platform dan Tenant

- **Tanggal:** 2026-12-07
- **Area:** Identity / Authentication / Tenant Isolation / Database Seeder
- **Jenis:** Feature / Security / Seeder / Tests / Documentation
- **Branch:** `main`
- **Status:** Source committed; pengujian otomatis menunggu hasil GitHub Actions/development server.

**Ringkasan**

Memisahkan akun awal Platform Administrator dan Tenant Administrator agar sejalan dengan batas Control Plane dan Tenant Workspace.

**Perubahan**

1. Menambahkan `PlatformAdminSeeder` untuk membuat akun dengan flag `is_platform_admin = true`.
2. Menambahkan `DemoTenantAdminSeeder` untuk membuat akun terpisah, membership Tenant Demo, role `tenant-admin`, dan permission katalog.
3. Platform Admin tidak lagi diberi membership atau role Tenant. Seeder Demo juga membersihkan seluruh membership akun berstatus Platform Admin pada Tenant Demo, termasuk akun lama dari seeder sebelumnya.
4. Tenant Admin memperoleh permission tenant-wide eksplisit melalui `organization.scope.tenant`, sesuai keputusan LOG-009.
5. Kredensial bootstrap dibaca dari konfigurasi `config/zavio.php` yang bersumber dari environment `.env`; tidak ada password default yang disimpan di repository.
6. Kedua seeder aman dijalankan ulang tanpa membuat akun, Tenant, membership, atau role duplikat. Password bootstrap akan diselaraskan kembali dengan nilai `.env` setiap kali seeder dijalankan pada environment local.
7. `DatabaseSeeder` hanya memanggil seeder akun bootstrap pada environment `local`; kedua seeder juga menolak eksekusi langsung di luar environment `local`/`testing`.
8. Login hanya melakukan auto-select terhadap Tenant yang statusnya `active`; Platform Admin membersihkan konteks Tenant dari sesi sebelum diarahkan ke Control Plane.

**Validasi**

- Menambahkan `BootstrapAdminSeederTest` untuk pemisahan akun, membership, permission tenant-wide, dan idempotensi.
- Menambahkan test login agar Tenant nonaktif tidak otomatis dipilih.
- Pengujian otomatis belum dijalankan saat commit dibuat; hasil GitHub Actions pada `main` wajib diperiksa sebelum dinyatakan lulus.
- Test regresi mencakup pembersihan membership akun Platform Admin lama.
- Tidak ada migration atau perubahan database schema.

**Referensi**

- Code: `database/seeders/PlatformAdminSeeder.php`, `database/seeders/DemoTenantAdminSeeder.php`, `config/zavio.php`.
- Tests: `tests/Feature/BootstrapAdminSeederTest.php`.
- Changelog: LOG-029.
