<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('PlatformAdminSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        $settings = config('zavio.bootstrap.platform_admin', []);
        $email = trim((string) ($settings['email'] ?? ''));
        $password = (string) ($settings['password'] ?? '');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'Set ZAVIO_PLATFORM_ADMIN_EMAIL dan ZAVIO_PLATFORM_ADMIN_PASSWORD pada .env sebelum menjalankan seeder.'
            );
        }

        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists && ! $user->is_platform_admin) {
            throw new RuntimeException(
                'Email Platform Admin sudah digunakan oleh akun non-platform. Gunakan email bootstrap yang berbeda.'
            );
        }

        $user->name = (string) ($settings['name'] ?: 'ZAVIO Platform Admin');
        $user->password = $password;
        $user->is_platform_admin = true;

        if (! $user->exists) {
            $user->is_active = true;
        }

        $user->save();
    }
}
