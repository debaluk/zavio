@extends('layouts.app', ['title' => 'Dashboard Platform'])

@section('content')
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-medium text-slate-500">CONTROL CENTER</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Dashboard Platform</h1>
            <p class="mt-2 text-sm text-slate-500">Ringkasan dan pengelolaan organisasi pelanggan ZAVIO.</p>
        </div>
        <a href="{{ route('platform.tenants.index') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Kelola tenant <span class="ml-2">→</span></a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Total tenant</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($tenantCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">Seluruh organisasi terdaftar</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Tenant aktif</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-emerald-700">{{ number_format($activeTenantCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">Dapat mengakses workspace</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:col-span-2 xl:col-span-1">
            <p class="text-sm text-slate-500">Tenant nonaktif</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-amber-700">{{ number_format($tenantCount - $activeTenantCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">Akses workspace ditangguhkan</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="font-semibold text-slate-950">Manajemen tenant</h2>
                <p class="mt-1 text-sm text-slate-500">Buat organisasi, daftarkan Admin Tenant, dan atur status akses.</p>
            </div>
            <a href="{{ route('platform.tenants.index') }}" class="text-sm font-semibold text-slate-800 hover:underline">Buka manajemen tenant →</a>
        </div>
    </div>
@endsection
