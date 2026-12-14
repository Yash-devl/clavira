<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_baseline_hardening_headers_are_sent(): void
    {
        $this->makeProduct();

        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    /**
     * The one header here that can silently delete a feature. JewelleryTryOn.jsx
     * calls getUserMedia; a Permissions-Policy that omits camera, or sets
     * camera=(), turns the try-on into a permission error with nothing in the
     * server logs to explain it.
     */
    public function test_the_permissions_policy_still_allows_the_try_on_camera(): void
    {
        $this->makeProduct();

        $policy = $this->get('/')->assertOk()->headers->get('Permissions-Policy');

        $this->assertStringContainsString('camera=(self)', $policy);
        $this->assertStringContainsString('microphone=()', $policy);
    }

    /**
     * The host already sends `Content-Security-Policy: upgrade-insecure-requests`
     * in front of the app, and browsers enforce the INTERSECTION of every CSP on a
     * response - so an app-level policy combines with that one instead of
     * replacing it. Adding one needs the origin inventory in the deploy doc, not
     * a guess.
     */
    public function test_no_app_level_csp_is_sent(): void
    {
        $this->makeProduct();

        $this->get('/')->assertOk()->assertHeaderMissing('Content-Security-Policy');
    }
}
