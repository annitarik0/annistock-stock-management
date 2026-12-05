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
        $this->assertStringContainsString("script-src 'self';", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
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

    public function test_hsts_lasts_two_years_without_preload(): void
    {
        $hsts = $this->get('https://localhost/login')->headers->get('Strict-Transport-Security');

        $this->assertSame('max-age=63072000; includeSubDomains', $hsts);
    }

    public function test_static_server_configs_match_the_middleware(): void
    {
        foreach ([public_path('.htaccess'), base_path('docker/Caddyfile')] as $file) {
            $text = file_get_contents($file);
            $this->assertStringNotContainsString('unsafe-eval', $text, $file);
            $this->assertStringContainsString('max-age=63072000; includeSubDomains', $text, $file);
        }
    }

    public function test_security_txt_is_published(): void
    {
        $txt = file_get_contents(public_path('.well-known/security.txt'));

        $this->assertMatchesRegularExpression('#^Contact: https://github\.com/annitarik0/annistock-stock-management/security/advisories/new$#m', $txt);
        $this->assertMatchesRegularExpression('/^Expires: \d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?Z$/m', $txt);
        $this->assertMatchesRegularExpression('/^Canonical: https:\/\/annistock\.alwaysdata\.net\/\.well-known\/security\.txt$/m', $txt);
        $this->assertMatchesRegularExpression('/^Preferred-Languages: en, fr$/m', $txt);

        preg_match('/^Expires: (.+)$/m', $txt, $m);
        $this->assertTrue(now()->lt(\Carbon\Carbon::parse($m[1])), 'security.txt has expired');
    }
}
