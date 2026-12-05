<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 * With no password set, a random one is generated and printed once.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@annistock.test');

        if (User::where('email', $email)->exists() || User::where('role', 'admin')->exists()) {
            $this->command?->info('An admin already exists, skipped.');

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        if (env('ADMIN_PASSWORD') && Validator::make(['p' => $password], ['p' => [Password::min(10)->mixedCase()->numbers()->symbols()]])->fails()) {
            throw new \RuntimeException('ADMIN_PASSWORD is too weak: use 10+ characters with mixed case, a number and a symbol.');
        }

        User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
        ]);

        $this->command?->info("Admin created: {$email}");
        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Generated password (shown once): {$password}");
        }
    }
}
