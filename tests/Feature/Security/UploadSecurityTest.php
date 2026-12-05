<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** S1: profile uploads only accept real images and are stored with an image extension. */
class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_profile_update_rejects_an_html_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'image' => UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>'),
        ])->assertSessionHasErrors('image');

        $this->assertNull($user->fresh()->image);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_update_rejects_an_svg_file(): void
    {
        $user = User::factory()->create();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'image' => UploadedFile::fake()->createWithContent('x.svg', $svg),
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_photo_upload_rejects_a_php_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/update-image', [
            'image' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_valid_image_is_stored_with_an_image_extension(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/update-image', [
            'image' => UploadedFile::fake()->image('me.png', 40, 40),
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $image = $user->fresh()->image;
        $this->assertMatchesRegularExpression('#^storage/profile_images/[A-Za-z0-9]{40}\.png$#', $image);
        Storage::disk('public')->assertExists(substr($image, strlen('storage/')));
    }

    public function test_a_disguised_file_is_named_after_its_real_type(): void
    {
        $user = User::factory()->create();

        // A real PNG named like a script still ends up as .png.
        $png = UploadedFile::fake()->image('avatar.png', 10, 10);
        $file = new UploadedFile($png->getPathname(), 'avatar.php.png', 'image/png', null, true);

        $this->actingAs($user)->post('/profile/update-image', ['image' => $file])->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.png', $user->fresh()->image);
        $this->assertStringNotContainsString('php', $user->fresh()->image);
    }

    public function test_the_uploads_folder_ships_an_htaccess_that_only_serves_images(): void
    {
        $htaccess = file_get_contents(storage_path('app/public/.htaccess'));

        $this->assertStringContainsString('Require all denied', $htaccess);
        $this->assertStringContainsString('php_flag engine off', $htaccess);
        $this->assertMatchesRegularExpression('/FilesMatch .*jpe\?g\|png\|gif\|webp/', $htaccess);
    }
}
