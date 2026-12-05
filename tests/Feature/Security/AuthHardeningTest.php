<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S5 reset-password enumeration and throttle, S6 password re-check, S7 log mailer. */
class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function resetAttempt(string $email)
    {
        return $this->from('/reset-password/x')->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => $email,
            'password' => 'New-Passw0rd!',
            'password_confirmation' => 'New-Passw0rd!',
        ]);
    }

    public function test_reset_password_gives_the_same_error_for_known_and_unknown_emails(): void
    {
        $user = User::factory()->create();

        $known = $this->resetAttempt($user->email)->assertSessionHasErrors('email');
        $knownMessage = session('errors')->first('email');

        $this->resetAttempt('nobody@example.com')->assertSessionHasErrors('email');
        $unknownMessage = session('errors')->first('email');

        $this->assertSame($knownMessage, $unknownMessage);
    }

    public function test_reset_password_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->resetAttempt('nobody@example.com');
        }

        $this->resetAttempt('nobody@example.com')->assertStatus(429);
    }

    public function test_password_reset_by_email_is_off_with_the_log_mailer(): void
    {
        config(['auth.reset_by_email' => false]);
        $user = User::factory()->create();

        $this->get('/forgot-password')->assertOk()->assertSee('Ask an administrator')->assertDontSee('Send reset link');
        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();
        $this->get('/reset-password/abc')->assertNotFound();
        $this->resetAttempt($user->email)->assertNotFound();
    }

    public function test_the_reset_flag_follows_the_mailer(): void
    {
        $original = [$_SERVER['MAIL_MAILER'] ?? null, $_ENV['MAIL_MAILER'] ?? null];
        $withMailer = function (string $mailer) {
            $_SERVER['MAIL_MAILER'] = $_ENV['MAIL_MAILER'] = $mailer;
            putenv("MAIL_MAILER={$mailer}");

            return (require config_path('auth.php'))['reset_by_email'];
        };

        try {
            $this->assertFalse($withMailer('log'));
            $this->assertTrue($withMailer('smtp'));
        } finally {
            [$_SERVER['MAIL_MAILER'], $_ENV['MAIL_MAILER']] = $original;
            putenv('MAIL_MAILER='.$original[0]);
        }
    }

    public function test_admin_user_management_needs_a_recent_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($admin)->get(route('users.create'))->assertRedirect(route('password.confirm'));
        $this->actingAs($admin)->get(route('users.edit', $employee))->assertRedirect(route('password.confirm'));
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Admin', 'email' => 'new@example.com', 'role' => 'admin',
            'password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertRedirect(route('password.confirm'));
        $this->actingAs($admin)->delete(route('users.destroy', $employee))->assertRedirect(route('password.confirm'));

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
        $this->assertNotNull($employee->fresh());

        // Index and profile pages stay reachable without confirming.
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.show', $employee))->assertOk();
    }

    public function test_admin_can_manage_users_after_confirming_the_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('password.confirm'), ['password' => 'password'])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Admin', 'email' => 'new@example.com', 'role' => 'admin',
            'password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'admin']);
    }
}
