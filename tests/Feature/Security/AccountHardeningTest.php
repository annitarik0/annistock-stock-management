<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S9 sessions after a password change, S10 admin bootstrap command. */
class AccountHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_sessions_are_signed_out_after_a_password_change(): void
    {
        $user = User::factory()->create();
        $oldRemember = $user->remember_token;
        $oldHash = auth()->guard('web')->hashPasswordForCookie($user->password);

        // Before the change, a session holding this hash is fine.
        $this->actingAs($user)->withSession(['password_hash_web' => $oldHash])->get('/dashboard')->assertOk();
        $this->flushSession();

        // Session A changes the password.
        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'N3w-Passw0rd!x',
            'password_confirmation' => 'N3w-Passw0rd!x',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame($oldRemember, $user->remember_token);

        // Session B still carries the hash of the old password.
        $this->flushSession();
        $this->actingAs($user)
            ->withSession(['password_hash_web' => $oldHash])
            ->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_the_session_that_changed_the_password_stays_signed_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->put('/password', [
            'current_password' => 'password',
            'password' => 'N3w-Passw0rd!x',
            'password_confirmation' => 'N3w-Passw0rd!x',
        ])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_password_reset_rotates_the_remember_token(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $old = $user->remember_token;

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->put(route('users.update', $user), [
                'name' => $user->name, 'email' => $user->email, 'role' => 'employee',
                'password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Str0ng-Passw0rd!',
            ])->assertRedirect(route('users.index'));

        $this->assertNotSame($old, $user->fresh()->remember_token);
    }

    public function test_create_admin_does_nothing_once_an_admin_exists(): void
    {
        User::factory()->admin()->create();

        $this->artisan('app:create-admin', ['--email' => 'second@example.com'])->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_create_admin_refuses_a_weak_admin_password(): void
    {
        $_ENV['ADMIN_PASSWORD'] = $_SERVER['ADMIN_PASSWORD'] = 'password';
        putenv('ADMIN_PASSWORD=password');

        try {
            $this->artisan('app:create-admin', ['--email' => 'boss@example.com'])->assertFailed();
            $this->assertDatabaseMissing('users', ['email' => 'boss@example.com']);
        } finally {
            unset($_ENV['ADMIN_PASSWORD'], $_SERVER['ADMIN_PASSWORD']);
            putenv('ADMIN_PASSWORD');
        }
    }

    public function test_create_admin_creates_the_first_admin(): void
    {
        $this->artisan('app:create-admin', ['--email' => 'boss@example.com'])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'boss@example.com', 'role' => 'admin', 'is_owner' => true]);
    }
}
