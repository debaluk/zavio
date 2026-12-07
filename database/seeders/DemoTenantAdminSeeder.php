<?php

namespace Database\Seeders;

use App\Models\Entity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoTenantAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoTenantAdminSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        $settings = config('zavio.bootstrap.tenant_admin', []);
        $email = trim((string) ($settings['email'] ?? ''));
        $password = (string) ($settings['password'] ?? '');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'Set ZAVIO_TENANT_ADMIN_EMAIL dan ZAVIO_TENANT_ADMIN_PASSWORD pada .env sebelum menjalankan seeder.'
            );
        }

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'demo'],
            ['name' => 'Organisasi Demo', 'status' => 'active']
        );

        Entity::firstOrCreate(
            ['tenant_id' => $tenant->id, 'code' => 'DEMO'],
            ['name' => 'PT Demo ZAVIO', 'legal_name' => 'PT Demo ZAVIO']
        );

        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists && $user->is_platform_admin) {
            throw new RuntimeException(
                'Tenant Admin tidak boleh menggunakan akun Platform Admin. Gunakan email yang berbeda.'
            );
        }

        $user->name = (string) ($settings['name'] ?: 'ZAVIO Demo Tenant Admin');
        $user->password = $password;
        $user->is_platform_admin = false;

        if (! $user->exists) {
            $user->is_active = true;
        }

        $user->save();

        $membership = TenantUser::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $user->id],
            ['is_active' => true]
        );

        if (! $membership->is_active || ! $user->is_active) {
            throw new RuntimeException(
                'Akun atau membership Tenant Admin Demo sedang nonaktif. Aktifkan secara eksplisit sebelum melanjutkan.'
            );
        }

        $role = Role::firstOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'tenant-admin'],
            [
                'name' => 'Pengelola Organisasi',
                'description' => 'Administrator untuk Tenant Demo',
                'is_system' => true,
            ]
        );

        $permissionIds = Permission::query()->pluck('id')->all();
        $role->permissions()->sync($permissionIds);
        $membership->roles()->syncWithoutDetaching([
            $role->id => ['tenant_id' => $tenant->id],
        ]);

        // Migrasi dari seeder lama: Platform Admin tidak boleh menjadi anggota Tenant.
        $platformAdminEmail = config('zavio.bootstrap.platform_admin.email');
        if ($platformAdminEmail) {
            $platformAdmin = User::query()->where('email', $platformAdminEmail)->first();

            if ($platformAdmin) {
                TenantUser::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('user_id', $platformAdmin->id)
                    ->delete();
            }
        }
    }
}
