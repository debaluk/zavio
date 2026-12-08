<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ZAVIO' }} · ZAVIO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="hidden w-64 shrink-0 border-r border-slate-200 bg-white lg:flex lg:flex-col">
            <div class="flex h-16 items-center gap-3 border-b border-slate-100 px-6">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-white">Z</div>
                <div><div class="font-semibold tracking-wide text-slate-950">ZAVIO</div><div class="text-xs text-slate-500">{{ auth()->user()->is_platform_admin ? 'Platform Control' : 'Enterprise workspace' }}</div></div>
            </div>
            <nav class="flex-1 space-y-1 p-4 text-sm">
                @if(auth()->user()->is_platform_admin)
                    <div class="px-3 pb-2 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Control Center</div>
                    <a href="{{ route('platform.dashboard') }}" class="block rounded-lg px-3 py-2.5 font-medium text-slate-700 hover:bg-slate-50">Dashboard</a>
                    <a href="{{ route('platform.tenants.index') }}" class="block rounded-lg px-3 py-2.5 font-medium text-slate-700 hover:bg-slate-50">Manajemen Tenant</a>
                @else
                    <div class="px-3 pb-2 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace</div>
                    <a href="{{ route('app.dashboard') }}" class="block rounded-lg px-3 py-2.5 font-medium text-slate-700 hover:bg-slate-50">Dashboard</a>
                    <a href="{{ route('tenant.select') }}" class="block rounded-lg px-3 py-2.5 text-slate-600 hover:bg-slate-50">Ganti organisasi</a>
                    @if(session('active_tenant_id') && auth()->user()->hasPermission('organization.view', session('active_tenant_id')))
                        <a href="{{ route('app.organization.index') }}" class="block rounded-lg px-3 py-2.5 text-slate-600 hover:bg-slate-50">Pengaturan organisasi</a>
                    @endif
                    <div class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-400">Modul</div>
                    @foreach(['Master Data', 'Penjualan', 'Pembelian', 'Persediaan', 'Keuangan', 'Akuntansi', 'Laporan'] as $menu)
                        <div class="rounded-lg px-3 py-2.5 text-slate-400">{{ $menu }} <span class="float-right text-xs">Segera</span></div>
                    @endforeach
                @endif
            </nav>
            <div class="border-t border-slate-100 p-4 text-xs text-slate-500">ZAVIO · Modular ERP</div>
        </aside>
        <main class="min-w-0 flex-1">
            <header class="flex min-h-16 flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-8">
                <div class="font-medium text-slate-700">{{ auth()->user()->is_platform_admin ? 'Platform Management' : ($activeTenant->name ?? 'Workspace') }}</div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Keluar</button>
                    </form>
                </div>
                <nav class="flex w-full gap-2 overflow-x-auto text-sm lg:hidden">
                    @if(auth()->user()->is_platform_admin)
                        <a href="{{ route('platform.dashboard') }}" class="whitespace-nowrap rounded-lg bg-slate-100 px-3 py-2">Dashboard</a>
                        <a href="{{ route('platform.tenants.index') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-slate-600">Manajemen Tenant</a>
                    @else
                        <a href="{{ route('app.dashboard') }}" class="whitespace-nowrap rounded-lg bg-slate-100 px-3 py-2">Dashboard</a>
                        <a href="{{ route('tenant.select') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-slate-600">Ganti organisasi</a>
                    @endif
                </nav>
            </header>
            <div class="p-4 sm:p-8">
                @if(session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
