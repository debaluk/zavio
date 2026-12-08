<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantManagementController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $tenants = Tenant::query()
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query->where(function ($builder) use ($search) {
                $builder->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('platform.tenants.index', compact('tenants', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tenant_name' => ['required', 'string', 'max:150'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:12', 'max:255'],
        ], [
            'admin_email.unique' => 'Email tersebut sudah terdaftar. Gunakan email lain.',
            'admin_password.min' => 'Password Admin Tenant minimal 12 karakter.',
        ]);

        DB::transaction(function () use ($data) {
            $baseSlug = Str::slug($data['tenant_name']) ?: 'tenant';
            $slug = $baseSlug;
            $counter = 1;

            while (Tenant::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            $tenant = Tenant::create([
                'name' => $data['tenant_name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            $admin = User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'is_platform_admin' => false,
                'is_active' => true,
            ]);

            // Membership dan role awal dibuat agar Admin Tenant langsung dapat mengelola workspace.
            $membership = TenantUser::create([
                'tenant_id' => $tenant->id,
                'user_id' => $admin->id,
                'is_active' => true,
            ]);

            $role = Role::create([
                'tenant_id' => $tenant->id,
                'name' => 'Administrator Tenant',
                'key' => 'tenant-admin',
                'description' => 'Administrator utama organisasi',
                'is_system' => true,
            ]);

            $role->permissions()->sync(Permission::query()->pluck('id')->all());
            $membership->roles()->sync([$role->id => ['tenant_id' => $tenant->id]]);

            $userRole = Role::create([
                'tenant_id' => $tenant->id,
                'name' => 'User Tenant',
                'key' => 'user-tenant',
                'description' => 'Akses pengguna operasional pada satu Unit',
                'is_system' => true,
            ]);
            $restrictedPermissions = ['organization.scope.tenant', 'organization.manage', 'users.manage', 'roles.manage'];
            $userRole->permissions()->sync(
                Permission::query()->whereNotIn('key', $restrictedPermissions)->pluck('id')->all()
            );
        });

        return redirect()->route('platform.tenants.index')
            ->with('status', 'Tenant dan akun Admin Tenant berhasil dibuat.');
    }

    public function updateStatus(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $tenant->update(['status' => $data['status']]);

        return redirect()->route('platform.tenants.index')
            ->with('status', $data['status'] === 'active'
                ? 'Tenant berhasil diaktifkan.'
                : 'Tenant berhasil dinonaktifkan.');
    }
}
