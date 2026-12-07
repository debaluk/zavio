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
use App\Support\Authorization\OrganizationAccess;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_organization_scope_denies_all_entity_and_business_unit_access(): void
    {
        [$user, $tenant] = $this->makeMember();
        $entity = $this->makeEntity($tenant);
        $unit = $this->makeBusinessUnit($tenant, $entity);

        $access = $this->accessFor($tenant);

        $this->assertFalse($access->hasTenantWideAccess($user));
        $this->assertSame(0, $access->entitiesQuery($user)->count());
        $this->assertSame(0, $access->businessUnitsQuery($user)->count());
        $this->assertFalse($access->canAccessEntity($user, $entity));
        $this->assertFalse($access->canAccessBusinessUnit($user, $unit));
    }

    public function test_entity_assignment_includes_all_current_and_future_business_units(): void
    {
        [$user, $tenant, $membership] = $this->makeMember();
        $entity = $this->makeEntity($tenant);
        $firstUnit = $this->makeBusinessUnit($tenant, $entity);
        $membership->entities()->attach($entity->id, ['tenant_id' => $tenant->id]);

        $secondUnit = $this->makeBusinessUnit($tenant, $entity, 'UNIT-02');
        $access = $this->accessFor($tenant);

        $this->assertTrue($access->canAccessEntity($user, $entity));
        $this->assertTrue($access->canAccessBusinessUnit($user, $firstUnit));
        $this->assertTrue($access->canAccessBusinessUnit($user, $secondUnit));
        $this->assertTrue($access->canAccessEntityData($user, $entity));
        $this->assertSame(2, $access->businessUnitsQuery($user)->count());
    }

    public function test_business_unit_assignment_does_not_grant_entity_level_data_access(): void
    {
        [$user, $tenant, $membership] = $this->makeMember();
        $entity = $this->makeEntity($tenant);
        $assignedUnit = $this->makeBusinessUnit($tenant, $entity);
        $siblingUnit = $this->makeBusinessUnit($tenant, $entity, 'UNIT-02');
        $membership->businessUnits()->attach($assignedUnit->id, ['tenant_id' => $tenant->id]);

        $access = $this->accessFor($tenant);

        $this->assertFalse($access->canAccessEntity($user, $entity));
        $this->assertFalse($access->canAccessEntityData($user, $entity));
        $this->assertTrue($access->canAccessBusinessUnit($user, $assignedUnit));
        $this->assertFalse($access->canAccessBusinessUnit($user, $siblingUnit));
        $this->assertSame(1, $access->businessUnitsQuery($user)->count());
        $this->assertSame(0, $access->entitiesQuery($user)->count());
    }

    public function test_tenant_wide_permission_grants_all_organization_scope_but_requires_a_membership(): void
    {
        [$user, $tenant, $membership] = $this->makeMember();
        $entityA = $this->makeEntity($tenant, 'ENTITY-A');
        $entityB = $this->makeEntity($tenant, 'ENTITY-B');
        $unitA = $this->makeBusinessUnit($tenant, $entityA);
        $unitB = $this->makeBusinessUnit($tenant, $entityB, 'UNIT-B');

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Tenant Scope',
            'key' => 'tenant-scope',
        ]);
        $permission = Permission::create([
            'key' => 'organization.scope.tenant',
            'name' => 'Akses seluruh organisasi dalam Tenant',
            'module' => 'organization',
        ]);
        $role->permissions()->attach($permission->id);
        $membership->roles()->attach($role->id, ['tenant_id' => $tenant->id]);

        $access = $this->accessFor($tenant);

        $this->assertTrue($access->hasTenantWideAccess($user));
        $this->assertSame(2, $access->entitiesQuery($user)->count());
        $this->assertSame(2, $access->businessUnitsQuery($user)->count());
        $this->assertTrue($access->canAccessEntityData($user, $entityA));
        $this->assertTrue($access->canAccessBusinessUnit($user, $unitA));
        $this->assertTrue($access->canAccessBusinessUnit($user, $unitB));
    }

    public function test_scope_from_another_tenant_is_never_accessible(): void
    {
        [$user, $tenantA, $membershipA] = $this->makeMember('tenant-a');
        $tenantB = Tenant::create([
            'name' => 'Tenant B',
            'slug' => 'tenant-b',
            'status' => 'active',
        ]);
        $entityB = $this->makeEntity($tenantB, 'ENTITY-B');
        $unitB = $this->makeBusinessUnit($tenantB, $entityB);

        $membershipA->entities()->attach(
            $this->makeEntity($tenantA, 'ENTITY-A')->id,
            ['tenant_id' => $tenantA->id]
        );

        $access = $this->accessFor($tenantA);

        $this->assertFalse($access->canAccessEntity($user, $entityB));
        $this->assertFalse($access->canAccessBusinessUnit($user, $unitB));
    }

    private function makeMember(string $slug = 'tenant-test'): array
    {
        $user = User::factory()->create();
        $tenant = Tenant::create([
            'name' => 'Tenant Test',
            'slug' => $slug,
            'status' => 'active',
        ]);
        $membership = TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        return [$user, $tenant, $membership];
    }

    private function makeEntity(Tenant $tenant, string $code = 'ENTITY-01'): Entity
    {
        return Entity::create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'name' => $code,
            'is_active' => true,
        ]);
    }

    private function makeBusinessUnit(
        Tenant $tenant,
        Entity $entity,
        string $code = 'UNIT-01'
    ): BusinessUnit {
        $type = BusinessType::firstOrCreate(
            ['code' => 'SERVICE'],
            ['name' => 'Jasa', 'is_active' => true]
        );

        return BusinessUnit::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'business_type_id' => $type->id,
            'code' => $code,
            'name' => $code,
            'is_active' => true,
        ]);
    }

    private function accessFor(Tenant $tenant): OrganizationAccess
    {
        app(TenantContext::class)->set($tenant);

        return app(OrganizationAccess::class);
    }
}
