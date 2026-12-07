# ZAVIO — Spesifikasi Database Tahap 3: Accounting Core

- Versi: 1.0
- Tanggal: 2026-12-07
- Branch: `main`
- Status: Physical schema specification
- Referensi: Database Blueprint v1.0, MIG-002, dan keputusan arsitektur COA Entity.

## 1. Tujuan dan batas

Tahap ini membangun fondasi akuntansi:
- COA operasional pada tingkat Entity.
- Mapping sumber transaksi ke akun.
- General Journal dan Journal Lines.
- Reversal jurnal yang dapat ditelusuri.
- Saldo periode sebagai cache yang dapat dibangun ulang.
- COA grup dan mapping akun Entity untuk konsolidasi.

**Prinsip wajib**
1. Satu Entity memiliki satu COA operasional bersama untuk seluruh Business Unit.
2. BU bukan pemilik COA. BU hanya menjadi dimensi pelaporan pada baris jurnal.
3. Journal Entry wajib berada pada satu Entity dan satu Accounting Period milik Entity tersebut.
4. Journal Line hanya boleh menggunakan akun dari Entity yang sama dengan Journal Entry.
5. Jurnal posted tidak boleh diedit atau dihapus. Koreksi melalui jurnal reversal atau jurnal penyesuaian baru.
6. Group COA terpisah dari COA operasional Entity; hanya dipakai untuk pemetaan konsolidasi.
7. Saldo ledger berasal dari journal lines yang posted. Tabel saldo periode hanya cache/rebuildable.

## 2. Kepemilikan dan tenancy

- `accounts`, `account_mappings`, `journal_entries`, `journal_lines`, `journal_reversals`, dan `account_period_balances` dimiliki Entity dengan `tenant_id` dan `entity_id`.
- `group_accounts` dimiliki Tenant karena satu grup dapat memetakan COA beberapa Entity dalam Tenant yang sama.
- `group_account_mappings` menghubungkan akun Entity dengan Group Account pada Tenant yang sama.
- Semua query tetap dibatasi TenantContext dan OrganizationAccess. FK bukan pengganti authorization.

## 3. Tabel dan kolom fisik

Total: 8 tabel.

### 3.1 `accounts` — COA Entity

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| entity_id | UUID | Tidak | FK Entity dalam Tenant |
| parent_id | UUID | Ya | Akun induk dalam Entity sama |
| code | VARCHAR(40) | Tidak | Unik per Entity |
| name | VARCHAR(180) | Tidak | Nama akun |
| account_type | VARCHAR(30) | Tidak | asset / liability / equity / revenue / expense |
| normal_balance | VARCHAR(10) | Tidak | debit / credit |
| is_postable | BOOLEAN | Tidak | Default true |
| is_active | BOOLEAN | Tidak | Default true |
| description | TEXT | Ya | Keterangan |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit `(tenant_id, entity_id)` → `entities(tenant_id, id)`.
- FK komposit `(tenant_id, entity_id, parent_id)` → `accounts(tenant_id, entity_id, id)`.
- Unique `(entity_id, code)`.
- Unique target `(tenant_id, entity_id, id)`.
- Index `(tenant_id, entity_id, account_type, is_active)`.
- Check account_type dan normal_balance sesuai daftar.
- Parent tidak boleh dirinya sendiri. Siklus hierarki harus dicegah pada service.
- Akun yang sudah dipakai jurnal tidak boleh dihapus; nonaktifkan. Akun induk yang memiliki child atau transaksi tidak boleh menjadi postable.

### 3.2 `account_mappings` — Mapping sumber ke COA

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| source_module | VARCHAR(40) | Tidak | Modul sumber |
| source_key | VARCHAR(80) | Tidak | Kunci peristiwa/jenis transaksi |
| account_id | UUID | Tidak | Akun COA Entity |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK Entity dan FK komposit akun `(tenant_id, entity_id, account_id)`.
- Unique `(entity_id, source_module, source_key)`.
- Index `(tenant_id, entity_id, account_id)`.
- Mapping tidak boleh menunjuk akun nonaktif atau non-postable; divalidasi pada service saat mapping disimpan dan digunakan.

### 3.3 `journal_entries` — Header General Journal

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Entity pemilik COA |
| business_unit_id | UUID | Ya | Dimensi BU, harus dalam Entity yang sama |
| period_id | UUID | Tidak | Accounting Period milik Entity |
| document_no | VARCHAR(60) | Tidak | Nomor jurnal |
| journal_date | DATE | Tidak | Tanggal jurnal |
| description | TEXT | Ya | Uraian |
| source_type | VARCHAR(80) | Ya | Modul/sumber asal |
| source_id | UUID | Ya | ID sumber; polymorphic, validasi service |
| status | VARCHAR(20) | Tidak | draft / posted / reversed |
| posted_at | TIMESTAMP | Ya | Waktu posting |
| posted_by | UUID | Ya | User yang posting |
| created_by | UUID | Ya | User pembuat |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit `(tenant_id, entity_id, period_id)` → `accounting_periods(tenant_id, entity_id, id)`.
- FK komposit `(tenant_id, entity_id, business_unit_id)` → `business_units(tenant_id, entity_id, id)`; nullable BU diperbolehkan.
- FK `posted_by` dan `created_by` → users.
- Unique `(entity_id, document_no)`.
- Unique target `(tenant_id, entity_id, id)`.
- Index `(tenant_id, entity_id, journal_date, status)`, `(tenant_id, entity_id, period_id)`, dan source reference.
- Check status pada daftar.
- Tanggal jurnal wajib berada di dalam rentang Accounting Period dan periode harus open ketika posting. Validasi dilakukan oleh Posting Service dalam transaksi.

### 3.4 `journal_lines` — Detail General Journal

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| journal_entry_id | UUID | Tidak | Header jurnal dalam Entity sama |
| account_id | UUID | Tidak | Akun dalam COA Entity sama |
| business_unit_id | UUID | Ya | Dimensi BU opsional, Entity sama |
| line_no | SMALLINT | Tidak | Urutan baris, mulai 1 |
| description | VARCHAR(255) | Ya | Uraian baris |
| debit | NUMERIC(20,2) | Tidak | Default 0 |
| credit | NUMERIC(20,2) | Tidak | Default 0 |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit ke Journal Entry dan Account menggunakan Tenant + Entity.
- FK komposit BU ke Business Unit; nullable.
- Unique `(journal_entry_id, line_no)`.
- Index `(tenant_id, entity_id, account_id)`, `(tenant_id, entity_id, business_unit_id)`.
- Check debit dan credit tidak negatif serta tepat salah satu sisi bernilai positif pada setiap baris.
- Total debit harus sama dengan total credit dan minimal dua baris saat posting. Aturan agregat ini divalidasi Posting Service, bukan CHECK per baris.

### 3.5 `journal_reversals` — Relasi jurnal pembalik

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| original_journal_id | UUID | Tidak | Jurnal asal |
| reversal_journal_id | UUID | Tidak | Jurnal pembalik |
| reason | TEXT | Tidak | Alasan reversal |
| created_by | UUID | Tidak | User pembuat reversal |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- Kedua jurnal direferensikan dengan FK komposit Tenant + Entity.
- Unique `original_journal_id` untuk mencegah reversal ganda.
- Unique `reversal_journal_id` agar satu jurnal pembalik tidak dipakai ulang.
- Check original dan reversal tidak boleh sama.
- Service memastikan jurnal asal berstatus posted dan jurnal pembalik memiliki baris debit/kredit yang dibalik.

### 3.6 `account_period_balances` — Cache saldo akun per periode

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Scope Entity |
| period_id | UUID | Tidak | Accounting Period |
| account_id | UUID | Tidak | Akun COA Entity |
| opening_debit | NUMERIC(20,2) | Tidak | Default 0 |
| opening_credit | NUMERIC(20,2) | Tidak | Default 0 |
| movement_debit | NUMERIC(20,2) | Tidak | Default 0 |
| movement_credit | NUMERIC(20,2) | Tidak | Default 0 |
| closing_debit | NUMERIC(20,2) | Tidak | Default 0 |
| closing_credit | NUMERIC(20,2) | Tidak | Default 0 |
| calculated_at | TIMESTAMP | Ya | Waktu kalkulasi |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit ke Accounting Period dan Account dengan Tenant + Entity.
- Unique `(period_id, account_id)`.
- Index `(tenant_id, entity_id, account_id, period_id)`.
- Data dapat dibangun ulang dari jurnal posted; bukan sumber kebenaran ledger.

### 3.7 `group_accounts` — COA konsolidasi Tenant

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Pemilik grup |
| parent_id | UUID | Ya | Parent Group Account dalam Tenant sama |
| code | VARCHAR(40) | Tidak | Unik per Tenant |
| name | VARCHAR(180) | Tidak | Nama akun grup |
| account_type | VARCHAR(30) | Tidak | Jenis akun |
| normal_balance | VARCHAR(10) | Tidak | debit / credit |
| is_active | BOOLEAN | Tidak | Default true |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit `(tenant_id, parent_id)` → `group_accounts(tenant_id, id)`.
- Unique `(tenant_id, code)`.
- Unique target `(tenant_id, id)`.
- Check account_type dan normal_balance.
- Group COA tidak dipakai untuk posting operasional.

### 3.8 `group_account_mappings` — Mapping COA Entity ke COA Grup

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| entity_id | UUID | Tidak | Entity asal |
| account_id | UUID | Tidak | Akun operasional Entity |
| group_account_id | UUID | Tidak | Akun COA grup |
| effective_from | DATE | Tidak | Mulai berlaku |
| effective_to | DATE | Ya | Akhir berlaku |
| created_at / updated_at | TIMESTAMP | Ya | Laravel timestamps |

Constraints/index:
- FK komposit akun Entity `(tenant_id, entity_id, account_id)`.
- FK komposit Group Account `(tenant_id, group_account_id)`.
- Unique `(entity_id, account_id, effective_from)`.
- Index `(tenant_id, entity_id, effective_from, effective_to)` dan `(tenant_id, group_account_id)`.
- Effective date tidak boleh terbalik. Rentang mapping akun yang sama tidak boleh tumpang tindih; validasi service.

## 4. Aturan posting jurnal

Posting Service wajib melakukan seluruh langkah berikut dalam satu transaksi database:
1. Lock header jurnal dan Accounting Period terkait.
2. Pastikan Tenant, Entity, period, dan tanggal jurnal konsisten.
3. Pastikan periode berstatus open.
4. Pastikan jurnal draft, memiliki minimal dua baris, total debit = total credit, dan total > 0.
5. Pastikan setiap akun aktif dan postable serta milik Entity yang sama.
6. Pastikan setiap BU line/header berada dalam Entity yang sama.
7. Pastikan setiap baris memiliki debit atau credit positif, tidak keduanya.
8. Set status posted, posted_at, posted_by.
9. Setelah posted, blokir perubahan dan penghapusan header maupun lines melalui service/policy.

Posting harus idempotent: jurnal yang sudah posted tidak dapat diposting ulang.

## 5. Kebijakan nominal dan mata uang

- Baseline awal menggunakan satu mata uang fungsional per Entity dan nominal `NUMERIC(20,2)`.
- Multi-currency, kurs historis, dan revaluasi belum termasuk karena belum diputuskan pada Blueprint.
- Nilai debit/kredit harus non-negatif dan tidak menggunakan floating point pada aplikasi; gunakan decimal/string decimal.

## 6. Urutan migration

MIG-004:
1. accounts
2. account_mappings
3. journal_entries
4. journal_lines
5. journal_reversals
6. account_period_balances
7. group_accounts
8. group_account_mappings

## 7. Test wajib

- Akun Entity A tidak dapat dipakai oleh Entity B atau Tenant lain.
- Parent COA lintas Entity ditolak.
- Kode akun unik dalam Entity, tetapi boleh sama pada Entity berbeda.
- Mapping sumber tidak boleh menunjuk akun Entity lain.
- Jurnal tidak dapat menunjuk periode atau BU Entity lain.
- Journal Line tidak dapat menunjuk akun/BU dari Entity lain.
- Debit/credit negatif dan kedua sisi positif pada satu line ditolak.
- Posting tidak seimbang atau kurang dari dua line ditolak.
- Posting pada periode closed ditolak.
- Tanggal jurnal di luar periode ditolak.
- Jurnal posted tidak dapat diedit, dihapus, atau diposting ulang melalui service.
- Reversal ganda ditolak; reversal mengacu jurnal pada Entity yang sama.
- Group Account dan mapping lintas Tenant ditolak.
- Saldo periode dapat dibangun ulang dari journal lines posted.
- Feature test memakai SQLite in-memory; composite FK, CHECK constraints, dan locking diuji juga pada PostgreSQL test database.

## 8. Batas tahap

Tidak termasuk:
- modul transaksi Sales/Purchasing/Inventory;
- subledger AR/AP;
- cash/bank;
- auto journal dari transaksi operasional;
- proses konsolidasi dan eliminasi antar Entity;
- laporan keuangan final dan closing checklist.

**Status:** Spesifikasi fisik siap diterjemahkan ke MIG-004. Belum ada migration dijalankan ke database.


## 9. Status implementasi

Spesifikasi ini telah diterjemahkan ke source code pada branch `main`:
- Migration MIG-004 dengan delapan tabel Accounting Core dan composite unique key tambahan pada `accounting_periods(tenant_id, entity_id, id)` untuk integritas FK Journal Entry.
- Delapan Eloquent model dan relasi Entity/Tenant/AccountingPeriod.
- `JournalPostingService` untuk validasi dan posting atomik.
- `JournalReversalService` untuk pembalikan jurnal melalui jurnal baru.
- Proteksi Eloquent agar Journal Entry dan Journal Line posted/reversed tidak dapat diubah melalui model.
- Feature test pada `AccountingCoreTest`.

Keputusan implementasi baseline:
- Satu COA operasional per Entity; seluruh BU berbagi COA.
- Nominal menggunakan `NUMERIC(20,2)`, tanpa multi-currency.
- Posting hanya pada Accounting Period berstatus open dan tanggal jurnal harus berada dalam rentang periode.
- Posting memerlukan minimal dua baris, satu sisi per baris, debit = kredit, akun aktif dan postable.
- Reversal dibuat sebagai jurnal baru dengan sisi debit/kredit terbalik; jurnal asal ditandai reversed dan tidak dihapus.

**Validasi CI:** GitHub Actions run 166 selesai sukses (PHP test command dan frontend build). PHPUnit melaporkan 32 warnings terkait file `.env` yang tidak tersedia pada runner; tidak ada test failure pada run ini. PostgreSQL CHECK constraints, composite FK, dan concurrency masih perlu divalidasi pada PostgreSQL test database.

**Gerbang database:** migration belum dijalankan oleh assistant. Jangan jalankan migration ke database development/production tanpa persetujuan terpisah.

## 9. Kebijakan penghapusan histori akuntansi

Prinsip: histori akuntansi tidak boleh terhapus sebagai efek samping penghapusan record induk.

Foreign key berikut menggunakan `ON DELETE RESTRICT`:
- Journal Line → Journal Entry.
- Journal Reversal → Journal Entry (untuk jurnal asal dan jurnal pembalik).
- Account Period Balance → Accounting Period.
- Group Account Mapping → Account Entity.
- Journal Entry → Accounting Period.
- Accounting Period → Fiscal Year (didefinisikan pada MIG-002).

Jurnal posted/reversed tidak boleh dihapus. Koreksi dilakukan melalui reversal atau jurnal penyesuaian. Bila penghapusan draft atau cache diperlukan, lakukan secara eksplisit melalui service yang memeriksa status dan seluruh dependensi. Jangan memakai cascade untuk menghapus histori. Perlindungan model Eloquent bukan pengganti constraint database karena SQL langsung dapat melewatinya.
