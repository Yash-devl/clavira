<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "View in 3D" only ever shows a model that is matched to the product. */
class PieceViewer3DTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_mapped_3d_model_exists_and_maps_to_a_glb(): void
    {
        foreach (config('viewer3d.pieces') as $slug => $piece) {
            $this->assertStringEndsWith('.glb', $piece['model'], $slug);
            $this->assertFileExists(public_path(ltrim($piece['model'], '/')), $slug);
        }
        $this->assertIsArray(config('viewer3d.pieces'));
    }

    public function test_the_page_hands_the_3d_map_to_the_app(): void
    {
        config(['viewer3d.pieces' => ['test-ring' => ['model' => '/models/tryon/lr-0001.glb']]]);

        $this->get('/')
            ->assertOk()
            ->assertSee('"viewer3d":{"test-ring":{"model":"\/models\/tryon\/lr-0001.glb"}}', false);
    }

    public function test_the_turntable_models_are_served_on_live(): void
    {
        // public/models is outside the live web root; the whitelist route serves it.
        $this->get('/models/tryon/lr-0001.glb')->assertOk();
    }
}
