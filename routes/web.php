<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\Platform\TenantManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? (auth()->user()->is_platform_admin ? redirect()->route('platform.dashboard') : redirect()->route('tenant.select'))
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/control/login', [AuthenticatedSessionController::class, 'createPlatform'])->name('platform.login');
    Route::post('/control/login', [AuthenticatedSessionController::class, 'storePlatform'])->name('platform.login.store');
});

Route::middleware(['auth', 'user.active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/pilih-organisasi', [DashboardController::class, 'selectTenant'])->name('tenant.select');
    Route::post('/pilih-organisasi', [DashboardController::class, 'storeTenant'])->name('tenant.select.store');

    Route::prefix('platform')->name('platform.')->middleware('platform.admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'platform'])->name('dashboard');
        Route::get('/tenants', [TenantManagementController::class, 'index'])->name('tenants.index');
        Route::post('/tenants', [TenantManagementController::class, 'store'])->name('tenants.store');
        Route::patch('/tenants/{tenant}/status', [TenantManagementController::class, 'updateStatus'])->name('tenants.status');
    });

    Route::prefix('app')->name('app.')->middleware('tenant.context')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'app'])->name('dashboard');

        Route::prefix('/organisasi')->name('organization.')->middleware('tenant.permission:organization.view')->group(function () {
            Route::get('/', [OrganizationController::class, 'index'])->name('index');
            Route::patch('/tenant', [OrganizationController::class, 'updateTenant'])
                ->middleware('tenant.permission:organization.manage')->name('tenant.update');
            Route::post('/entities', [OrganizationController::class, 'storeEntity'])
                ->middleware('tenant.permission:organization.manage')->name('entities.store');
            Route::post('/business-units', [OrganizationController::class, 'storeBusinessUnit'])
                ->middleware('tenant.permission:organization.manage')->name('business-units.store');
        });
    });
});
