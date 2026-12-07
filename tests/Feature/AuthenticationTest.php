<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/app/dashboard')->assertRedirect('/login');
    }

    public function test_platform_administrator_can_open_platform_dashboard(): void
    {
        $user = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($user)->get('/platform/dashboard')->assertOk();
    }

    public function test_platform_administrator_cannot_open_tenant_workspace(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $tenant = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);

        $this->actingAs($admin)
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get('/app/dashboard')
            ->assertForbidden();
    }

    public function test_platform_administrator_is_redirected_away_from_tenant_selection(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($admin)
            ->get('/pilih-organisasi')
            ->assertRedirect('/platform/dashboard');
    }

    public function test_active_tenant_member_can_open_their_workspace(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);
        TenantUser::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'is_active' => true]);

        $this->actingAs($user)
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get('/app/dashboard')
            ->assertOk()
            ->assertSee('Tenant A');
    }

    public function test_user_cannot_select_a_tenant_without_membership(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'status' => 'active']);

        $this->actingAs($user)
            ->post('/pilih-organisasi', ['tenant_id' => $tenant->id])
            ->assertForbidden();
    }

    public function test_login_does_not_auto_select_a_suspended_tenant(): void
    {
        $user = User::factory()->create([
            'email' => 'suspended-member@example.test',
            'password' => 'secret-password',
        ]);
        $tenant = Tenant::create([
            'name' => 'Tenant Suspended',
            'slug' => 'tenant-suspended',
            'status' => 'suspended',
        ]);
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'suspended-member@example.test',
            'password' => 'secret-password',
        ])->assertRedirect('/pilih-organisasi');

        $this->assertAuthenticatedAs($user);
        $this->assertNull(session('active_tenant_id'));
    }

    public function test_deactivated_user_is_logged_out_on_the_next_authenticated_request(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant C', 'slug' => 'tenant-c', 'status' => 'active']);
        TenantUser::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'is_active' => true]);

        $this->actingAs($user)->withSession(['active_tenant_id' => $tenant->id]);

        User::query()->whereKey($user->id)->update(['is_active' => false]);

        $this->get('/app/dashboard')->assertForbidden();
        $this->assertGuest();
    }
}
