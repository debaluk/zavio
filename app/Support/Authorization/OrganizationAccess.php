<?php

namespace App\Support\Authorization;

use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

final class OrganizationAccess
{
    private const TENANT_WIDE_PERMISSION = 'organization.scope.tenant';

    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function membership(User $user): ?TenantUser
    {
        $tenantId = $this->tenantContext->id();

        if (! $tenantId || ! $user->is_active || $user->is_platform_admin) {
            return null;
        }

        return TenantUser::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereHas('tenant', fn (Builder $query) => $query
                ->where('status', 'active'))
            ->first();
    }

    public function hasTenantWideAccess(User $user): bool
    {
        $tenantId = $this->tenantContext->id();

        return $tenantId !== null
            && $this->membership($user) !== null
            && $user->hasPermission(self::TENANT_WIDE_PERMISSION, $tenantId);
    }

    public function entitiesQuery(User $user): Builder
    {
        $tenantId = $this->tenantContext->id();
        $query = Entity::query()->where('tenant_id', $tenantId);

        if (! $tenantId) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->hasTenantWideAccess($user)) {
            return $query;
        }

        $membership = $this->membership($user);

        if (! $membership) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn(
            'entities.id',
            $membership->entities()->select('entities.id')
        );
    }

    public function businessUnitsQuery(User $user): Builder
    {
        $tenantId = $this->tenantContext->id();
        $query = BusinessUnit::query()->where('tenant_id', $tenantId);

        if (! $tenantId) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->hasTenantWideAccess($user)) {
            return $query;
        }

        $membership = $this->membership($user);

        if (! $membership) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $scope) use ($membership) {
            $scope->whereIn(
                'business_units.entity_id',
                $membership->entities()->select('entities.id')
            )->orWhereIn(
                'business_units.id',
                $membership->businessUnits()->select('business_units.id')
            );
        });
    }

    public function canAccessEntity(User $user, Entity $entity): bool
    {
        if (! $this->belongsToCurrentTenant($entity->tenant_id)) {
            return false;
        }

        if ($this->hasTenantWideAccess($user)) {
            return true;
        }

        $membership = $this->membership($user);

        return $membership !== null
            && $membership->entities()->whereKey($entity->id)->exists();
    }

    public function canAccessBusinessUnit(User $user, BusinessUnit $unit): bool
    {
        if (! $this->belongsToCurrentTenant($unit->tenant_id)) {
            return false;
        }

        if ($this->hasTenantWideAccess($user)) {
            return true;
        }

        $membership = $this->membership($user);

        if (! $membership) {
            return false;
        }

        return $membership->entities()->whereKey($unit->entity_id)->exists()
            || $membership->businessUnits()->whereKey($unit->id)->exists();
    }

    public function canAccessEntityData(User $user, Entity $entity): bool
    {
        // Data tingkat Entity tidak diwariskan dari assignment Business Unit.
        return $this->canAccessEntity($user, $entity);
    }

    public function requireEntity(User $user, Entity $entity): Entity
    {
        abort_unless($this->canAccessEntity($user, $entity), 404);

        return $entity;
    }

    public function requireBusinessUnit(User $user, BusinessUnit $unit): BusinessUnit
    {
        abort_unless($this->canAccessBusinessUnit($user, $unit), 404);

        return $unit;
    }

    private function belongsToCurrentTenant(?string $tenantId): bool
    {
        return $tenantId !== null
            && $this->tenantContext->id() !== null
            && hash_equals($this->tenantContext->id(), $tenantId);
    }
}
