# MIG-003 — Master Data

- **Tanggal:** 2026-12-07
- **Migration:** `2026_12_07_000003_create_master_data_tables.php`
- **Branch:** `main`
- **Status:** Percobaan pertama pada PostgreSQL gagal saat membuat self-referencing FK kategori; source sudah diperbaiki, menunggu pull dan eksekusi ulang.
- **Specification:** `STAGE_2_MASTER_DATA_v1.0.md`

## Tabel baru

1. `units_of_measure` — katalog satuan ukur global.
2. `item_categories` — kategori bertingkat Tenant.
3. `items` — master barang/jasa Tenant.
4. `item_uom_conversions` — konversi satuan per item.
5. `customers` — master pelanggan Tenant.
6. `suppliers` — master pemasok Tenant.
7. `payment_methods` — metode pembayaran Tenant.
8. `tax_codes` — referensi kode dan tarif pajak Tenant.

## Integritas

- Kategori dan item memakai composite FK Tenant.
- Parent kategori harus berasal dari Tenant yang sama.
- Item hanya dapat memakai kategori dalam Tenant yang sama.
- Konversi satuan hanya dapat menunjuk item dalam Tenant yang sama.
- UOM global dapat digunakan oleh item lintas Tenant.
- Kode master unik pada lingkup Tenant.
- PostgreSQL mendapat CHECK constraint untuk decimal places, conversion factor, tax rate, dan effective dates.
- SQLite feature tests menguji relasi dan tenant isolation; validasi CHECK PostgreSQL tetap perlu dijalankan pada database uji PostgreSQL.

## Model dan seeder

Model:
- UnitOfMeasure
- ItemCategory
- Item
- ItemUomConversion
- Customer
- Supplier
- PaymentMethod
- TaxCode

Seeder:
- `UnitOfMeasureSeeder` memasukkan katalog satuan dasar secara idempotent memakai `firstOrCreate`.
- Seeder dipanggil oleh `DatabaseSeeder`.
- Existing values tidak ditimpa.

## Batas desain

- Customer dan Supplier Tenant-wide pada baseline.
- Harga jual/beli, persediaan, costing, COA, jurnal, dan transaksi belum termasuk.
- Kode pajak hanya referensi; belum menghitung pajak transaksi.
- Tidak ada migration dijalankan oleh assistant.
- Test belum diklaim lulus sampai ada hasil eksekusi.

## Rollback

Menghapus delapan tabel baru dalam urutan terbalik. Tidak menghapus atau mengubah tabel foundation maupun Organization Configuration.

## Catatan validasi PostgreSQL — 2026-12-07

Percobaan migrasi pertama berhasil menjalankan MIG-002, tetapi MIG-003 gagal ketika PostgreSQL membuat foreign key `item_categories(tenant_id, parent_id)` ke `item_categories(tenant_id, id)`. Penyebabnya, unique constraint `(tenant_id, id)` dideklarasikan setelah foreign key. PostgreSQL memerlukan unique key tujuan sudah tersedia terlebih dahulu.

Perbaikan source memindahkan deklarasi unique `(tenant_id, id)` dan `(tenant_id, code)` sebelum self-referencing foreign key. Relasi tenant dan aturan cascade kategori tetap sama. Setelah pull, verifikasi status migration dan keberadaan tabel sebelum mengulang `php artisan migrate`.
