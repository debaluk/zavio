# Panduan Operasional Lokal

## Persiapan
1. Install PHP 8.3+, Composer, Node.js 20+, npm, dan PostgreSQL.
2. Buat database kosong bernama `zavio`.
3. Clone repository dan install dependency.
4. Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi database.
5. Jalankan key generation, migration, dan seeder.
6. Install dependency frontend dan build asset.

## Menjalankan aplikasi
Terminal pertama:
```bash
php artisan serve
```

Terminal kedua saat mengembangkan UI:
```bash
npm run dev
```

Untuk queue database:
```bash
php artisan queue:work --tries=3
```

## Pemeriksaan sebelum commit
```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

## Troubleshooting
- Jika konfigurasi lama terbaca: `php artisan config:clear`.
- Jika route berubah: `php artisan route:clear`.
- Jika view tidak berubah: `php artisan view:clear`.
- Jika migration gagal, baca pesan error lengkap dan periksa status dengan `php artisan migrate:status`. Jangan langsung menghapus database yang berisi data penting.
