<?php

namespace Tests\Feature;

use App\Models\BusinessType;
use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_member_with_permissions_can_create_entity_and_business_unit(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant Utama', 'slug' => 'tenant-utama', 'status' => 'active']);
        $this->grantOrganizationPermissions($user, $tenant);

        $type = BusinessType::create(['code' => 'RETAIL', 'name' => 'Ritel', 'is_active' => true]);

        $this->actingAs($user)->withSession(['active_tenant_id' => $tenant->id])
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
        $user = User::factory()->create();
        $tenantA = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'status' => 'active']);
        $this->grantOrganizationPermissions($user, $tenantA);

        $entityB = Entity::create(['tenant_id' => $tenantB->id, 'code' => 'ENTITY-B', 'name' => 'Entity B']);
        $type = BusinessType::create(['code' => 'SERVICE', 'name' => 'Jasa', 'is_active' => true]);

        $this->actingAs($user)->withSession(['active_tenant_id' => $tenantA->id])
            ->post('/app/organisasi/business-units', [
                'entity_id' => $entityB->id,
                'business_type_id' => $type->id,
                'code' => 'UNIT-X',
                'name' => 'Unit X',
            ])
            ->assertSessionHasErrors('entity_id');

        $this->assertDatabaseMissing('business_units', ['code' => 'UNIT-X']);
    }


    public function test_business_unit_only_membership_can_see_assigned_unit_without_entity_scope(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant BU', 'slug' => 'tenant-bu', 'status' => 'active']);
        $role = $this->grantOrganizationPermissions($user, $tenant);
        $membership = TenantUser::where('tenant_id', $tenant->id)->where('user_id', $user->id)->firstOrFail();

        $entity = Entity::create(['tenant_id' => $tenant->id, 'code' => 'ENTITY-PARENT', 'name' => 'Entity Parent']);
        $type = BusinessType::create(['code' => 'CLINIC', 'name' => 'Klinik', 'is_active' => true]);
        $assignedUnit = BusinessUnit::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'business_type_id' => $type->id,
            'code' => 'UNIT-ASSIGNED',
            'name' => 'Unit Assigned',
        ]);
        \\App\\Models\\BusinessUnit::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'business_type_id' => $type->id,
            'code' => 'UNIT-SIBLING',
            'name' => 'Unit Sibling',
        ]);

        $role->permissions()->detach(Permission::where('key', 'organization.scope.tenant')->firstOrFail()->id);
        $membership->businessUnits()->attach($assignedUnit->id, ['tenant_id' => $tenant->id]);

        $response = $this->actingAs($user)->withSession(['active_tenant_id' => $tenant->id])
            ->get('/app/organisasi')->assertOk();

        $response->assertSee('UNIT-ASSIGNED')
            ->assertSee('Unit Assigned')
            ->assertSee('ENTITY-PARENT')
            ->assertDontSee('UNIT-SIBLING')
            ->assertSee('Penambahan Business Unit memerlukan akses ke Entity induk.');
    }

    private function grantOrganizationPermissions(User $user, Tenant $tenant): Role
    {
        $membership = TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pengelola Organisasi',
            'key' => 'organization-manager',
        ]);

        $viewPermission = Permission::create([
            'key' => 'organization.view',
            'name' => 'Lihat Organisasi',
            'module' => 'organization',
        ]);

        $managePermission = Permission::create([
            'key' => 'organization.manage',
            'name' => 'Kelola Organisasi',
            'module' => 'organization',
        ]);

        $role->permissions()->attach([$viewPermission->id, $managePermission->id]);

        $tenantScopePermission = Permission::firstOrCreate(
            ['key' => 'organization.scope.tenant'],
            ['name' => 'Akses seluruh organisasi dalam Tenant', 'module' => 'organization']
        );
        $role->permissions()->attach($tenantScopePermission->id);
        $membership->roles()->attach($role->id, ['tenant_id' => $tenant->id]);

        return $role;
    }

    public function test_business_unit_creation_requires_access_to_target_entity(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create(['name' => 'Tenant Scope', 'slug' => 'tenant-scope', 'status' => 'active']);
        $role = $this->grantOrganizationPermissions($user, $tenant);
        $membership = TenantUser::where('tenant_id', $tenant->id)->where('user_id', $user->id)->firstOrFail();

        $assignedEntity = Entity::create(['tenant_id' => $tenant->id, 'code' => 'ENTITY-A', 'name' => 'Entity A']);
        $otherEntity = Entity::create(['tenant_id' => $tenant->id, 'code' => 'ENTITY-B', 'name' => 'Entity B']);
        $membership->entities()->attach($assignedEntity->id, ['tenant_id' => $tenant->id]);

        $tenantWidePermission = Permission::where('key', 'organization.scope.tenant')->firstOrFail();
        $role->permissions()->detach($tenantWidePermission->id);

        $type = BusinessType::create(['code' => 'SERVICE', 'name' => 'Jasa', 'is_active' => true]);

        $this->actingAs($user)->withSession(['active_tenant_id' => $tenant->id])
            ->post('/app/organisasi/business-units', [
                'entity_id' => $otherEntity->id,
                'business_type_id' => $type->id,
                'code' => 'UNIT-B',
                'name' => 'Unit B',
            ])->assertNotFound();

        $this->assertDatabaseMissing('business_units', ['code' => 'UNIT-B']);
    }
}
