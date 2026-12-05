<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
                            {--email= : Admin email (defaults to ADMIN_EMAIL in .env)}
                            {--name=Admin : Display name}';

    protected $description = 'Create the first admin account. The password comes from ADMIN_PASSWORD or is generated and shown once. Does nothing once an admin exists.';

    public function handle(): int
    {
        // Only bootstraps an empty install. Further admins are created from the
        // Users page, which asks for the admin's password again.
        if (User::where('role', 'admin')->exists()) {
            $this->info('An admin account already exists, nothing to do. Remove ADMIN_PASSWORD from the environment.');

            return self::SUCCESS;
        }

        $email = $this->option('email') ?: env('ADMIN_EMAIL');

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Give a valid email with --email or set ADMIN_EMAIL in .env.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->warn("A user with {$email} already exists. Use app:reset-admin-password to change the password.");

            return self::FAILURE;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        $validator = Validator::make(['password' => $password], [
            'password' => [Password::min(10)->mixedCase()->numbers()->symbols()],
        ]);

        if (env('ADMIN_PASSWORD') && $validator->fails()) {
            $this->error('ADMIN_PASSWORD is too weak: '.implode(' ', $validator->errors()->all()));

            return self::FAILURE;
        }

        User::create([
            'name' => $this->option('name'),
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
        ]);

        $this->info("Admin created: {$email}");

        if (! env('ADMIN_PASSWORD')) {
            $this->line("Generated password (shown once, store it safely): {$password}");
        } else {
            $this->warn('Remove ADMIN_PASSWORD from the environment now that the admin exists.');
        }

        return self::SUCCESS;
    }
}
