@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="mb-8">
        <p class="text-sm font-medium text-slate-500">Ringkasan organisasi</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-slate-500">Ruang kerja {{ $tenant->name }}.</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-sm text-slate-500">Organisasi aktif</div>
            <div class="mt-2 text-lg font-semibold">{{ $tenant->name }}</div>
            <a href="{{ route('tenant.select') }}" class="mt-4 inline-flex text-sm font-medium text-blue-700 hover:underline">Ganti organisasi</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-sm text-slate-500">Entity</div>
            <div class="mt-2 text-3xl font-semibold">{{ $tenant->entities()->count() }}</div>
            <p class="mt-1 text-xs text-slate-500">Badan usaha terdaftar</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-sm text-slate-500">Business Unit</div>
            <div class="mt-2 text-3xl font-semibold">{{ \App\Models\BusinessUnit::where('tenant_id', $tenant->id)->count() }}</div>
            <p class="mt-1 text-xs text-slate-500">Unit operasional terdaftar</p>
        </div>
    </div>
    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-6">
        <h2 class="font-semibold">Workspace siap dikembangkan</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Fondasi identitas, organisasi, dan hak akses sudah disiapkan. Modul bisnis akan dibangun mengikuti batas domain dan standar yang sama.</p>
    </div>
@endsection
