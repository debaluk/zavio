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

### LOG-002 — Audit Fondasi dan Batas Akses Platform/Tenant

- **Tanggal:** 2026-12-07
- **Versi:** 0.1.0 (foundation audit)
- **Area:** Platform Identity, Tenant Isolation, Authentication, Authorization
- **Jenis:** Audit / Architecture Documentation
- **Status:** Recorded — audit baseline complete; remediation remains open

**Ringkasan**

Mencatat audit fondasi autentikasi, konteks Tenant, membership, Role-Permission,
dan batas kewenangan Platform Admin. Menetapkan keputusan bahwa Platform Admin
hanya mengelola Control Plane. Akses bantuan ke Tenant dilakukan melalui
mekanisme Platform Support yang terpisah dan tercatat.

**Rincian**
1. Menambahkan hasil pemeriksaan fondasi pada `docs/development/AUDIT.md`
   sebagai AUD-001.
2. Memperjelas batas Control Plane dan Data Plane pada dokumen arsitektur.
3. Memperbarui ketentuan keamanan dan isolasi Tenant untuk melarang bypass
   permission Tenant oleh Platform Admin.
4. Mencatat kebutuhan Platform Support dengan identitas petugas, Tenant sasaran,
   alasan/otorisasi, lingkup dan masa berlaku akses, audit trail, serta pencabutan.
5. Mencatat kebutuhan perbaikan pemeriksaan status akun pada setiap request
   terautentikasi dan penggunaan TenantContext sebagai sumber konteks permission.
6. Tidak ada perubahan kode aplikasi atau skema database pada entri ini.

**Hasil validasi**
- `php artisan test`: 8 tests passed, 17 assertions, 0 failed.
- Test membuktikan skenario yang tersedia saat ini; belum merupakan audit
  keamanan menyeluruh.
- Migration: tidak ada.

**Referensi Git**
- Branch: `audit/foundation-aud-001`.
- AUD-001: commit `5871c4e067e3998dcc8ac2d028c8f5719d958eec`.
- Arsitektur: commit `9f06cfde655eead276f1779076607965edd10c9c`.
- Keamanan Tenant: commit `2e30a4bd78e2ac33a67a500ba0f906306261d1ea`.
- Commit pembaruan changelog tercatat pada riwayat branch.

---

## Aturan Pemeliharaan

- Tambahkan entri baru; jangan menghapus atau menulis ulang riwayat lama
  untuk menyamarkan perubahan.
- Gunakan ID berikutnya secara berurutan: `LOG-003`, `LOG-004`, dan seterusnya.
- Catat status secara jujur: Draft, In Progress, Tested, Merged, atau Released.
- Jangan mengisi hash commit, hasil audit, atau status merge sebelum diverifikasi
  dari repository dan hasil pekerjaan aktual.
