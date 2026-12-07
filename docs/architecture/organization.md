# Struktur Organisasi

## Hirarki
Tenant → Entity → Business Unit. Cabang dan gudang dapat dihubungkan ke Entity/Business Unit sesuai kebutuhan.

- **Tenant**: organisasi pelanggan ZAVIO dan batas isolasi data.
- **Entity**: badan hukum/perusahaan.
- **Business Unit**: konteks operasional dan dimensi pelaporan di dalam Entity.
- **Business Type**: klasifikasi aktivitas utama sebuah Business Unit.
- **Cabang**: lokasi operasional.
- **Gudang**: lokasi penyimpanan persediaan.

Satu Entity dapat mempunyai banyak Business Unit. Satu Business Unit mempunyai satu Business Type utama. Jika dua aktivitas membutuhkan proses dan pelaporan berbeda, buat Business Unit berbeda.

## COA
Satu Entity memiliki satu Master COA yang dipakai bersama seluruh Business Unit. Business Unit bukan pemilik COA. Unit menjadi dimensi pada transaksi dan baris jurnal. Laporan Entity dapat menampilkan gabungan seluruh unit atau rincian per unit.

Setiap Entity dalam tenant multi-entity memiliki COA operasional sendiri. Konsolidasi menggunakan Group COA dan pemetaan akun.

## Logo dan kop laporan
Logo dapat diatur pada tingkat Tenant, Entity, dan Business Unit. Prioritas kop laporan: laporan unit memakai logo unit; laporan Entity memakai logo Entity; laporan konsolidasi memakai identitas Group/Tenant. Logo disimpan di object storage, bukan binary database. Validasi format, ukuran, otorisasi upload, dan riwayat perubahan wajib diterapkan.

## UUID
UUID adalah identifier acak, bukan mekanisme otorisasi. Semua query tetap wajib memeriksa tenant, entity, dan lingkup user.
