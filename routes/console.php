<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('zavio:about', function () {
    $this->info('ZAVIO - Modular multi-tenant ERP platform');
    $this->line('Dokumentasi: docs/architecture/overview.md');
})->purpose('Menampilkan informasi singkat aplikasi ZAVIO');
