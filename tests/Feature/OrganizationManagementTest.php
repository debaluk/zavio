<?php

namespace Tests\Feature;

use App\Models\BusinessType;
use App\Models\Entity;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_manager_can_create_entity_and_business_unit_in_selected_tenant(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $tenant = Tenant::create(['name' => 'Tenant Utama', 'slug' => 'tenant-utama', 'status' => 'active']);
        $type = BusinessType::create(['code' => 'RETAIL', 'name' => 'Ritel', 'is_active' => true]);

        $this->actingAs($admin)->withSession(['active_tenant_id' => $tenant->id])
            ->get('/app/organisasi')->assertOk();

        $this->post('/app/organisasi/entities', [
            'code' => 'PT-UTAMA',
            'name' => 'PT Utama',
        ])->assertSessionHasNoErrors();

        $entity = Entity::where('tenant_id', $tenant->id)->where('code', 'PT-UTAMA')->firstOrFail();

        $this->post('/app/organisasi/business-units', [
            'entity_id' => $entity->id,
            'business_type_id' => $type->id,
            'code' => 'TOKO-01',
            'name' => 'Toko Utama',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('business_units', [
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'code' => 'TOKO-01',
        ]);
    }

    public function test_business_unit_cannot_be_created_under_an_entity_from_another_tenant(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $tenantA = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'status' => 'active']);
        $entityB = Entity::create(['tenant_id' => $tenantB->id, 'code' => 'ENTITY-B', 'name' => 'Entity B']);
        $type = BusinessType::create(['code' => 'SERVICE', 'name' => 'Jasa', 'is_active' => true]);

        $this->actingAs($admin)->withSession(['active_tenant_id' => $tenantA->id])
            ->post('/app/organisasi/business-units', [
                'entity_id' => $entityB->id,
                'business_type_id' => $type->id,
                'code' => 'UNIT-X',
                'name' => 'Unit X',
            ])
            ->assertSessionHasErrors('entity_id');

        $this->assertDatabaseMissing('business_units', ['code' => 'UNIT-X']);
    }
}
