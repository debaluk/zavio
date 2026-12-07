# ZAVIO — Spesifikasi Database Tahap 2: Master Data

- Versi: 1.0
- Tanggal: 2026-12-07
- Branch: `main`
- Status: Physical schema specification
- Referensi: `docs/database/DATABASE_BLUEPRINT_v1.0.md`

## 1. Tujuan dan batas

Tahap ini menyediakan master data dasar yang akan dipakai modul Inventory, Purchasing, Sales, Finance, dan Accounting.

**Batas kepemilikan**
- `units_of_measure`: katalog satuan global platform, tidak dimiliki Tenant.
- `item_categories`, `items`, `item_uom_conversions`: dimiliki Tenant.
- `customers`, `suppliers`, `payment_methods`, `tax_codes`: dimiliki Tenant.
- Tidak ada data transaksi atau jurnal pada tahap ini.
- Master pelanggan/pemasok Tenant-wide pada baseline; pembatasan Entity dapat ditambahkan kemudian bila kebutuhan bisnis mengharuskan.

## 2. Tabel dan kolom fisik

Total: 8 tabel.

### 2.1 `units_of_measure`

Katalog satuan global. Dikelola sebagai referensi platform, bukan oleh Tenant.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| code | VARCHAR(20) | Tidak | Unique global, uppercase |
| name | VARCHAR(80) | Tidak | Nama satuan |
| symbol | VARCHAR(20) | Ya | Simbol tampilan |
| decimal_places | SMALLINT | Tidak | Default 2, rentang 0–6 |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- Unique `code`.
- Check `decimal_places BETWEEN 0 AND 6`.
- Data katalog awal disediakan melalui seeder idempotent; Tenant tidak boleh mengubah katalog global melalui endpoint master Tenant.

### 2.2 `item_categories`

Kategori bertingkat per Tenant. Kategori dapat dibedakan menurut jenis barang/jasa.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| parent_id | UUID | Ya | Parent category dalam Tenant yang sama |
| code | VARCHAR(30) | Tidak | Unik per Tenant |
| name | VARCHAR(120) | Tidak | Nama kategori |
| item_type | VARCHAR(20) | Tidak | inventory / service / non_stock |
| description | TEXT | Ya | Keterangan |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK `tenant_id` → `tenants.id`, cascade delete.
- FK komposit `(tenant_id, parent_id)` → `item_categories(tenant_id, id)`; nullable parent.
- Unique `(tenant_id, code)`.
- Unique target `(tenant_id, id)` untuk composite FK.
- Index `(tenant_id, parent_id, is_active)`.
- Parent tidak boleh sama dengan dirinya sendiri; siklus hierarki lebih dari satu tingkat dicegah oleh service.

### 2.3 `items`

Master barang dan jasa Tenant-wide.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| category_id | UUID | Ya | Kategori dalam Tenant yang sama |
| base_uom_id | UUID | Tidak | FK katalog satuan global |
| code | VARCHAR(50) | Tidak | Unik per Tenant |
| name | VARCHAR(180) | Tidak | Nama item |
| item_type | VARCHAR(20) | Tidak | inventory / service / non_stock |
| barcode | VARCHAR(80) | Ya | Unik per Tenant jika diisi |
| description | TEXT | Ya | Keterangan |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK Tenant.
- FK komposit `(tenant_id, category_id)` → `item_categories(tenant_id, id)`.
- FK `base_uom_id` → `units_of_measure.id`.
- Unique `(tenant_id, code)`.
- Unique `(tenant_id, barcode)`; PostgreSQL/SQLite mengizinkan banyak NULL pada unique index.
- Unique target `(tenant_id, id)` untuk composite FK.
- Index `(tenant_id, item_type, is_active)`.
- Service memvalidasi item_type sama dengan kategori bila kategori dipilih.

### 2.4 `item_uom_conversions`

Konversi satuan khusus per item. Faktor berarti jumlah satuan dasar untuk satu satuan alternatif.

Contoh: item dengan base UOM PCS, UOM BOX, conversion_factor 12 berarti 1 BOX = 12 PCS.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | Scope Tenant |
| item_id | UUID | Tidak | Item Tenant yang sama |
| uom_id | UUID | Tidak | Satuan alternatif global |
| conversion_factor | NUMERIC(20,8) | Tidak | Harus > 0 |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK komposit `(tenant_id, item_id)` → `items(tenant_id, id)`.
- FK `uom_id` → `units_of_measure.id`.
- Unique `(item_id, uom_id)`.
- Check `conversion_factor > 0`.
- Satuan dasar tidak perlu disimpan sebagai conversion row; konversi base ke base selalu 1.
- Perubahan conversion factor setelah transaksi memakai satuan tersebut harus dibatasi oleh kebijakan aplikasi; histori transaksi wajib menyimpan UOM dan faktor yang dipakai saat transaksi.

### 2.5 `customers`

Master pelanggan Tenant-wide.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| code | VARCHAR(40) | Tidak | Unik per Tenant |
| name | VARCHAR(180) | Tidak | Nama pelanggan |
| tax_number | VARCHAR(40) | Ya | NPWP/identitas pajak |
| email | VARCHAR(150) | Ya | Email |
| phone | VARCHAR(40) | Ya | Telepon |
| contact_person | VARCHAR(120) | Ya | PIC |
| address | TEXT | Ya | Alamat |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK Tenant.
- Unique `(tenant_id, code)`.
- Index `(tenant_id, name)`, `(tenant_id, tax_number)`.

### 2.6 `suppliers`

Master pemasok Tenant-wide; struktur kontak sejalan dengan Customer.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| code | VARCHAR(40) | Tidak | Unik per Tenant |
| name | VARCHAR(180) | Tidak | Nama pemasok |
| tax_number | VARCHAR(40) | Ya | NPWP/identitas pajak |
| email | VARCHAR(150) | Ya | Email |
| phone | VARCHAR(40) | Ya | Telepon |
| contact_person | VARCHAR(120) | Ya | PIC |
| address | TEXT | Ya | Alamat |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK Tenant.
- Unique `(tenant_id, code)`.
- Index `(tenant_id, name)`, `(tenant_id, tax_number)`.

### 2.7 `payment_methods`

Katalog metode pembayaran per Tenant.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| code | VARCHAR(30) | Tidak | Unik per Tenant |
| name | VARCHAR(100) | Tidak | Nama metode |
| method_type | VARCHAR(20) | Tidak | cash / bank / transfer / card / other |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK Tenant.
- Unique `(tenant_id, code)`.
- Index `(tenant_id, method_type, is_active)`.
- Rekening kas/bank tidak ditautkan pada tahap ini; relasi tersebut menjadi bagian Finance.

### 2.8 `tax_codes`

Kode pajak per Tenant dengan masa berlaku.

| Kolom | PostgreSQL | Null | Ketentuan |
|---|---|---:|---|
| id | UUID | Tidak | PK |
| tenant_id | UUID | Tidak | FK Tenant |
| code | VARCHAR(30) | Tidak | Unik per Tenant |
| name | VARCHAR(120) | Tidak | Nama pajak |
| tax_type | VARCHAR(30) | Tidak | VAT / withholding / other |
| rate | NUMERIC(9,4) | Tidak | Persentase, contoh 11.0000 |
| effective_from | DATE | Tidak | Mulai berlaku |
| effective_to | DATE | Ya | Akhir berlaku |
| is_active | BOOLEAN | Tidak | Default true |
| created_at | TIMESTAMP | Ya | Laravel timestamps |
| updated_at | TIMESTAMP | Ya | Laravel timestamps |

Index/constraint:
- FK Tenant.
- Unique `(tenant_id, code)`.
- Check `rate >= 0 AND rate <= 100`.
- Check `effective_to IS NULL OR effective_to >= effective_from`.
- Index `(tenant_id, tax_type, is_active, effective_from)`.
- Tabel ini hanya katalog kode dan tarif. Perhitungan pajak, perlakuan akuntansi, dan aturan efektif per transaksi harus ditetapkan pada modul transaksi/fiskal; jangan menganggap semua item otomatis kena pajak.

## 3. Aturan organisasi dan keamanan

- Semua tabel Tenant memakai `tenant_id` dan query wajib dibatasi TenantContext.
- Kategori, item, customer, supplier, payment method, dan tax code tidak otomatis dibatasi Entity/BU pada baseline.
- Item dan kategori dapat dipakai lintas Entity/BU dalam Tenant yang sama.
- Satuan ukur global tidak mengandung data Tenant.
- Composite FK melindungi relasi Tenant; tetap wajib menerapkan authorization pada operasi baca/tulis.
- Master yang sudah dipakai transaksi tidak boleh dihapus fisik; nonaktifkan dengan `is_active = false`.

## 4. Seeder awal

Seeder satuan ukur global bersifat idempotent dan hanya memasukkan kode dasar yang disepakati, misalnya:
- PCS — Pieces
- UNIT — Unit
- BOX — Box
- PACK — Pack
- KG — Kilogram
- GR — Gram
- L — Liter
- ML — Milliliter
- M — Meter

Daftar final boleh diperluas. Seeder tidak boleh menimpa nama/simbol/decimal_places yang telah dikustomisasi operator platform.

## 5. Urutan migration

MIG-003:
1. `units_of_measure`
2. `item_categories`
3. `items`
4. `item_uom_conversions`
5. `customers`
6. `suppliers`
7. `payment_methods`
8. `tax_codes`

## 6. Test wajib

- Tenant A tidak dapat membaca atau menautkan kategori/item Tenant B.
- Kategori parent lintas Tenant ditolak.
- Kode kategori/item/customer/supplier/payment method/tax code unik dalam Tenant.
- Barcode duplikat dalam Tenant ditolak, tetapi NULL diperbolehkan.
- Item dengan kategori dan base UOM valid dapat disimpan.
- Item tidak dapat menunjuk UOM yang tidak ada.
- Conversion tidak dapat menunjuk item Tenant lain.
- Conversion factor nol/negatif ditolak.
- Satuan global dapat dipakai oleh item beberapa Tenant.
- Tax rate di luar 0–100 ditolak.
- Effective end date sebelum start date ditolak.
- Semua test feature menggunakan SQLite in-memory; validasi composite FK dan check constraint juga dilakukan pada PostgreSQL uji.

## 7. Batas tahap

Tidak termasuk: harga jual/beli, price lists, inventory costing, stock balances, vendor/customer credit terms, chart of accounts, pajak transaksi, jurnal, dan transaksi operasional. Bagian tersebut masuk tahap domain berikutnya.

**Status:** physical specification siap diterjemahkan ke migration MIG-003. Tidak ada migration yang dijalankan oleh dokumen ini.
