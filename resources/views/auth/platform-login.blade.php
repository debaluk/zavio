<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Control Platform · ZAVIO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-10">
    <main class="w-full max-w-md">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-xl font-black text-slate-950">Z</div>
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">Platform Control</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-wide text-white">ZAVIO Control</h1>
            <p class="mt-2 text-sm text-slate-400">Login khusus pengelola platform</p>
        </div>
        <form method="POST" action="{{ route('platform.login.store') }}" class="space-y-5 rounded-2xl bg-white p-7 shadow-2xl">
            @csrf
            <div>
                <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email Platform Admin</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                @error('email')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Ingat saya</label>
            <button class="w-full rounded-xl bg-slate-950 px-4 py-3 font-semibold text-white hover:bg-slate-700">Masuk Control</button>
        </form>
        <p class="mt-6 text-center text-xs text-slate-500"><a href="{{ route('login') }}" class="hover:text-white">Login pengguna Tenant</a></p>
    </main>
</body>
</html>
