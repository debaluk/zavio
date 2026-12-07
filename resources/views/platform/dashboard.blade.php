@extends('layouts.app', ['title' => 'Dashboard Platform'])

@section('content')
    <div class="mb-8">
        <p class="text-sm font-medium text-slate-500">Platform management</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Dashboard Pengelola Platform</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola layanan ZAVIO dan organisasi pelanggan dari satu tempat.</p>
    </div>
    <div class="mb-6">
        <a href="{{ route('tenant.select') }}" class="inline-flex items-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Masuk ke organisasi →</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <p class="text-sm text-slate-500">Total organisasi</p><p class="mt-3 text-3xl font-semibold">{{ number_format($tenantCount) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <p class="text-sm text-slate-500">Organisasi aktif</p><p class="mt-3 text-3xl font-semibold">{{ number_format($activeTenantCount) }}</p>
        </div>
    </div>
    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-6">
        <h2 class="font-semibold">Ruang pengelolaan platform</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Pemisahan akses sudah disiapkan. Provisioning tenant, paket langganan, database registry, dan audit platform menjadi pekerjaan iterasi berikutnya.</p>
    </div>
@endsection
