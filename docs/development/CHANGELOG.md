# ZAVIO — CHANGELOG

Dokumen ini mencatat perkembangan resmi ZAVIO. Setiap perubahan kode, fitur, database, dokumentasi, dan konfigurasi yang relevan wajib dapat ditelusuri melalui Git.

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

Menetapkan pola pengendalian pengembangan ZAVIO berdasarkan tiga catatan wajib: Migration, Audit, dan Changelog, dengan Git sebagai version control.

**Rincian**
1. Migration mencatat perubahan skema database, termasuk tabel, kolom, index, foreign key, dan rollback.
2. Audit mencatat objek pemeriksaan, temuan, dampak/risiko, rekomendasi, serta hasil pengujian dan validasi.
3. Changelog mencatat perkembangan produk dan perubahan kode.
4. Ketiga catatan menggunakan penomoran independen: `MIG-###`, `AUD-###`, dan `LOG-###`.
5. Perubahan kode harus ditautkan ke branch dan commit Git.
6. Perubahan database harus menggunakan migration. Migration yang sudah diterapkan pada lingkungan bersama tidak diedit sembarangan; koreksi dilakukan melalui migration baru.
7. Fitur tidak dinyatakan selesai sebelum pengujian dan validasi yang sesuai.
8. Perubahan arsitektur yang telah disepakati harus dievaluasi dan disetujui sebelum diterapkan.

**Referensi**
- Migration: tidak ada (entri tata kelola).
- Audit: validasi implementasi belum dilakukan; entri ini mencatat penetapan tata kelola.
- Git branch: `main`.
- Git commit: lihat commit yang membuat file ini pada riwayat Git repository.

---

### LOG-003 — Remediasi Batas Akses Tenant dan Status Akun

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.1
- **Area:** Identity, Tenant Isolation, Authorization
- **Jenis:** Fixed / Security / Tests / Documentation
- **Branch:** `main`
- **Status:** Implemented — automated tests added; execution on development server pending.

**Ringkasan**

Menerapkan keputusan bahwa Platform Admin hanya mengelola Control Plane dan tidak memperoleh akses workspace operasional Tenant secara otomatis.

**Rincian**
1. Menghapus bypass Platform Admin dari pemeriksaan membership dan permission Tenant.
2. Menolak akses Platform Admin ke middleware konteks Tenant dan pemilihan workspace operasional.
3. Menambahkan middleware pemeriksaan status akun pada setiap request terautentikasi. Status user di-refresh dari database; akun nonaktif di-logout dan sesi diinvalidasi.
4. Menggunakan `TenantContext` sebagai sumber tenant untuk pemeriksaan permission.
5. Mengubah pengujian manajemen organisasi agar menggunakan membership dan permission Tenant yang eksplisit.
6. Menambahkan test negatif untuk akses workspace oleh Platform Admin dan sesi user yang dinonaktifkan.
7. Memperbarui dokumentasi batas Control Plane/Data Plane.

**Referensi**
- Migration: tidak ada.
- Audit: AUD-001.
- Testing: test baru ditambahkan; hasil eksekusi belum diverifikasi pada server.
- Commit: dicatat setelah commit aktual diverifikasi.
