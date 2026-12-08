@extends('layouts.app', ['title' => 'Manajemen Tenant'])

@section('content')
    <div class="mb-7">
        <a href="{{ route('platform.dashboard') }}" class="text-sm text-slate-500 hover:text-slate-900">← Dashboard</a>
        <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-medium text-slate-500">CONTROL CENTER</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Manajemen Tenant</h1>
                <p class="mt-2 text-sm text-slate-500">Daftar organisasi dan akun administrator masing-masing.</p>
            </div>
            <span class="text-sm text-slate-500">{{ $tenants->total() }} tenant terdaftar</span>
        </div>
    </div>

    <section class="mb-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h2 class="font-semibold text-slate-950">Buat tenant baru</h2>
            <p class="mt-1 text-sm text-slate-500">Akun Admin Tenant dibuat dan langsung dihubungkan ke organisasi baru.</p>
        </div>
        <form method="POST" action="{{ route('platform.tenants.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            <div class="md:col-span-2">
                <label for="tenant_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama organisasi</label>
                <input id="tenant_name" name="tenant_name" value="{{ old('tenant_name') }}" required maxlength="150" placeholder="Contoh: PT Contoh Indonesia" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                @error('tenant_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="admin_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Admin Tenant</label>
                <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required maxlength="150" placeholder="Nama administrator" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                @error('admin_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="admin_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email Admin Tenant</label>
                <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required maxlength="255" placeholder="admin@perusahaan.co.id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                @error('admin_email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="admin_password" class="mb-1.5 block text-sm font-medium text-slate-700">Password awal</label>
                <input id="admin_password" name="admin_password" type="password" required minlength="12" autocomplete="new-password" placeholder="Minimal 12 karakter" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                <p class="mt-1 text-xs text-slate-400">Sampaikan password awal secara aman kepada Admin Tenant.</p>
                @error('admin_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700 md:w-auto">Buat tenant</button>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <h2 class="font-semibold text-slate-950">Daftar organisasi</h2>
            <form method="GET" action="{{ route('platform.tenants.index') }}" class="flex gap-2">
                <input name="q" value="{{ $search }}" placeholder="Cari nama atau kode..." class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-900">
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Organisasi</th>
                        <th class="px-5 py-3 font-semibold">Kode tenant</th>
                        <th class="px-5 py-3 font-semibold">Anggota</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tenants as $tenant)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-900">{{ $tenant->name }}</div>
                                <div class="mt-0.5 text-xs text-slate-400">Dibuat {{ $tenant->created_at?->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $tenant->slug }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format($tenant->users_count) }}</td>
                            <td class="px-5 py-4">
                                @if($tenant->status === 'active')
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <form method="POST" action="{{ route('platform.tenants.status', $tenant) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($tenant->status === 'active')
                                        <input type="hidden" name="status" value="suspended">
                                        <button class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50" onclick="return confirm('Nonaktifkan tenant ini? Pengguna tidak dapat masuk ke workspace.')">Nonaktifkan</button>
                                    @else
                                        <input type="hidden" name="status" value="active">
                                        <button class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Aktifkan</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada tenant. Buat tenant pertama melalui formulir di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tenants->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $tenants->links() }}</div>
        @endif
    </section>
@endsection
