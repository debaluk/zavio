<?php

namespace Database\\Seeders;

use App\\Models\\BusinessType;
use App\\Models\\Permission;
use Illuminate\\Database\\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UnitOfMeasureSeeder::class);

        foreach ([
            ['HEALTH', 'Kesehatan'], ['RETAIL', 'Ritel'], ['MANUFACTURE', 'Manufaktur'],
            ['SERVICE', 'Jasa'], ['TRADING', 'Perdagangan'], ['DISTRIBUTION', 'Distribusi'],
        ] as [$code, $name]) {
            BusinessType::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        foreach ([
            ['organization.view', 'Lihat organisasi', 'organization'],
            ['organization.manage', 'Kelola organisasi', 'organization'],
            ['organization.scope.tenant', 'Akses seluruh organisasi dalam Tenant', 'organization'],
            ['users.view', 'Lihat pengguna', 'identity'],
            ['users.manage', 'Kelola pengguna', 'identity'],
            ['roles.manage', 'Kelola role dan hak akses', 'identity'],
            ['reports.view', 'Lihat laporan', 'reporting'],
            ['reports.export', 'Ekspor laporan', 'reporting'],
        ] as [$key, $name, $module]) {
            Permission::firstOrCreate(['key' => $key], ['name' => $name, 'module' => $module]);
        }

        // Akun bootstrap hanya tersedia pada environment local.
        // Kredensial wajib berasal dari .env, tidak pernah dari source code.
        if (app()->environment('local')) {
            $this->call([
                PlatformAdminSeeder::class,
                DemoTenantAdminSeeder::class,
            ]);
        }
    }
}
