# ZAVIO

ZAVIO adalah platform ERP modular untuk organisasi dengan satu atau banyak badan usaha, cabang, unit bisnis, dan gudang.

## Stack
- PHP 8.3+ dan Laravel 12
- PostgreSQL
- Blade + Livewire 3 + Alpine.js
- Tailwind CSS 4 + Vite
- Redis direkomendasikan untuk queue/cache produksi

Tidak menggunakan React. PHP dan Blade diproses di server; browser menerima HTML, CSS, JavaScript, dan data yang diperlukan UI.

## Instalasi lokal
Persyaratan: PHP 8.3+, Composer, Node.js 20+, npm, PostgreSQL 15+.

```bash
git clone https://github.com/debaluk/zavio.git
cd zavio
composer install
copy .env.example .env
php artisan key:generate
```

Buat database PostgreSQL kosong bernama `zavio` terlebih dahulu. Atur koneksi PostgreSQL di `.env`, lalu (PowerShell dapat memakai `Copy-Item .env.example .env` sebagai pengganti perintah `copy`):

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000. Seeder menyediakan akun demo lokal `admin@zavio.local` / `password`. Ganti sebelum penggunaan nyata.

## Perintah
```bash
php artisan test
./vendor/bin/pint
npm run dev
```

## Dokumentasi
- [Arsitektur](docs/architecture/overview.md)
- [Organisasi](docs/architecture/organization.md)
- [Keamanan tenant](docs/security/tenant-isolation.md)
- [Standar coding](docs/development/standards.md)
- [Roadmap](docs/roadmap.md)

## Status
Repository ini adalah fondasi aplikasi, bukan ERP produksi yang sudah lengkap. CRUD organisasi, pengelolaan user/role, modul transaksi, journal engine, reporting, export job, audit, serta review keamanan masih harus dibangun dan diuji.

Jangan commit `.env`, kredensial, atau data pelanggan. Lisensi dan ketentuan distribusi ditetapkan pemilik repository.
