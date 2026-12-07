<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        // Platform Admin mengelola Control Plane, bukan workspace operasional Tenant.
        abort_if($user->is_platform_admin, 403,
            'Platform Admin tidak memiliki akses operasional Tenant.');

        $tenantId = $request->session()->get('active_tenant_id');

        if (! $tenantId) {
            $memberships = $user->tenants()
                ->wherePivot('is_active', true)
                ->where('tenants.status', 'active')
                ->get();

            if ($memberships->count() === 1) {
                $tenantId = $memberships->first()->id;
                $request->session()->put('active_tenant_id', $tenantId);
            } else {
                return redirect()->route('tenant.select');
            }
        }

        $tenant = Tenant::query()
            ->whereKey($tenantId)
            ->where('status', 'active')
            ->whereHas('memberships', fn ($membership) => $membership
                ->where('user_id', $user->id)
                ->where('is_active', true))
            ->first();

        if (! $tenant) {
            $request->session()->forget('active_tenant_id');
            abort(403, 'Tenant tidak tersedia atau akses Anda tidak aktif.');
        }

        app(TenantContext::class)->set($tenant);
        view()->share('activeTenant', $tenant);

        return $next($request);
    }
}
