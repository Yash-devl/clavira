<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * A category page's <head> preloads the front photo of its turning ring, so
 * the header can show before the app and the category's data have loaded
 * (Vikash, 28 Dec 2026: category pages under 2.3 s on a normal phone).
 */
class ShowcasePreloadTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private const SLUG = 'preload-test';

    private function dir(): string
    {
        return public_path('images/showcase/categories/'.self::SLUG);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir());
        File::delete(public_path('images/videos/categories/'.self::SLUG.'.mp4'));
        parent::tearDown();
    }

    private function curated(int $count): void
    {
        // The API shows curated ring photos only while the category has
        // something to buy or order, so give it an active piece.
        if (! \App\Models\Product::where('active', true)->exists()) {
            $this->makeProduct([], \App\Models\Category::where('slug', self::SLUG)->first());
        }
        File::ensureDirectoryExists($this->dir());
        for ($i = 1; $i <= $count; $i++) {
            File::put($this->dir().sprintf('/%02d-piece.jpg', $i), 'x');
        }
    }

    public function test_a_category_page_preloads_the_rings_front_photo(): void
    {
        $this->makeCategory(['slug' => self::SLUG]);
        $this->curated(3);

        $this->get('/category/'.self::SLUG)->assertOk()->assertSee(
            '<link rel="preload" as="image" href="/images/showcase/categories/'.self::SLUG.'/01-piece.jpg" fetchpriority="high">',
            false,
        );
    }

    public function test_the_page_carries_the_ring_photos_so_the_ring_draws_before_the_api_answers(): void
    {
        $this->makeCategory(['slug' => self::SLUG]);
        $this->curated(3);

        $html = $this->get('/category/'.self::SLUG)->assertOk()->getContent();
        preg_match('/window\.__CLAVIRA = (\{.*\});/', $html, $m);
        $config = json_decode($m[1], true);

        $this->assertSame(self::SLUG, $config['showcase']['slug']);
        $this->assertSame(
            $this->getJson('/api/categories/'.self::SLUG)->json('showcase.images'),
            $config['showcase']['images'],
        );
    }

    public function test_no_preload_without_enough_curated_photos_or_with_a_video(): void
    {
        $this->makeCategory(['slug' => self::SLUG]);
        $this->curated(2);
        $this->get('/category/'.self::SLUG)->assertOk()->assertDontSee('rel="preload" as="image"', false);

        $this->curated(3);
        File::ensureDirectoryExists(public_path('images/videos/categories'));
        File::put(public_path('images/videos/categories/'.self::SLUG.'.mp4'), 'x');
        $this->get('/category/'.self::SLUG)->assertOk()->assertDontSee('rel="preload" as="image"', false);
    }

    public function test_no_preload_while_the_category_has_nothing_to_show(): void
    {
        $this->makeCategory(['slug' => self::SLUG]);
        File::ensureDirectoryExists($this->dir());
        foreach ([1, 2, 3] as $i) {
            File::put($this->dir()."/0{$i}-piece.jpg", 'x');
        }

        $this->get('/category/'.self::SLUG)->assertOk()->assertDontSee('rel="preload" as="image"', false);
    }

    public function test_other_pages_preload_no_image(): void
    {
        $this->get('/')->assertOk()->assertDontSee('rel="preload" as="image"', false)->assertSee('"showcase":null', false);
    }
}
