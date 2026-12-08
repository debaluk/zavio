@extends('layouts.app', ['title' => 'Pengaturan Organisasi'])

@section('content')
    <div class="mb-7">
        <p class="text-sm font-medium text-slate-500">Pengaturan</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Organisasi</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola identitas organisasi dan unit operasional.</p>
    </div>

    @if(session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Periksa kembali data yang dimasukkan:</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($canManageOrganization)
        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Identitas organisasi</h2>
            <form method="POST" action="{{ route('app.organization.tenant.update') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
                @csrf
                @method('PATCH')
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama organisasi</label>
                    <input name="name" value="{{ old('name', $tenant->name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Logo (PNG/JPG/WebP, maks. 2 MB)</label>
                    <input name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
            </form>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Tambah Unit</h2>
            <p class="mt-1 text-sm text-slate-500">Unit dapat langsung dibuat. Entity akuntansi disiapkan otomatis oleh sistem.</p>
            <form method="POST" action="{{ route('app.organization.business-units.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Jenis bisnis</label>
                    <select name="business_type_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">Pilih jenis bisnis</option>
                        @foreach($businessTypes as $type)<option value="{{ $type->id }}" @selected(old('business_type_id') === $type->id)>{{ $type->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Kode Unit</label>
                    <input name="code" value="{{ old('code') }}" required maxlength="30" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="UNIT-01">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Nama Unit</label>
                    <input name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="Nama Unit">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Alamat</label>
                    <input name="address" value="{{ old('address') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="Alamat (opsional)">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Logo Unit (opsional)</label>
                    <input name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end"><button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Tambah Unit</button></div>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">Daftar Unit</h2>
        <div class="mt-4 space-y-3">
            @forelse($businessUnits as $unit)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4">
                    <div>
                        <div class="font-semibold">{{ $unit->code }} — {{ $unit->name }}</div>
                        <div class="mt-1 text-sm text-slate-500">{{ $unit->businessType->name }} · {{ $unit->memberships_count }} pengguna</div>
                    </div>
                    <span class="text-xs text-slate-500">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada Unit.</p>
            @endforelse
        </div>
    </section>

    @if($canManageOrganization)
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Tambah Pengguna Unit</h2>
            <p class="mt-1 text-sm text-slate-500">Satu akun pengguna hanya dapat ditetapkan ke satu Unit dalam Tenant ini.</p>
            <form method="POST" action="{{ route('app.organization.users.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
                @csrf
                <div><label class="mb-1 block text-sm font-medium">Nama</label><input name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-sm font-medium">Email login</label><input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-sm font-medium">Password awal (min. 12 karakter)</label><input type="password" name="password" required minlength="12" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Unit</label>
                    <select name="business_unit_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">Pilih Unit</option>
                        @foreach($businessUnits as $unit)<option value="{{ $unit->id }}" @selected(old('business_unit_id') === $unit->id)>{{ $unit->code }} — {{ $unit->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Role</label>
                    <select name="role_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">Pilih Role</option>
                        @foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id') === $role->id)>{{ $role->name }}</option>@endforeach
                    </select>
                    @if($roles->isEmpty())<p class="mt-1 text-xs text-amber-700">Buat role terlebih dahulu sebelum menambahkan pengguna.</p>@endif
                </div>
                <div class="flex items-end"><button @disabled($businessUnits->isEmpty() || $roles->isEmpty()) class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-40">Buat Pengguna</button></div>
            </form>
        </section>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Pengguna dan Unit</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b text-slate-500"><th class="py-2 pr-4 font-medium">Nama</th><th class="py-2 pr-4 font-medium">Email</th><th class="py-2 pr-4 font-medium">Unit</th><th class="py-2 font-medium">Status</th></tr></thead>
                    <tbody>
                        @forelse($memberships as $membership)
                            <tr class="border-b last:border-0">
                                <td class="py-3 pr-4 font-medium">{{ $membership->user->name }}</td>
                                <td class="py-3 pr-4">{{ $membership->user->email }}</td>
                                <td class="py-3 pr-4">{{ $membership->businessUnit?->name ?? 'Admin Tenant' }}</td>
                                <td class="py-3">{{ $membership->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-slate-500">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
\n@endsection
