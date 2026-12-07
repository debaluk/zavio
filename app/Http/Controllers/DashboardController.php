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

        if ($user->is_platform_admin) {
            return redirect()->route('platform.dashboard');
        }

        $tenants = $user->tenants()
            ->wherePivot('is_active', true)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('tenant.select', compact('tenants'));
    }

    public function storeTenant(Request $request)
    {
        $user = $request->user();

        abort_if($user->is_platform_admin, 403,
            'Platform Admin tidak dapat memilih workspace operasional Tenant.');

        $data = $request->validate(['tenant_id' => ['required', 'uuid']]);

        abort_unless($user->hasTenantAccess($data['tenant_id']), 403,
            'Anda tidak memiliki akses ke organisasi tersebut.');

        $request->session()->put('active_tenant_id', $data['tenant_id']);

        return redirect()->route('app.dashboard');
    }
}
