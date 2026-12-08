<?php

namespace App\Http\Controllers;

use App\Models\BusinessType;
use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Models\Role;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\Authorization\OrganizationAccess;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    public function index(TenantContext $context, OrganizationAccess $access, Request $request)
    {
        $tenant = $context->tenant();
        return view('organization.index', [
            'tenant' => $tenant,
            'businessUnits' => $access->businessUnitsQuery($request->user())
                ->with('businessType')->withCount('memberships')->orderBy('name')->get(),
            'businessTypes' => BusinessType::where('is_active', true)->orderBy('name')->get(),
            'canManageOrganization' => $access->hasTenantWideAccess($request->user()),
            'memberships' => $tenant->memberships()->with(['user', 'businessUnit'])->orderBy('created_at')->get(),
            'roles' => Role::where('tenant_id', $tenant->id)->orderBy('name')->get(),
        ]);
    }

    public function updateTenant(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        abort_unless($access->hasTenantWideAccess($request->user()), 404);
        $tenant = $context->tenant();
        $request->merge(['name' => trim($request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $tenant->name = $data['name'];
        $oldLogo = null;
        if ($request->hasFile('logo')) {
            $oldLogo = $tenant->logo_path;
            $tenant->logo_path = $request->file('logo')->store('tenants/'.$tenant->id, 'public');
        }
        $tenant->save();
        if ($oldLogo) Storage::disk('public')->delete($oldLogo);
        return back()->with('status', 'Identitas organisasi berhasil diperbarui.');
    }


    public function storeUser(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        abort_unless($access->hasTenantWideAccess($request->user()), 403);
        $tenant = $context->tenant();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'max:255'],
            'business_unit_id' => ['required', 'uuid', Rule::exists('business_units', 'id')->where('tenant_id', $tenant->id)],
        ], [
            'email.unique' => 'Email sudah digunakan. Setiap akun harus memakai email yang belum terdaftar.',
            'password.min' => 'Password minimal 12 karakter.',
        ]);

        DB::transaction(function () use ($tenant, $data) {
            $role = Role::firstOrCreate(
                ['tenant_id' => $tenant->id, 'key' => 'user-tenant'],
                ['name' => 'User Tenant', 'description' => 'Akses pengguna operasional pada satu Unit', 'is_system' => true]
            );
            $restrictedPermissions = ['organization.scope.tenant', 'organization.manage', 'users.manage', 'roles.manage'];
            $role->permissions()->sync(
                \App\Models\Permission::query()->whereNotIn('key', $restrictedPermissions)->pluck('id')->all()
            );
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_platform_admin' => false,
                'is_active' => true,
            ]);
            $membership = TenantUser::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'business_unit_id' => $data['business_unit_id'],
                'is_active' => true,
            ]);
            $membership->roles()->sync([$role->id => ['tenant_id' => $tenant->id]]);
        });

        return back()->with('status', 'Pengguna Unit berhasil dibuat.');
    }

    public function storeBusinessUnit(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        abort_unless($access->hasTenantWideAccess($request->user()), 403);
        $tenant = $context->tenant();
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'business_type_id' => ['required', 'uuid', Rule::exists('business_types', 'id')->where('is_active', true)],
            'code' => ['required', 'string', 'max:30', Rule::unique('business_units', 'code')->where('tenant_id', $tenant->id)],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $unit = DB::transaction(function () use ($tenant, $data) {
            // Entity internal dibuat otomatis untuk menjaga kompatibilitas Accounting Core.
            $entity = Entity::create([
                'tenant_id' => $tenant->id,
                'code' => 'BU-'.Str::upper(Str::random(10)),
                'name' => 'Unit: '.$data['name'],
                'is_active' => true,
            ]);
            return BusinessUnit::create([
                'tenant_id' => $tenant->id,
                'entity_id' => $entity->id,
                'business_type_id' => $data['business_type_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
            ]);
        });

        if ($request->hasFile('logo')) {
            $unit->logo_path = $request->file('logo')->store('tenants/'.$tenant->id.'/business-units', 'public');
            $unit->save();
        }
        return back()->with('status', 'Business Unit berhasil ditambahkan.');
    }
}
