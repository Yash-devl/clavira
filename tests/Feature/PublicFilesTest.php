<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Cloud server's web root publishes only /build and /images, so these files
 * reach the browser through a route instead. Each assertion is something a browser
 * enforces: a service worker served as HTML is refused, and so is wasm without
 * application/wasm - both failed silently on the first release to that server.
 */
class PublicFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_unpublished_public_file_is_served_with_the_type_browsers_require(): void
    {
        $cases = [
            '/sw.js' => 'text/javascript',
            '/offline.html' => 'text/html',
            '/manifest.webmanifest' => 'application/manifest+json',
            '/models/tryon/lr-0001.glb' => 'model/gltf-binary',
            '/models/hand_landmarker.task' => 'application/octet-stream',
            '/mediapipe/wasm/vision_wasm_internal.wasm' => 'application/wasm',
        ];

        foreach ($cases as $url => $type) {
            $response = $this->get($url);
            $response->assertOk();
            // Compare the media type only: the framework appends "; charset=utf-8" to text types.
            $this->assertSame($type, trim(strtok((string) $response->headers->get('Content-Type'), ';')), $url);
            $this->assertSame(
                filesize(public_path(ltrim($url, '/'))),
                (int) $response->headers->get('Content-Length'),
                "$url must be the file itself, not the SPA shell",
            );
        }
    }

    public function test_the_service_worker_is_never_cached_but_the_camera_runtime_is(): void
    {
        $this->assertStringContainsString('no-cache', $this->get('/sw.js')->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=604800', $this->get('/models/hand_landmarker.task')->headers->get('Cache-Control'));
    }

    public function test_a_missing_file_under_a_served_folder_is_a_404(): void
    {
        $this->get('/models/tryon/does-not-exist.glb')->assertNotFound();
    }

    public function test_paths_that_try_to_climb_out_of_public_are_not_served(): void
    {
        foreach (['/models/../.env', '/mediapipe/../../.env', '/models/..%2f..%2f.env'] as $url) {
            $response = $this->get($url);
            $this->assertStringNotContainsString('APP_KEY', (string) $response->getContent(), $url);
            $this->assertNotSame('application/octet-stream', $response->headers->get('Content-Type'), $url);
        }
    }
}
