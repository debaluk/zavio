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
}
