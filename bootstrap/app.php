<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePlatformAdministrator;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureTenantPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'user.active' => EnsureActiveUser::class,
            'platform.admin' => EnsurePlatformAdministrator::class,
            'tenant.context' => EnsureTenantContext::class,
            'tenant.permission' => EnsureTenantPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
