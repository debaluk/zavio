# Standar Coding dan Maintenance

## Prinsip
Kode harus mudah dibaca, diuji, dan dirawat. Utamakan konvensi Laravel daripada abstraksi buatan yang tidak diperlukan.

## Aturan
- Nama class, method, property, dan tabel harus deskriptif.
- Controller menangani HTTP: validasi, otorisasi, memanggil action/service, dan response.
- Aturan bisnis ditempatkan pada domain service/action.
- Query kompleks dipisahkan bila memang membantu keterbacaan dan pengujian.
- Gunakan Form Request untuk validasi form kompleks.
- Gunakan Policy/Gate untuk otorisasi resource.
- Gunakan transaksi database untuk proses yang mengubah beberapa tabel.
- Dokumen keuangan yang sudah diposting tidak dihapus; koreksi melalui reversal.
- Hindari N+1; gunakan eager loading dan pagination.
- Semua perubahan skema melalui migration dengan up/down yang jelas.
- Route sensitif wajib memakai middleware dan policy.
- Jangan letakkan perhitungan akuntansi atau rahasia di JavaScript.
- Komentar menjelaskan alasan/aturan bisnis, bukan mengulang sintaks.
- Format PHP dengan Laravel Pint.

## Dokumentasi modul
Setiap modul minimal memiliki README: tujuan, alur, tabel, permission, dampak jurnal/event, dan test.

## Git
- `main` adalah branch stabil.
- Fitur pada `feat/nama-fitur`; perbaikan pada `fix/nama-masalah`.
- Perubahan idealnya melalui Pull Request dan pemeriksaan.
- Jangan commit .env, vendor, build, dump database, atau data pribadi.

## UI
Satu pola untuk tabel, filter, form, modal, konfirmasi, notifikasi, status, dan empty state. Default mengikuti konteks aktif agar user tidak mengisi ulang data yang sudah diketahui sistem.

## Keterangan kode
Gunakan komentar Bahasa Indonesia untuk aturan bisnis penting dan keputusan yang tidak langsung jelas. Hindari komentar berlebihan.
