<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Database\Seeders\DemoTenantAdminSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BootstrapAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_and_tenant_admin_are_created_as_separate_accounts(): void
    {
        config([
            'zavio.bootstrap.platform_admin' => [
                'name' => 'ZAVIO Platform Admin',
                'email' => 'platform@zavio.test',
                'password' => 'platform-secret-123',
            ],
            'zavio.bootstrap.tenant_admin' => [
                'name' => 'Demo Tenant Admin',
                'email' => 'tenant-admin@zavio.test',
                'password' => 'tenant-secret-123',
            ],
        ]);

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
            Permission::create(['key' => $key, 'name' => $name, 'module' => $module]);
        }

        $legacyPlatformAdmin = User::factory()->create([
            'email' => 'legacy-platform@zavio.test',
            'is_platform_admin' => true,
        ]);
        $demoTenant = Tenant::create([
            'name' => 'Organisasi Demo',
            'slug' => 'demo',
            'status' => 'active',
        ]);
        TenantUser::create([
            'tenant_id' => $demoTenant->id,
            'user_id' => $legacyPlatformAdmin->id,
            'is_active' => true,
        ]);

        $this->seed(PlatformAdminSeeder::class);
        $this->seed(DemoTenantAdminSeeder::class);

        $platformAdmin = User::where('email', 'platform@zavio.test')->firstOrFail();
        $tenantAdmin = User::where('email', 'tenant-admin@zavio.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'demo')->firstOrFail();

        $this->assertTrue($platformAdmin->is_platform_admin);
        $this->assertFalse($tenantAdmin->is_platform_admin);
        $this->assertDatabaseMissing('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $platformAdmin->id,
        ]);
        $this->assertDatabaseMissing('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $legacyPlatformAdmin->id,
        ]);

        $membership = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $tenantAdmin->id)
            ->firstOrFail();

        $this->assertTrue($membership->is_active);
        $this->assertTrue($tenantAdmin->hasTenantAccess($tenant->id));
        $this->assertTrue($tenantAdmin->hasPermission('organization.scope.tenant', $tenant->id));
    }

    public function test_bootstrap_admin_seeders_can_be_run_more_than_once_without_duplicates(): void
    {
        config([
            'zavio.bootstrap.platform_admin' => [
                'name' => 'ZAVIO Platform Admin',
                'email' => 'platform@zavio.test',
                'password' => 'platform-secret-123',
            ],
            'zavio.bootstrap.tenant_admin' => [
                'name' => 'Demo Tenant Admin',
                'email' => 'tenant-admin@zavio.test',
                'password' => 'tenant-secret-123',
            ],
        ]);

        Permission::create([
            'key' => 'organization.scope.tenant',
            'name' => 'Akses seluruh organisasi dalam Tenant',
            'module' => 'organization',
        ]);

        $this->seed(PlatformAdminSeeder::class);
        $this->seed(DemoTenantAdminSeeder::class);
        $this->seed(PlatformAdminSeeder::class);
        $this->seed(DemoTenantAdminSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(1, Tenant::count());
        $this->assertSame(1, TenantUser::count());
    }
}
