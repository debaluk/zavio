# ZAVIO — Spesifikasi Database Tahap 1: Organization Configuration

- Versi: 1.0
- Tanggal: 2026-12-07
- Branch: `main`
- Status: **Spesifikasi desain untuk review — belum dibuat sebagai migration**
- Referensi: `docs/database/DATABASE_BLUEPRINT_v1.0.md`

## 1. Tujuan

Melengkapi fondasi organisasi agar Tenant dapat mengelola gudang, pengaturan Entity/Business Unit, tahun buku, periode akuntansi, dan penomoran dokumen.

Tahap ini tidak mengubah struktur 19 tabel fondasi yang sudah diterapkan. Semua tabel baru memakai UUID dan menjaga batas Tenant serta Entity melalui composite foreign key.

## 2. Koreksi terhadap blueprint

Migration fondasi yang sudah ada ternyata telah menyediakan:
- `tenants.logo_path`
- `entities.logo_path`
- `business_units.logo_path`

Karena itu, **tidak dibuat tabel `entity_logos` atau `business_unit_logos`**. Metadata path sudah cukup untuk kebutuhan logo tunggal aktif per scope. File tetap disimpan di object storage; database hanya menyimpan path. Prioritas kop laporan: BU → Entity → Tenant.

## 3. Tabel yang direncanakan

Total: 7 tabel.

### 3.1 `warehouses`

Gudang selalu dimiliki satu Business Unit. Satu BU dapat memiliki banyak gudang.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK ke Tenant |
| business_unit_id | UUID | Tidak | FK komposit ke BU; Entity diturunkan dari BU |
| code | VARCHAR(30) | Tidak | Unik dalam BU |
| name | VARCHAR(150) | Tidak | Nama gudang |
| description | TEXT | Ya | Keterangan |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, business_unit_id)` → `business_units(tenant_id, id)`.
- Entity tidak disimpan ulang karena dapat diturunkan melalui Business Unit; ini menghindari redundansi dan risiko Entity tidak cocok dengan BU.
- Unique `(business_unit_id, code)`.
- Index `(tenant_id, business_unit_id, is_active)`.

### 3.2 `entity_settings`

Pengaturan fleksibel pada tingkat Entity, misalnya mata uang dasar atau preferensi operasional yang tidak perlu menjadi kolom khusus.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | FK komposit ke Entity |
| setting_key | VARCHAR(100) | Tidak | Kunci pengaturan |
| setting_value | JSONB | Tidak | Nilai terstruktur |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, entity_id)` → `entities(tenant_id, id)`.
- Unique `(entity_id, setting_key)`.
- Index `(tenant_id, entity_id)`.

### 3.3 `business_unit_settings`

Pengaturan khusus BU. Tidak boleh digunakan untuk menyimpan kebijakan yang seharusnya berlaku pada seluruh Entity.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| business_unit_id | UUID | Tidak | FK komposit ke BU |
| setting_key | VARCHAR(100) | Tidak | Kunci pengaturan |
| setting_value | JSONB | Tidak | Nilai terstruktur |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, business_unit_id)` → `business_units(tenant_id, id)`.
- Unique `(business_unit_id, setting_key)`.
- Index `(tenant_id, business_unit_id)`.

### 3.4 `fiscal_years`

Tahun buku dimiliki Entity, bukan BU. Semua BU dalam Entity menggunakan tahun buku yang sama.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | FK komposit ke Entity |
| code | VARCHAR(20) | Tidak | Contoh FY2027 |
| name | VARCHAR(100) | Tidak | Nama tahun buku |
| starts_on | DATE | Tidak | Awal tahun buku |
| ends_on | DATE | Tidak | Akhir tahun buku |
| status | VARCHAR(20) | Tidak | draft / open / closed |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, entity_id)` → `entities(tenant_id, id)`.
- Unique `(entity_id, code)`.
- Check `ends_on >= starts_on`.
- Index `(tenant_id, entity_id, status)`.
- Periode tahun buku yang saling tumpang tindih harus dicegah oleh domain service/transaksi; validasi lintas baris tidak cukup dengan CHECK biasa.

### 3.5 `accounting_periods`

Periode akuntansi berada pada Entity dan menjadi referensi posting jurnal.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| fiscal_year_id | UUID | Tidak | FK komposit ke Fiscal Year |
| period_no | SMALLINT | Tidak | Nomor urut periode |
| code | VARCHAR(20) | Tidak | Contoh 2027-01 |
| name | VARCHAR(100) | Tidak | Nama periode |
| starts_on | DATE | Tidak | Tanggal awal |
| ends_on | DATE | Tidak | Tanggal akhir |
| status | VARCHAR(20) | Tidak | open / closed |
| closed_at | TIMESTAMP | Ya | Waktu penutupan |
| closed_by | UUID | Ya | User penutup |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, entity_id)` → `entities(tenant_id, id)`.
- FK `(tenant_id, entity_id, fiscal_year_id)` → Fiscal Year dengan unique key pendukung `(tenant_id, entity_id, id)`.
- Unique `(fiscal_year_id, period_no)` dan `(entity_id, code)`.
- Check `period_no > 0` dan `ends_on >= starts_on`.
- FK `closed_by` → users, nullable, `nullOnDelete`.
- Index `(tenant_id, entity_id, status, starts_on)`.
- Tanggal periode harus berada dalam rentang tahun buku induk; validasi dilakukan pada service dan test.

### 3.6 `numbering_profiles`

Aturan penomoran dokumen ditetapkan per Entity dan jenis dokumen. Format harus dapat mendukung nomor dengan/ tanpa kode BU.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | FK komposit ke Entity |
| document_type | VARCHAR(50) | Tidak | Kode jenis dokumen |
| name | VARCHAR(100) | Tidak | Nama aturan |
| reset_policy | VARCHAR(20) | Tidak | never / monthly / yearly |
| numbering_scope | VARCHAR(20) | Tidak | entity / business_unit |
| include_business_unit | BOOLEAN | Tidak | Default false |
| format_pattern | VARCHAR(150) | Tidak | Pola format nomor |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, entity_id)` → Entity.
- Unique `(entity_id, document_type)` untuk satu profil aktif/utama per jenis dokumen pada baseline.
- Check `reset_policy` dan `numbering_scope` hanya menerima nilai yang ditentukan.
- Bila `numbering_scope = business_unit`, generator wajib menerima BU yang berada dalam Entity tersebut.
- `include_business_unit` hanya mengatur tampilan nomor; tidak dengan sendirinya menentukan scope counter.

### 3.7 `document_sequences`

Counter nomor dokumen. Satu baris menyimpan counter untuk satu profil, periode reset, dan scope counter.

| Kolom | Tipe PostgreSQL | Null | Aturan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| numbering_profile_id | UUID | Tidak | FK komposit ke Profile |
| business_unit_id | UUID | Ya | Diisi bila counter scoped BU |
| scope_key | VARCHAR(40) | Tidak | `ENTITY` atau UUID BU sebagai kunci unik non-null |
| period_key | VARCHAR(20) | Tidak | `ALL`, `YYYY`, atau `YYYYMM` |
| last_number | BIGINT | Tidak | Default 0 |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

**Constraint**
- FK `(tenant_id, entity_id)` → Entity.
- FK profile komposit untuk memastikan profile berasal dari Entity yang sama.
- FK `(tenant_id, business_unit_id)` → BU jika BU tidak null.
- Unique `(numbering_profile_id, scope_key, period_key)`.
- Check `last_number >= 0`.
- Bila scope Entity, `business_unit_id` harus null dan `scope_key = ENTITY`.
- Bila scope BU, `business_unit_id` wajib terisi dan `scope_key` harus sama dengan UUID BU.
- Counter harus dinaikkan atomik di dalam database transaction dengan row lock (`SELECT ... FOR UPDATE`) atau operasi atomic update. Jangan memakai pola read-then-write tanpa lock.

## 4. Aturan penomoran

| Reset policy | period_key | Reset counter |
|---|---|---|
| never | ALL | Tidak reset |
| yearly | YYYY | Setiap tahun buku kalender/nomor tahun yang disepakati |
| monthly | YYYYMM | Setiap bulan |

Catatan: aturan reset `yearly` harus mengikuti kalender tahun atau tahun buku. Keputusan default untuk baseline adalah tahun kalender; bila Entity memakai tahun buku non-kalender, implementasi generator harus menggunakan fiscal year key. Keputusan ini perlu dikunci sebelum coding generator.

Contoh pola format (ilustrasi):
- `{YYYY}/{MM}/{TYPE}/{SEQ}`
- `{YYYY}/{BU}/{TYPE}/{SEQ}`
- `{ENTITY}/{TYPE}/{SEQ}`

Format final dan token yang diizinkan ditangani oleh Document Number Generator, bukan disusun bebas oleh setiap modul.

## 5. Relasi dan batas organisasi

- Tenant 1—N Entity (sudah ada).
- Entity 1—N BU (sudah ada).
- BU 1—N Warehouse (Tahap 1).
- Entity 1—N Fiscal Year 1—N Accounting Period.
- Entity 1—N Numbering Profile 1—N Document Sequence.
- Entity settings terikat Entity; BU settings terikat BU.
- Tidak ada COA atau tahun buku di level BU.
- Semua query dan operasi tetap melewati TenantContext dan OrganizationAccess. FK database melindungi integritas relasi, bukan menggantikan authorization scope.

## 6. Urutan migration yang diusulkan

Satu migration tahap 1 dapat dibuat atau dipisah dua migration bila constraint komposit memerlukan urutan lebih jelas:

1. `warehouses`
2. `entity_settings`, `business_unit_settings`
3. `fiscal_years`
4. `accounting_periods`
5. `numbering_profiles`
6. `document_sequences`

Migration harus menyediakan unique key pendukung untuk setiap target composite FK. Jangan menambahkan FK yang hanya mengandalkan UUID jika relasi harus berada pada Tenant/Entity yang sama.

## 7. Test wajib sebelum migration dianggap siap

- Tenant A tidak dapat membuat gudang untuk BU Tenant B.
- Gudang selalu mewarisi Entity dari BU induknya; tidak ada kolom Entity duplikat yang dapat tidak sinkron.
- Kode gudang boleh sama pada BU berbeda, tetapi tidak boleh duplikat pada BU yang sama.
- Entity A tidak dapat membaca/mengubah settings Entity B.
- BU A tidak dapat membaca/mengubah settings BU B.
- Fiscal year dan period tidak dapat dibuat lintas Tenant.
- Accounting period harus berada dalam rentang fiscal year induk.
- Periode dan fiscal year duplikat ditolak oleh unique constraint.
- Numbering profile tidak dapat dipakai oleh Entity lain.
- Counter BU tidak dapat dipakai BU lain atau Entity lain.
- Dua proses bersamaan tidak menghasilkan nomor dokumen yang sama (integration test PostgreSQL).
- Semua test feature tetap berjalan pada SQLite in-memory; perilaku PostgreSQL-specific diuji terpisah.

## 8. Keputusan yang perlu dikunci sebelum coding generator

1. Reset tahunan mengikuti tahun kalender atau tahun buku Entity. Rekomendasi desain: dukung keduanya, default tahun kalender.
2. Apakah nomor dokumen wajib unik per Entity atau per BU. Rekomendasi: default per Entity; opsi per BU di profile.
3. Format token nomor final. Rekomendasi: satu generator terpusat dengan token terdokumentasi.

**Status akhir:** struktur Tahap 1 telah dirinci untuk review. Belum ada migration, model, atau perubahan database yang dibuat.


## 9. Status implementasi

Spesifikasi ini telah diterjemahkan ke source code pada branch `main`:
- Migration: `2026_12_07_000002_create_organization_configuration_tables.php`.
- Tujuh model dan relasi organisasi.
- `DocumentNumberGenerator` dengan counter atomik, reset bulanan/tahunan/tidak pernah, dan token format.
- Feature test pada `OrganizationConfigurationTest`.

Keputusan implementasi untuk baseline:
- Reset tahunan menggunakan tahun kalender.
- Reset bulanan menggunakan tahun-bulan dokumen.
- Reset never menggunakan satu counter sepanjang waktu.
- Scope counter default ditentukan oleh `numbering_scope` (Entity atau BU).
- Token `{SEQ}` wajib dan ditampilkan enam digit; token lain: `{YYYY}`, `{MM}`, `{TYPE}`, `{ENTITY}`, `{BU}`.
- Token `{BU}` memerlukan `include_business_unit = true` dan BU yang valid dalam Entity profil.

**Gerbang validasi:** migration belum dijalankan dan test belum dieksekusi oleh assistant. Jalankan validasi SQLite in-memory serta PostgreSQL development setelah pengguna melakukan pull; jangan jalankan migration production tanpa persetujuan terpisah.

## 10. Kebijakan penghapusan tahun buku dan periode

- Entity tidak dapat dihapus secara fisik selama masih memiliki Fiscal Year atau Accounting Period.
- Fiscal Year tidak dapat dihapus selama masih memiliki Accounting Period (`ON DELETE RESTRICT`).
- Accounting Period tidak dapat dihapus selama masih direferensikan oleh jurnal atau saldo periode pada Accounting Core.
- Penghapusan tahun buku/periode bukan operasi administratif biasa. Data yang telah menjadi bagian histori akuntansi dipertahankan; Entity atau periode yang tidak digunakan ditutup/dinonaktifkan sesuai lifecycle, bukan dihapus untuk membersihkan histori.
