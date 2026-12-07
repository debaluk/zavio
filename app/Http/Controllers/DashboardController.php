<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function platform()
    {
        return view('platform.dashboard', [
            'tenantCount' => Tenant::count(),
            'activeTenantCount' => Tenant::where('status', 'active')->count(),
        ]);
    }

    public function app(TenantContext $context)
    {
        return view('app.dashboard', ['tenant' => $context->tenant()]);
    }

    public function selectTenant()
    {
        $user = auth()->user();
        $tenants = $user->is_platform_admin
            ? Tenant::where('status', 'active')->orderBy('name')->get()
            : $user->tenants()->wherePivot('is_active', true)->where('status', 'active')->orderBy('name')->get();

        return view('tenant.select', compact('tenants'));
    }

    public function storeTenant(Request $request)
    {
        $data = $request->validate(['tenant_id' => ['required', 'uuid']]);
        $user = $request->user();

        $allowed = $user->is_platform_admin
            ? Tenant::whereKey($data['tenant_id'])->where('status', 'active')->exists()
            : $user->tenants()->whereKey($data['tenant_id'])->wherePivot('is_active', true)->where('status', 'active')->exists();

        abort_unless($allowed, 403, 'Anda tidak memiliki akses ke organisasi tersebut.');

        $request->session()->put('active_tenant_id', $data['tenant_id']);
        return redirect()->route('app.dashboard');
    }
}
