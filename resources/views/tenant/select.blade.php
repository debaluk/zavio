<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Organisasi · ZAVIO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 px-4 py-12">
    <main class="mx-auto max-w-2xl">
        <div class="mb-8">
            <div class="text-sm font-semibold tracking-widest text-slate-500">ZAVIO WORKSPACE</div>
            <h1 class="mt-2 text-2xl font-semibold">Pilih organisasi</h1>
            <p class="mt-2 text-sm text-slate-500">Pilih organisasi yang ingin Anda kelola. Akses mengikuti hak yang diberikan administrator.</p>
        </div>
        <div class="space-y-3">
            @forelse($tenants as $tenant)
                <form method="POST" action="{{ route('tenant.select.store') }}">
                    @csrf
                    <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
                    <button class="flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 text-left hover:border-slate-400 hover:shadow-sm">
                        <span><span class="block font-semibold">{{ $tenant->name }}</span><span class="mt-1 block text-xs text-slate-500">{{ $tenant->slug }}</span></span>
                        <span class="text-sm font-medium text-blue-700">Masuk →</span>
                    </button>
                </form>
            @empty
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada organisasi yang terhubung dengan akun Anda. Hubungi pengelola platform.</div>
            @endforelse
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">@csrf<button class="text-sm text-slate-500 hover:text-slate-900">Keluar dari akun</button></form>
    </main>
</body>
</html>
