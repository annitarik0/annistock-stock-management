<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S2 host header, S4 security headers, S11 CORS. */
class HttpHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_forwarded_host_header_does_not_change_generated_links(): void
    {
        $html = $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])
            ->get('/login')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('evil.example', $html);
    }

    public function test_forwarded_proto_is_still_trusted(): void
    {
        $response = $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/login');

        $response->assertHeader('Strict-Transport-Security');
    }

    public function test_production_forces_the_app_url_as_root(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://annistock.example']);
        (new \App\Providers\AppServiceProvider($this->app))->boot();

        $this->assertSame('https://annistock.example/login', route('login'));
    }

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_views_have_no_inline_event_handlers(): void
    {
        $offenders = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($it as $file) {
            if ($file->isFile() && preg_match('/\son(submit|click|change|load|input|error)\s*=/i', file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getPathname();
            }
        }

        $this->assertSame([], $offenders, 'Inline handlers are blocked by the CSP; use data attributes.');
    }

    public function test_api_search_does_not_allow_other_origins(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeaders(['Origin' => 'https://evil.example'])
            ->getJson('/api/search?q=ab')
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->withHeaders(['Origin' => 'https://evil.example', 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/search')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
