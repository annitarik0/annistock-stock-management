<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * A stale CSRF token (419) sends people somewhere sensible instead of "Page Expired".
 * The CSRF middleware is off in tests, so the handler is called directly.
 */
class ExpiredPageTest extends TestCase
{
    private function expire(string $method, string $uri, array $server = []): TestResponse
    {
        $request = Request::create($uri, $method, [], [], [], $server);
        $request->setLaravelSession($this->app['session.store']);
        $this->app->instance('request', $request);

        return TestResponse::fromBaseResponse(
            $this->app->make(ExceptionHandler::class)->render($request, new TokenMismatchException('CSRF token mismatch.'))
        );
    }

    public function test_an_expired_sign_out_lands_on_the_sign_in_page(): void
    {
        $this->expire('POST', '/logout')->assertRedirect(route('login'))->assertSessionHas('status', 'You are signed out.');
    }

    public function test_an_expired_sign_in_asks_to_sign_in_again(): void
    {
        $this->expire('POST', '/login')->assertRedirect(route('login'))->assertSessionHas('status');
    }

    public function test_an_expired_form_goes_back_with_a_message(): void
    {
        $this->expire('POST', '/orders', ['HTTP_REFERER' => url('/orders/create')])
            ->assertRedirect(url('/orders/create'))
            ->assertSessionHas('error');
    }

    public function test_json_requests_still_get_a_419(): void
    {
        $this->expire('POST', '/orders', ['HTTP_ACCEPT' => 'application/json'])->assertStatus(419);
    }
}
