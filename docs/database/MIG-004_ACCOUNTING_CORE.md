# MIG-004 — Accounting Core

- **Tanggal:** 2026-12-07
- **Migration:** `2026_12_07_000004_create_accounting_core_tables.php`
- **Branch:** `main`
- **Status:** Source committed; belum dijalankan pada database.
- **Specification:** `STAGE_3_ACCOUNTING_CORE_v1.0.md`

## Perubahan tabel yang sudah ada

- Menambahkan composite unique key `accounting_periods_tenant_entity_id_unique` pada `accounting_periods(tenant_id, entity_id, id)` sebagai candidate key untuk FK Journal Entry ke Accounting Period.
- Rollback MIG-004 menghapus unique key tersebut setelah tabel Accounting Core dihapus.

## Tabel baru

1. `accounts` — COA operasional per Entity.
2. `account_mappings` — mapping event/modul ke akun Entity.
3. `journal_entries` — header General Journal.
4. `journal_lines` — detail debit/kredit.
5. `journal_reversals` — relasi jurnal asal dan jurnal pembalik.
6. `account_period_balances` — cache saldo akun per periode.
7. `group_accounts` — COA konsolidasi level Tenant.
8. `group_account_mappings` — mapping COA Entity ke COA grup dengan masa berlaku.

## Integritas utama

- Composite FK menjaga Tenant + Entity pada akun, jurnal, periode, BU, dan mapping.
- COA operasional dimiliki Entity, tidak dibuat per BU.
- Journal Line hanya dapat menggunakan akun dalam Entity yang sama dengan header jurnal.
- Nomor jurnal unik per Entity.
- Jurnal line memiliki tepat satu sisi debit/kredit yang positif pada PostgreSQL.
- Jurnal reversal unik untuk setiap jurnal asal.
- Group COA terpisah dari COA operasional.
- Nominal memakai NUMERIC(20,2) pada baseline satu mata uang fungsional per Entity.

## Service

- `JournalPostingService`: lock header dan periode, cek akses Entity, status periode, tanggal, akun aktif/postable, BU aktif, minimal dua baris, serta keseimbangan debit/kredit. Posting dilakukan dalam transaksi dan hanya sekali.
- `JournalReversalService`: membuat jurnal baru dengan sisi debit/kredit dibalik, mem-posting jurnal pembalik, mencatat relasi reversal, dan mengubah status jurnal asal menjadi reversed.
- Model `JournalEntry` dan `JournalLine` melindungi dokumen posted/reversed dari perubahan melalui Eloquent model events.

## Model

Delapan model: Account, AccountMapping, JournalEntry, JournalLine, JournalReversal, AccountPeriodBalance, GroupAccount, GroupAccountMapping.

Relasi ditambahkan pada Entity, Tenant, dan AccountingPeriod.

## Validasi CI

- Workflow CI run 166 berhasil: PHPUnit command dan frontend asset build selesai dengan exit code sukses.
- PHPUnit melaporkan 32 warnings karena file `.env` tidak tersedia pada runner; warning ini perlu ditangani pada konfigurasi CI terpisah. Tidak ada test failure pada run tersebut.

## Batas dan validasi

- Belum ada seeder COA baku karena struktur COA harus ditetapkan per Entity.
- Belum ada auto-journal dari modul operasional.
- Belum ada laporan keuangan, konsolidasi, atau proses closing.
- Multi-currency belum termasuk.
- PostgreSQL CHECK constraints dan locking wajib diuji pada PostgreSQL test database.
- Feature test belum dijalankan oleh assistant.
- Migration belum dijalankan oleh assistant.


## Kebijakan penghapusan Entity — perlindungan Accounting Core

Foreign key langsung dari tabel berikut ke `entities` menggunakan `ON DELETE RESTRICT`:

- `accounts` — melindungi COA operasional Entity.
- `account_mappings` — melindungi konfigurasi pemetaan akun yang terkait Entity.
- `journal_entries` — melindungi ledger/jurnal Entity.

Dengan demikian Entity tidak dapat dihapus secara fisik selama masih memiliki COA, mapping akun, atau jurnal. Data transaksi dan akuntansi dipertahankan; Entity yang tidak digunakan harus dinonaktifkan, bukan dihapus.

Perubahan ini disetujui sebelum MIG-004 dijalankan pada database development.

## Kebijakan penghapusan histori akuntansi

Foreign key yang menyimpan histori atau referensi akuntansi menggunakan `ON DELETE RESTRICT`:

- `journal_lines → journal_entries`: header jurnal tidak dapat dihapus selama detail masih ada.
- `journal_reversals → journal_entries`: jurnal asal maupun jurnal pembalik tidak dapat dihapus selama relasi reversal tercatat.
- `account_period_balances → accounting_periods`: periode tidak dapat dihapus selama saldo periode masih tersimpan.
- `group_account_mappings → accounts`: akun Entity tidak dapat dihapus selama masih memiliki mapping konsolidasi.
- `journal_entries → accounting_periods`: periode tidak dapat dihapus selama masih direferensikan jurnal.
- `accounting_periods → fiscal_years` (MIG-002): tahun buku tidak dapat dihapus selama masih memiliki periode.

Konsekuensi operasional:
- Jurnal posted/reversed tidak boleh dihapus; koreksi dilakukan melalui reversal atau jurnal penyesuaian.
- FK database menjadi lapisan perlindungan tambahan terhadap penghapusan langsung, termasuk ketika Eloquent model events dilewati.
- Penghapusan draft, saldo cache, atau konfigurasi yang memang boleh dibersihkan harus dilakukan melalui proses/service eksplisit yang memeriksa status dan dependensi terlebih dahulu. Tidak boleh mengandalkan cascade untuk menghapus histori.
- Account Period Balance tetap merupakan cache yang dapat dibangun ulang, tetapi penghapusannya harus eksplisit sebelum periode dapat dihapus.

Semua perubahan di atas merupakan definisi source migration sebelum migrasi dijalankan. Belum ada perubahan database runtime.


## Catatan audit statis sebelum eksekusi

Audit statis AUD-012 mempertahankan FK `group_accounts.tenant_id` dengan cascade karena Group COA dimiliki Tenant. Keputusan ini tidak mengubah proteksi histori Entity yang menggunakan RESTRICT. Penghapusan Tenant harus tunduk pada kebijakan retensi Tenant tersendiri.

Audit juga menegaskan bahwa pencegahan overlap tanggal efektif pada `group_account_mappings` dan pencegahan siklus hierarki akun merupakan tanggung jawab service, bukan constraint yang sudah disediakan oleh migration. Keduanya belum boleh dianggap selesai sebelum service dan test terkait tersedia.

MIG-004 belum dijalankan. Pemeriksaan source tidak menggantikan validasi PostgreSQL.
