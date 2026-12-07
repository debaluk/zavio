@extends('layouts.app', ['title' => 'Pengaturan Organisasi'])

@section('content')
    <div class="mb-7">
        <p class="text-sm font-medium text-slate-500">Pengaturan</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Organisasi</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola identitas organisasi, badan usaha, dan unit operasional.</p>
    </div>

    @if($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Periksa kembali data yang dimasukkan:</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">Identitas organisasi</h2>
        <p class="mt-1 text-sm text-slate-500">Logo organisasi digunakan sebagai identitas umum dan kop laporan konsolidasi.</p>
        <form method="POST" action="{{ route('app.organization.tenant.update') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
            @csrf
            @method('PATCH')
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama organisasi</label>
                <input name="name" value="{{ old('name', $tenant->name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Logo (PNG/JPG/WebP, maks. 2 MB)</label>
                <input name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @error('logo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
        </form>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Tambah Entity</h2>
            <p class="mt-1 text-sm text-slate-500">Daftarkan badan hukum/perusahaan di organisasi ini.</p>
            <form method="POST" action="{{ route('app.organization.entities.store') }}" enctype="multipart/form-data" class="mt-5 space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">Kode Entity</label><input name="code" required maxlength="30" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="PT-SURYA"></div>
                    <div><label class="mb-1 block text-sm font-medium">Nama Entity</label><input name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="PT Surya"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Nama legal</label><input name="legal_name" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-sm font-medium">NPWP</label><input name="tax_number" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-sm font-medium">Alamat</label><textarea name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea></div>
                <div><label class="mb-1 block text-sm font-medium">Logo Entity (opsional)</label><input name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
                <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Tambah Entity</button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Tambah Business Unit</h2>
            <p class="mt-1 text-sm text-slate-500">Setiap unit berada di bawah satu Entity dan memiliki satu jenis bisnis utama.</p>
            @if($entities->isNotEmpty())
            <form method="POST" action="{{ route('app.organization.business-units.store') }}" enctype="multipart/form-data" class="mt-5 space-y-3">
                @csrf
                <div><label class="mb-1 block text-sm font-medium">Entity</label><select name="entity_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"><option value="">Pilih Entity</option>@foreach($entities as $entity)<option value="{{ $entity->id }}">{{ $entity->code }} — {{ $entity->name }}</option>@endforeach</select></div>
                <div><label class="mb-1 block text-sm font-medium">Jenis bisnis</label><select name="business_type_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"><option value="">Pilih jenis bisnis</option>@foreach($businessTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">Kode Unit</label><input name="code" required maxlength="30" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="KLINIK-A"></div>
                    <div><label class="mb-1 block text-sm font-medium">Nama Unit</label><input name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" placeholder="Klinik A"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Alamat</label><textarea name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea></div>
                <div><label class="mb-1 block text-sm font-medium">Logo Business Unit (opsional)</label><input name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
                <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Tambah Business Unit</button>
            </form>
            @else
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Penambahan Business Unit memerlukan akses ke Entity induk.</p>
            @endif
        </section>
    </div>


    @if($businessUnits->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">Business Unit dengan akses langsung</h2>
            <p class="mt-1 text-sm text-slate-500">Unit berikut dapat diakses tanpa membuka data tingkat Entity induknya.</p>
            <div class="mt-4 space-y-2">
                @foreach($businessUnits as $unit)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-3 text-sm">
                        <div>
                            <div class="font-medium">{{ $unit->code }} — {{ $unit->name }}</div>
                            <div class="mt-1 text-xs text-slate-500">Entity: {{ $unit->entity->code }} — {{ $unit->entity->name }}</div>
                        </div>
                        <span class="text-xs text-slate-500">{{ $unit->businessType->name }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">Struktur Entity dan Business Unit</h2>
        <div class="mt-4 space-y-4">
            @forelse($entities as $entity)
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="font-semibold">{{ $entity->code }} — {{ $entity->name }}</div>
                    @if($entity->legal_name)<div class="mt-1 text-xs text-slate-500">{{ $entity->legal_name }}</div>@endif
                    <div class="mt-3 space-y-2">
                        @forelse($entity->businessUnits as $unit)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                <span>{{ $unit->code }} — {{ $unit->name }}</span>
                                <span class="text-xs text-slate-500">{{ $unit->businessType->name }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Belum ada Business Unit.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada Entity. Tambahkan Entity terlebih dahulu.</p>
            @endforelse
        </div>
    </section>
@endsection
