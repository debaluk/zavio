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
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white">Z</div>
                <div><div class="font-semibold tracking-wide">ZAVIO</div><div class="text-xs text-slate-500">Enterprise workspace</div></div>
            </div>
            <nav class="flex-1 space-y-1 p-4 text-sm">
                <div class="px-3 pb-2 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace</div>
                <a href="{{ auth()->user()->is_platform_admin ? route('platform.dashboard') : route('app.dashboard') }}" class="flex items-center rounded-lg bg-slate-100 px-3 py-2.5 font-medium text-slate-900">Dashboard</a>
                @if(!auth()->user()->is_platform_admin)
                    <a href="{{ route('tenant.select') }}" class="flex items-center rounded-lg px-3 py-2.5 text-slate-600 hover:bg-slate-50">Ganti organisasi</a>
                    @if(session('active_tenant_id') && auth()->user()->hasPermission('organization.view', session('active_tenant_id')))
                        <a href="{{ route('app.organization.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-slate-600 hover:bg-slate-50">Pengaturan organisasi</a>
                    @endif
                @endif
                <div class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-400">Aplikasi</div>
                @foreach(['Master Data', 'Penjualan', 'Pembelian', 'Persediaan', 'Keuangan', 'Akuntansi', 'Laporan'] as $menu)
                    <div class="rounded-lg px-3 py-2.5 text-slate-400">{{ $menu }} <span class="float-right text-xs">Segera</span></div>
                @endforeach
            </nav>
            <div class="border-t border-slate-100 p-4 text-xs text-slate-500">ZAVIO · Modular ERP</div>
        </aside>
        <main class="min-w-0 flex-1">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-5 sm:px-8">
                <div class="font-medium text-slate-700">{{ $activeTenant->name ?? 'Platform Management' }}</div>
                <div class="flex items-center gap-4">
                    <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Keluar</button>
                    </form>
                </div>
            </header>
            <div class="p-5 sm:p-8">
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
