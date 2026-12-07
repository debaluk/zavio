<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $tenantId = app(TenantContext::class)->id();

        abort_unless($tenantId && $request->user()?->hasPermission($permission, $tenantId), 403,
            'Anda tidak memiliki hak akses untuk tindakan ini.');

        return $next($request);
    }
}
