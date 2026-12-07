<?php

namespace Database\Seeders;

use App\Models\BusinessType;
use App\Models\Entity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        // Akun dan organisasi demo hanya dibuat di environment local.
        if (app()->environment('local')) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@zavio.local'],
                ['name' => 'ZAVIO Platform Admin', 'password' => Hash::make('password'), 'is_platform_admin' => true]
            );

            $tenant = Tenant::firstOrCreate(
                ['slug' => 'demo'],
                ['name' => 'Organisasi Demo', 'status' => 'active']
            );

            Entity::firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => 'DEMO'],
                ['name' => 'PT Demo ZAVIO', 'legal_name' => 'PT Demo ZAVIO']
            );

            $membership = TenantUser::firstOrCreate(
                ['tenant_id' => $tenant->id, 'user_id' => $admin->id],
                ['is_active' => true]
            );

            $role = Role::firstOrCreate(
                ['tenant_id' => $tenant->id, 'key' => 'tenant-admin'],
                ['name' => 'Pengelola Organisasi', 'description' => 'Akses pengelolaan tenant', 'is_system' => true]
            );

            $role->permissions()->sync(Permission::pluck('id')->all());
            $membership->roles()->syncWithoutDetaching([$role->id => ['tenant_id' => $tenant->id]]);
        }
    }
}
