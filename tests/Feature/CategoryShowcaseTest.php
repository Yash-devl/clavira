<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * The moving header a shopper sees on opening a category: a real video when
 * one has been uploaded for it, else its pieces' main photos on a turning
 * ring (one per piece, at most ten, never a missing file, none if fewer
 * than three).
 */
class CategoryShowcaseTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private const DIR = 'images/test-showcase';

    private const VIDEOS = 'images/videos/categories';

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path(self::DIR));
        File::delete(public_path(self::VIDEOS.'/showcase-test.mp4'));
        File::delete(public_path(self::VIDEOS.'/showcase-test.jpg'));
        parent::tearDown();
    }

    private function photo(string $name): string
    {
        File::ensureDirectoryExists(public_path(self::DIR));
        File::put(public_path(self::DIR."/{$name}.jpg"), 'x');

        return self::DIR."/{$name}.jpg";
    }

    public function test_the_ring_shows_one_main_photo_per_active_piece(): void
    {
        $category = $this->makeCategory(['slug' => 'showcase-test']);
        foreach (['a', 'b', 'c'] as $name) {
            $p = $this->makeProduct([], $category);
            $p->images()->create(['path' => $this->photo("{$name}-side"), 'sort_order' => 1]);
            $p->images()->create(['path' => $this->photo($name), 'is_primary' => true]);
        }
        $missing = $this->makeProduct([], $category);
        $missing->images()->create(['path' => self::DIR.'/gone.jpg', 'is_primary' => true]);
        $hidden = $this->makeProduct(['active' => false], $category);
        $hidden->images()->create(['path' => $this->photo('hidden'), 'is_primary' => true]);

        $this->getJson('/api/categories/showcase-test')->assertOk()
            ->assertJsonPath('showcase.video', null)
            ->assertJsonPath('showcase.images', [self::DIR.'/a.jpg', self::DIR.'/b.jpg', self::DIR.'/c.jpg']);
    }

    public function test_fewer_than_three_pieces_give_no_ring_and_ten_is_the_most(): void
    {
        $small = $this->makeCategory(['slug' => 'showcase-small']);
        foreach (['a', 'b'] as $name) {
            $this->makeProduct([], $small)->images()->create(['path' => $this->photo($name), 'is_primary' => true]);
        }
        $this->getJson('/api/categories/showcase-small')->assertOk()->assertJsonPath('showcase.images', []);

        $big = $this->makeCategory(['slug' => 'showcase-big']);
        foreach (range(1, 12) as $i) {
            $this->makeProduct([], $big)->images()->create(['path' => $this->photo("big{$i}"), 'is_primary' => true]);
        }
        $this->assertCount(10, $this->getJson('/api/categories/showcase-big')->json('showcase.images'));
    }

    public function test_an_uploaded_video_is_offered_with_its_poster(): void
    {
        $this->makeCategory(['slug' => 'showcase-test']);
        File::ensureDirectoryExists(public_path(self::VIDEOS));
        File::put(public_path(self::VIDEOS.'/showcase-test.mp4'), 'x');

        $this->getJson('/api/categories/showcase-test')->assertOk()
            ->assertJsonPath('showcase.video', ['src' => self::VIDEOS.'/showcase-test.mp4', 'poster' => null]);

        File::put(public_path(self::VIDEOS.'/showcase-test.jpg'), 'x');
        $this->getJson('/api/categories/showcase-test')->assertOk()
            ->assertJsonPath('showcase.video.poster', self::VIDEOS.'/showcase-test.jpg');
    }
}
