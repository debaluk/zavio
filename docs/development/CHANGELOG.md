# ZAVIO — CHANGELOG

Dokumen ini mencatat perkembangan resmi ZAVIO. Setiap perubahan kode, fitur,
database, dokumentasi, dan konfigurasi yang relevan wajib dapat ditelusuri
melalui Git.

## Format Entri

Setiap entri minimal memuat:
- ID perubahan
- Tanggal
- Versi
- Modul/area
- Jenis perubahan
- Ringkasan dan rincian
- Referensi migration (jika ada)
- Referensi audit/testing
- Git branch dan commit
- Status

## Riwayat Perubahan

### LOG-001 — Penetapan Development Control

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.0 (baseline dokumentasi)
- **Area:** Development Governance
- **Jenis:** Added / Documentation
- **Status:** Recorded — initial changelog committed

**Ringkasan**

Menetapkan pola pengendalian pengembangan ZAVIO berdasarkan tiga catatan
wajib: Migration, Audit, dan Changelog, dengan Git sebagai version control.

**Rincian**
1. Migration mencatat perubahan skema database, termasuk tabel, kolom,
   index, foreign key, dan rollback.
2. Audit mencatat objek pemeriksaan, temuan, dampak/risiko, rekomendasi,
   serta hasil pengujian dan validasi.
3. Changelog mencatat perkembangan produk dan perubahan kode.
4. Ketiga catatan menggunakan penomoran independen: `MIG-###`,
   `AUD-###`, dan `LOG-###`.
5. Perubahan kode harus ditautkan ke branch dan commit Git.
6. Perubahan database harus menggunakan migration. Migration yang sudah
   diterapkan pada lingkungan bersama tidak diedit sembarangan; koreksi
   dilakukan melalui migration baru.
7. Fitur tidak dinyatakan selesai sebelum pengujian dan validasi yang sesuai.
8. Perubahan arsitektur yang telah disepakati harus dievaluasi dan disetujui
   sebelum diterapkan.

**Referensi**
- Migration: tidak ada (entri tata kelola).
- Audit: validasi implementasi belum dilakukan; entri ini mencatat penetapan tata kelola.
- Git branch: `main`.
- Git commit: lihat commit yang membuat file ini pada riwayat Git repository.

---

## Aturan Pemeliharaan

- Tambahkan entri baru; jangan menghapus atau menulis ulang riwayat lama
  untuk menyamarkan perubahan.
- Gunakan ID berikutnya secara berurutan: `LOG-002`, `LOG-003`, dan seterusnya.
- Catat status secara jujur: Draft, In Progress, Tested, Merged, atau Released.
- Jangan mengisi hash commit, hasil audit, atau status merge sebelum diverifikasi
  dari repository dan hasil pekerjaan aktual.
