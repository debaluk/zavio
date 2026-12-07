# ZAVIO — Database Blueprint v1.0

- Tanggal: 2026-12-07
- Branch: `main`
- Status: rancangan target skema; **belum dibuat sebagai migration dan belum diterapkan ke database**.
- Platform: Laravel 12 + PostgreSQL, modular monolith, multi-tenant.

## 1. Keputusan dasar desain

1. **Tenant** adalah batas isolasi pelanggan. Semua data operasional pelanggan wajib membawa `tenant_id`.
2. **Entity** adalah badan hukum sekaligus batas akuntansi. COA, periode akuntansi, dan jurnal berada di tingkat Entity.
3. **Business Unit (BU)** adalah konteks operasional dan pelaporan. Transaksi operasional dapat dikaitkan ke BU; satu Entity memiliki satu COA bersama untuk seluruh BU.
4. **Warehouse** berada di bawah BU. Satu BU dapat memiliki beberapa gudang.
5. Relasi antar data organisasi harus dijaga dengan composite foreign key yang menyertakan `tenant_id` (dan `entity_id` bila relevan). UUID saja tidak cukup.
6. PK menggunakan UUID. Tabel transaksi memiliki nomor dokumen, tanggal, status, pembuat, dan jejak posting sesuai kebutuhan.
7. Dokumen yang sudah diposting tidak diubah/hapus langsung. Koreksi dilakukan dengan reversal atau dokumen penyesuaian.
8. Database shared dan dedicated menggunakan schema serta migration yang sama. Registry/provisioning database berada di Control Plane, bukan bercampur dengan transaksi Tenant.
9. File/logo disimpan di object storage; database hanya menyimpan metadata dan storage path.
10. Saldo ledger menjadi sumber kebenaran. Tabel saldo ringkasan hanya cache yang dapat dibangun ulang dan direkonsiliasi.

## 2. Fondasi yang sudah ada — 19 tabel

Migration `2026_12_07_000001_create_zavio_foundation_tables` sudah diterapkan oleh pengguna pada development database. Tabel yang ada:

- Identity: `users`, `password_reset_tokens`
- Tenant: `tenants`, `tenant_user`
- Organization: `business_types`, `entities`, `business_units`
- Authorization: `roles`, `permissions`, `role_permissions`, `tenant_user_roles`, `tenant_user_entities`, `tenant_user_business_units`
- Laravel infrastructure: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`

Daftar berikut adalah **target tabel yang belum ada**, kecuali disebutkan lain. Tidak ada migration baru dalam dokumen ini.

## 3. Target tabel per domain

### A. Platform Control Plane

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `database_clusters` | name, driver, host_ref, status | Registry koneksi; rahasia disimpan di secret manager |
| `tenant_databases` | tenant_id, cluster_id, database_name, mode, status | Satu Tenant diarahkan ke shared/dedicated database |
| `plans` | code, name, status | Katalog paket global |
| `plan_features` | plan_id, feature_key, enabled, limit_value | Fitur paket |
| `tenant_subscriptions` | tenant_id, plan_id, starts_at, ends_at, status | Langganan Tenant |
| `tenant_feature_overrides` | tenant_id, feature_key, enabled, limit_value | Override entitlement |
| `platform_support_sessions` | tenant_id, operator_user_id, reason, expires_at, revoked_at | Akses support terbatas dan dapat diaudit |
| `platform_audit_logs` | actor_user_id, action, subject_type, subject_id, metadata | Audit Control Plane |

### B. Organization & configuration

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `entity_settings` | tenant_id, entity_id, setting_key, setting_value | Pengaturan Entity |
| `business_unit_settings` | tenant_id, business_unit_id, setting_key, setting_value | Pengaturan BU |
| `warehouses` | tenant_id, entity_id, business_unit_id, code, name, is_active | Gudang di bawah BU |
| `fiscal_years` | tenant_id, entity_id, code, starts_on, ends_on, status | Tahun buku Entity |
| `accounting_periods` | tenant_id, entity_id, fiscal_year_id, period_no, starts_on, ends_on, status, closed_at | Periode buku Entity |
| `numbering_profiles` | tenant_id, entity_id, document_type, reset_policy, scope, format | Aturan nomor bukti |
| `document_sequences` | tenant_id, entity_id, business_unit_id nullable, document_type, period_key, last_number | Counter nomor atomik |
| `entity_logos` | tenant_id, entity_id, storage_disk, storage_path, is_active | Metadata logo Entity |
| `business_unit_logos` | tenant_id, business_unit_id, storage_disk, storage_path, is_active | Metadata logo BU |

Logo Tenant memakai `tenants.logo_path` yang sudah ada. Prioritas kop laporan: BU → Entity → Tenant. Tabel logo hanya metadata file, bukan penyimpanan binary.

### C. Master data

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `units_of_measure` | code, name, symbol | Katalog satuan global |
| `item_categories` | tenant_id, parent_id, code, name, item_type | Kategori barang/jasa |
| `items` | tenant_id, category_id, code, name, item_type, base_uom_id, is_active | Master item |
| `item_uom_conversions` | tenant_id, item_id, uom_id, conversion_factor | Konversi satuan |
| `customers` | tenant_id, code, name, tax_number, contact, is_active | Master pelanggan |
| `suppliers` | tenant_id, code, name, tax_number, contact, is_active | Master pemasok |
| `payment_methods` | tenant_id, code, name, method_type | Metode pembayaran |
| `tax_codes` | tenant_id, code, name, tax_type, rate, effective_from, effective_to | Referensi pajak |

### D. Sales & receivables

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `sales_orders` | tenant_id, entity_id, business_unit_id, customer_id, document_no, document_date, status, total | Header order |
| `sales_order_lines` | sales_order_id, item_id, qty, uom_id, unit_price, line_total | Detail order |
| `sales_invoices` | tenant_id, entity_id, business_unit_id, customer_id, document_no, invoice_date, due_date, status, total | Faktur/piutang |
| `sales_invoice_lines` | sales_invoice_id, item_id, description, qty, unit_price, tax_code_id, line_total | Detail faktur |
| `customer_receipts` | tenant_id, entity_id, business_unit_id, customer_id, document_no, receipt_date, cash_bank_account_id, amount, status | Penerimaan |
| `customer_receipt_allocations` | customer_receipt_id, sales_invoice_id, allocated_amount | Alokasi penerimaan ke faktur |
| `sales_returns` | tenant_id, entity_id, business_unit_id, customer_id, document_no, return_date, status, total | Retur penjualan |
| `sales_return_lines` | sales_return_id, item_id, qty, unit_price, line_total | Detail retur |
| `customer_deposits` | tenant_id, entity_id, business_unit_id, customer_id, received_amount, remaining_amount, status | Deposit/uang muka pelanggan |

### E. Purchasing & payables

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `purchase_orders` | tenant_id, entity_id, business_unit_id, supplier_id, document_no, document_date, status, total | PO |
| `purchase_order_lines` | purchase_order_id, item_id, qty, uom_id, unit_price, line_total | Detail PO |
| `goods_receipts` | tenant_id, entity_id, business_unit_id, warehouse_id, purchase_order_id, document_no, received_at, status | Penerimaan barang |
| `goods_receipt_lines` | goods_receipt_id, purchase_order_line_id, item_id, qty_received, uom_id | Detail penerimaan |
| `purchase_invoices` | tenant_id, entity_id, business_unit_id, supplier_id, document_no, supplier_invoice_no, invoice_date, due_date, status, total | Faktur/hutang |
| `purchase_invoice_lines` | purchase_invoice_id, item_id, description, qty, unit_price, tax_code_id, line_total | Detail faktur |
| `supplier_payments` | tenant_id, entity_id, business_unit_id, supplier_id, document_no, payment_date, cash_bank_account_id, amount, status | Pembayaran supplier |
| `supplier_payment_allocations` | supplier_payment_id, purchase_invoice_id, allocated_amount | Alokasi pembayaran |
| `purchase_returns` | tenant_id, entity_id, business_unit_id, supplier_id, document_no, return_date, status, total | Retur pembelian |
| `purchase_return_lines` | purchase_return_id, goods_receipt_line_id, item_id, qty, line_total | Detail retur |
| `supplier_advances` | tenant_id, entity_id, business_unit_id, supplier_id, amount, remaining_amount, status | Uang muka supplier |

### F. Inventory

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `inventory_documents` | tenant_id, entity_id, business_unit_id, warehouse_id, document_no, document_type, document_date, status, source_type, source_id | Ledger dokumen stok |
| `inventory_document_lines` | inventory_document_id, item_id, uom_id, qty_in, qty_out, unit_cost, line_cost | Baris mutasi stok |
| `stock_balances` | tenant_id, warehouse_id, item_id, qty_on_hand, average_cost, as_of | Ringkasan/cache saldo |
| `stock_opnames` | tenant_id, entity_id, business_unit_id, warehouse_id, document_no, count_date, status | Header SO |
| `stock_opname_lines` | stock_opname_id, item_id, system_qty, counted_qty, variance_qty, unit_cost | Hasil hitung |
| `inventory_cost_layers` | tenant_id, warehouse_id, item_id, qty_remaining, unit_cost, source_line_id | Opsional, hanya bila metode costing memerlukan layer |

Metode penilaian persediaan ditetapkan sebagai kebijakan Entity sebelum implementasi. Ledger mutasi adalah jejak sumber; saldo ringkasan dapat dibangun ulang. Jangan mengunci FIFO/moving average di database sebelum kebijakan produk disepakati.

### G. Finance & cash/bank

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `cash_bank_accounts` | tenant_id, entity_id, business_unit_id nullable, account_code, account_name, account_type, currency_code, is_active | Rekening kas/bank |
| `cash_bank_transactions` | tenant_id, entity_id, business_unit_id, account_id, document_no, transaction_date, direction, amount, status, source_type, source_id | Penerimaan/pengeluaran |
| `cash_bank_transfers` | tenant_id, entity_id, from_account_id, to_account_id, document_no, transfer_date, amount, status | Transfer internal |
| `bank_statement_imports` | tenant_id, entity_id, account_id, file_path, statement_date, status | Batch impor rekening koran |
| `bank_statement_lines` | import_id, transaction_date, description, reference_no, debit, credit, matched_transaction_id | Baris rekening koran |
| `reconciliations` | tenant_id, entity_id, reconciliation_type, period_start, period_end, status | Header rekonsiliasi |
| `reconciliation_matches` | reconciliation_id, source_type, source_id, matched_amount | Pasangan rekonsiliasi |

### H. Accounting & journal engine

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `accounts` | tenant_id, entity_id, parent_id, code, name, account_type, normal_balance, is_postable, is_active | COA operasional milik Entity |
| `account_mappings` | tenant_id, entity_id, source_module, source_key, account_id | Mapping transaksi ke COA |
| `journal_entries` | tenant_id, entity_id, business_unit_id nullable, period_id, document_no, journal_date, description, source_type, source_id, status, posted_at | Header jurnal |
| `journal_lines` | journal_entry_id, account_id, business_unit_id nullable, description, debit, credit, line_no | Baris jurnal |
| `journal_reversals` | original_journal_id, reversal_journal_id, reason | Relasi pembalik |
| `account_period_balances` | tenant_id, entity_id, period_id, account_id, opening_debit, opening_credit, movement_debit, movement_credit, closing_debit, closing_credit | Ringkasan/cache saldo |
| `group_accounts` | tenant_id, code, name, account_type | COA konsolidasi grup |
| `group_account_mappings` | tenant_id, entity_id, account_id, group_account_id, effective_from, effective_to | Mapping COA Entity ke COA grup |

**Ketentuan penting:** satu Entity memiliki satu COA operasional yang dipakai semua BU. BU bukan pemilik COA. COA grup hanya untuk konsolidasi dan tidak menggantikan COA operasional Entity.

### I. AR/AP subledger

AR dibentuk dari faktur penjualan, penerimaan, deposit, dan alokasi. AP dibentuk dari faktur pembelian, pembayaran, uang muka, dan alokasi. Untuk baseline pertama, saldo terbuka dapat dihitung dari dokumen dan tabel alokasi; tabel saldo tambahan tidak wajib.

Tabel tambahan bila dibutuhkan untuk kebutuhan performa/audit:
- `ar_aging_snapshots`: tenant_id, entity_id, as_of_date, customer_id, invoice_id, current_amount, bucket_1, bucket_2, bucket_3, bucket_4.
- `ap_aging_snapshots`: tenant_id, entity_id, as_of_date, supplier_id, invoice_id, current_amount, bucket_1, bucket_2, bucket_3, bucket_4.

Jangan membuat tabel AR/AP kedua yang menduplikasi invoice dan allocation sebagai sumber transaksi.

### J. Audit, attachments & closing

| Tabel | Kolom inti | Relasi/batas |
|---|---|---|
| `audit_logs` | tenant_id, actor_user_id, entity_id nullable, business_unit_id nullable, action, subject_type, subject_id, before_data, after_data, occurred_at | Jejak aktivitas Tenant |
| `attachments` | tenant_id, owner_type, owner_id, storage_disk, storage_path, file_name, mime_type, file_size, uploaded_by | Metadata file lintas modul |
| `period_closings` | tenant_id, entity_id, period_id, status, checklist_data, closed_by, closed_at, reopened_by, reopened_at | Kontrol tutup buku |
| `report_definitions` | tenant_id nullable, entity_id nullable, report_key, configuration, is_active | Konfigurasi laporan |

## 4. Relasi inti

- Tenant 1—N Entity; Tenant 1—N Membership.
- Entity 1—N Business Unit; Business Unit 1—N Warehouse.
- Entity 1—N Fiscal Year 1—N Accounting Period.
- Entity 1—N Account (COA); seluruh BU dalam Entity memakai COA yang sama.
- Sales/Purchase documents terikat Tenant + Entity + BU; dokumen stok juga menunjuk Warehouse.
- Journal Entry terikat Tenant + Entity + Period; Journal Line menunjuk Account dan dapat membawa BU untuk pelaporan.
- Account Entity dapat dipetakan ke Group Account untuk konsolidasi.
- Semua FK ke data Tenant/Entity/BU harus membuktikan kesamaan parent scope melalui composite FK atau validasi constraint yang setara.

## 5. Indeks dan constraint minimum

1. Unique kode master dalam scope pemiliknya: `(tenant_id, code)`, atau `(entity_id, code)` untuk COA Entity.
2. Unique nomor dokumen: `(tenant_id, entity_id, document_type, document_no)`; tambahkan BU hanya jika kebijakan nomor memang scoped BU.
3. Unique periode: `(entity_id, fiscal_year_id, period_no)`.
4. Unique saldo ringkasan: `(warehouse_id, item_id)` dan `(entity_id, period_id, account_id)`.
5. Index list transaksi: `(tenant_id, entity_id, document_date)`, `(tenant_id, business_unit_id, document_date)`, status, foreign keys, dan source reference.
6. Constraint nilai: kuantitas/nominal non-negatif bila sesuai; debit dan kredit tidak boleh keduanya positif pada satu journal line; total jurnal seimbang sebelum posting.
7. Nomor dokumen dihasilkan dengan transaksi/locking atomik, bukan membaca lalu menaikkan counter tanpa lock.
8. Referential integrity untuk source_type/source_id perlu diproteksi oleh service dan audit; polymorphic FK tidak memberi perlindungan FK database secara langsung.

## 6. Urutan implementasi migration

| Tahap | MIG ID (alokasi) | Cakupan |
|---|---|---|
| 0 | Sudah ada | Foundation identity, tenant, organization, authorization |
| 1 | MIG-002 | Organization configuration: warehouse, fiscal year/period, numbering, logo metadata |
| 2 | MIG-003 | Master data: item, category, UOM, customer, supplier, tax |
| 3 | MIG-004 | Accounting core: COA Entity, mapping, period, journal header/lines, group mapping |
| 4 | MIG-005 | Inventory ledger dan stock opname |
| 5 | MIG-006 | Purchasing, receipt, invoice, return, payment, AP allocation |
| 6 | MIG-007 | Sales, invoice, receipt, return, AR allocation |
| 7 | MIG-008 | Cash/bank dan reconciliation |
| 8 | MIG-009 | Audit, attachment, period closing, report configuration |
| 9 | MIG-010 | Platform plan, subscription, entitlement, database registry, support audit |

Penomoran MIG di atas adalah alokasi rencana; nomor final dicatat saat migration benar-benar dibuat.

## 7. Aturan sebelum migration dibuat

- Blueprint ini harus direview terlebih dahulu; detail kolom, tipe data, FK, index, dan lifecycle tiap modul dijabarkan dalam spesifikasi migration tahap terkait.
- Jangan menjalankan migration ke database development/production tanpa persetujuan eksplisit pengguna.
- Test migration menggunakan SQLite in-memory untuk feature test; validasi constraint PostgreSQL dilakukan pada database uji terpisah setelah disetujui.
- Migration yang sudah diterapkan tidak diedit; perubahan dilakukan melalui migration koreksi.
- Jangan membuat seluruh tabel sekaligus tanpa urutan domain dan test integritas.

## 8. Belum diputuskan (jangan diasumsikan)

1. Metode costing inventory dan apakah perlu cost layers.
2. Multi-currency dan kebutuhan kurs historis.
3. Apakah customer/supplier bersifat Tenant-wide atau dapat dibatasi per Entity (baseline rancangan saat ini Tenant-wide).
4. Detail pajak per negara dan konfigurasi fiskal.
5. Retensi audit, attachment, dan dokumen.
6. Kebutuhan tabel snapshot saldo/aging berdasarkan volume dan performa.

**Kesimpulan:** fondasi 19 tabel sudah tersedia. Blueprint ini mendefinisikan target database ZAVIO per domain dan urutan implementasi, tetapi belum berarti seluruh tabel sudah dibuat. Tahap berikutnya adalah review detail Tahap 1 dan spesifikasi migration-nya; tidak ada perubahan database sampai disetujui.
