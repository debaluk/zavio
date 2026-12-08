<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function createPlatform()
    {
        return view('auth.platform-login');
    }

    public function storePlatform(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password tidak sesuai.']);
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (! $user->is_active || ! $user->is_platform_admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Akun ini tidak memiliki akses Control Platform.']);
        }

        $request->session()->forget('active_tenant_id');

        return redirect()->route('platform.dashboard');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password tidak sesuai.']);
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            abort(403, 'Akun Anda sedang tidak aktif.');
        }

        if ($user->is_platform_admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Gunakan halaman login Control Platform.']);
        }

        $tenants = $user->tenants()
            ->wherePivot('is_active', true)
            ->where('tenants.status', 'active')
            ->get();

        if ($tenants->count() === 1) {
            $request->session()->put('active_tenant_id', $tenants->first()->id);
            return redirect()->route('app.dashboard');
        }

        return redirect()->route('tenant.select');
    }

    public function destroy(Request $request)
    {
        $isPlatformAdmin = $request->user()?->is_platform_admin ?? false;

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isPlatformAdmin ? 'platform.login' : 'login');
    }
}
