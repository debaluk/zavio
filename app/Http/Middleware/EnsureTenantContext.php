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

        $tenantId = $request->session()->get('active_tenant_id');

        if (! $tenantId) {
            $memberships = $user->tenants()->wherePivot('is_active', true)->get();

            if ($memberships->count() === 1) {
                $tenantId = $memberships->first()->id;
                $request->session()->put('active_tenant_id', $tenantId);
            } else {
                return redirect()->route('tenant.select');
            }
        }

        // Tenant admin boleh berpindah konteks untuk dukungan; user biasa harus anggota aktif.
        $query = Tenant::query()->whereKey($tenantId)->where('status', 'active');
        if (! $user->is_platform_admin) {
            $query->whereHas('memberships', fn ($membership) => $membership
                ->where('user_id', $user->id)->where('is_active', true));
        }

        $tenant = $query->first();
        if (! $tenant) {
            $request->session()->forget('active_tenant_id');
            abort(403, 'Tenant tidak tersedia atau akses Anda tidak aktif.');
        }

        app(TenantContext::class)->set($tenant);
        view()->share('activeTenant', $tenant);

        return $next($request);
    }
}
