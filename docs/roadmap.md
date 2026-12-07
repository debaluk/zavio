# Roadmap Pengembangan ZAVIO

Fondasi platform bukan berarti seluruh ERP sudah selesai. Pembangunan dilakukan bertahap dan setiap tahap harus diuji.

## Tahap 0 — Fondasi platform
- [x] Laravel 12 dan struktur awal
- [x] Login/logout
- [x] Pemisahan pengelola platform dan tenant
- [x] Membership tenant dan pemilihan organisasi
- [x] Skema Entity, Business Type, Business Unit
- [x] Skema role/permission dan middleware dasar
- [x] UI shell awal
- [x] UI awal untuk membuat Entity/Business Unit dan mengunggah logo Tenant/Entity/BU
- [ ] CRUD lengkap: edit, nonaktifkan, dan audit perubahan organisasi
- [ ] CRUD user, role, permission dan lingkup akses
- [ ] Policy dan test isolasi tenant menyeluruh

## Tahap 1 — Master dan konfigurasi
- [ ] Party master customer/vendor
- [ ] Produk dan jasa
- [ ] COA per Entity dan pemetaan laporan
- [ ] Cabang, gudang, kalender fiskal
- [ ] Upload logo Tenant/Entity/Business Unit

## Tahap 2 — Mesin transaksi
- [ ] Sales dan AR
- [ ] Purchasing dan AP
- [ ] Inventory dan costing
- [ ] Kas, bank, penerimaan, pembayaran
- [ ] Deposit pelanggan dan uang muka vendor

## Tahap 3 — Accounting
- [ ] Journal engine
- [ ] Posting, reversal, closing period
- [ ] Buku besar dan neraca saldo
- [ ] Rekonsiliasi subledger ke GL

## Tahap 4 — Reporting dan export
- [ ] Laporan keuangan
- [ ] Perbandingan periode dan dimensi BU
- [ ] Export Job asynchronous multi-sheet
- [ ] Riwayat ekspor dan unduhan aman

## Tahap 5 — Enterprise readiness
- [ ] Dedicated database provisioning
- [ ] Group COA dan konsolidasi
- [ ] Audit trail komprehensif
- [ ] Monitoring, backup/PITR, disaster recovery
- [ ] Load test dan security review
