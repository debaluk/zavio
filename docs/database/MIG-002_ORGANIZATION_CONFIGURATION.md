# MIG-002 — Organization Configuration

- **Tanggal:** 2026-12-07
- **Migration file:** `2026_12_07_000002_create_organization_configuration_tables.php`
- **Branch:** `main`
- **Status:** Source committed; **belum dijalankan pada database**.
- **Related spec:** `STAGE_1_ORGANIZATION_CONFIGURATION_v1.0.md`

## Tujuan

Menambahkan konfigurasi organisasi dasar untuk Warehouse, Entity/BU settings, fiscal calendar, dan document numbering.

## Perubahan skema

### Tabel baru
1. `warehouses` — gudang dimiliki satu Business Unit.
2. `entity_settings` — pengaturan JSONB per Entity.
3. `business_unit_settings` — pengaturan JSONB per BU.
4. `fiscal_years` — tahun buku pada tingkat Entity.
5. `accounting_periods` — periode akuntansi dalam tahun buku Entity.
6. `numbering_profiles` — aturan penomoran dokumen per Entity dan jenis dokumen.
7. `document_sequences` — counter nomor dokumen per profil, scope, dan periode reset.

### Perubahan tabel yang sudah ada
- Menambahkan unique key `business_units_tenant_entity_id_unique` pada `business_units(tenant_id, entity_id, id)`.
- Unique key ini menjadi target composite foreign key agar `document_sequences` tidak dapat mengaitkan BU dari Entity yang berbeda.
- Tidak mengubah data atau kolom bisnis yang sudah ada.

## Integritas dan indeks

- FK komposit mempertahankan kesesuaian Tenant dan Entity pada referensi organisasi.
- Kode gudang unik dalam BU.
- Setting unik per Entity/BU dan setting key.
- Fiscal year unik per Entity dan kode.
- Accounting period unik per fiscal year/nomor periode dan Entity/kode.
- Numbering profile unik per Entity/jenis dokumen.
- Document sequence unik per profile/scope/period.
- Counter menggunakan BIGINT unsigned.

## Document Number Generator

Service `App\\Services\\Organization\\DocumentNumberGenerator`:
- Mengunci counter melalui transaksi database dan `lockForUpdate()`.
- Membuat counter secara aman menggunakan upsert terhadap unique key.
- Mendukung reset `never`, `yearly`, dan `monthly`.
- Reset tahunan pada implementasi awal mengikuti tahun kalender.
- Mendukung token `{YYYY}`, `{MM}`, `{TYPE}`, `{ENTITY}`, `{BU}`, dan `{SEQ}`.
- Nomor urut ditampilkan dengan padding 6 digit.
- Scope counter dapat Entity atau BU; BU wajib bila scope BU atau format menyertakan token BU.

## Model dan relasi

Model baru:
- `Warehouse`
- `EntitySetting`
- `BusinessUnitSetting`
- `FiscalYear`
- `AccountingPeriod`
- `NumberingProfile`
- `DocumentSequence`

Relasi `Entity` dan `BusinessUnit` diperluas untuk settings, fiscal years, numbering profiles, dan warehouses.

## Rollback

Migration menghapus tujuh tabel baru dalam urutan terbalik, kemudian menghapus unique key tambahan pada `business_units`. Tidak ada tabel fondasi yang dihapus.

## Pengujian yang disiapkan

`tests/Feature/OrganizationConfigurationTest.php` mencakup:
- integritas Tenant pada Warehouse;
- penyimpanan JSON settings;
- integritas Entity pada Accounting Period;
- increment dan reset bulanan Document Number Generator.

Test belum dijalankan oleh assistant. Migration belum dijalankan. Validasi SQLite in-memory dan PostgreSQL development tetap harus dilakukan sebelum dianggap siap dipakai.


## Kebijakan penghapusan Entity — perlindungan periode

- Foreign key dari `fiscal_years` dan `accounting_periods` ke `entities` menggunakan `ON DELETE RESTRICT`.
- Entity tidak dapat dihapus secara fisik selama masih memiliki tahun buku atau periode akuntansi.
- Relasi periode ke fiscal year tetap mengikuti cascade pada level konfigurasi; penghapusan fiscal year yang masih dipakai jurnal akan tertahan oleh referensi jurnal ke accounting period.
- Entity yang sudah tidak digunakan dinonaktifkan, bukan dihapus.

Perubahan ini disetujui sebelum MIG-002 dijalankan pada database development.

## Kebijakan penghapusan tahun buku dan periode

- Foreign key `accounting_periods → fiscal_years` menggunakan `ON DELETE RESTRICT`.
- Tahun buku tidak dapat dihapus selama masih memiliki periode akuntansi.
- Periode akuntansi juga dilindungi dari penghapusan selama masih direferensikan oleh jurnal atau saldo periode pada MIG-004.
- Penghapusan konfigurasi periode harus menjadi proses eksplisit dan hanya dapat dilakukan bila tidak ada histori akuntansi yang bergantung padanya.
- Entity yang sudah memiliki tahun buku/periode tetap dinonaktifkan, bukan dihapus fisik.
