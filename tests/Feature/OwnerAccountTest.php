<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerAccountTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'admin', 'password' => 'Secret-pass-123!']);
    }

    public function test_the_first_admin_becomes_the_only_owner(): void
    {
        $owner = $this->owner();
        $second = User::factory()->create(['role' => 'admin']);

        $this->assertTrue($owner->fresh()->isOwner());
        $this->assertFalse($second->fresh()->isOwner());
    }

    public function test_another_admin_cannot_delete_edit_or_demote_the_owner(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->delete(route('users.destroy', $owner))->assertSessionHas('error');
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->get(route('users.edit', $owner))->assertForbidden();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->put(route('users.update', $owner), ['name' => 'X', 'email' => $owner->email, 'role' => 'employee'])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'admin', 'is_owner' => true]);
    }

    public function test_the_owner_cannot_delete_or_demote_themself(): void
    {
        $owner = $this->owner();
        User::factory()->create(['role' => 'admin']);

        $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'Secret-pass-123!'])->assertSessionHas('error');
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])->put(route('users.update', $owner), ['name' => $owner->name, 'email' => $owner->email, 'role' => 'employee'])->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'admin']);
    }

    public function test_the_model_refuses_to_delete_the_owner(): void
    {
        $owner = $this->owner();

        $this->expectException(\LogicException::class);
        $owner->delete();
    }

    public function test_other_admins_can_still_be_deleted(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])->delete(route('users.destroy', $admin))->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
    }
}
