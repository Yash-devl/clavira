<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * The moving header a shopper sees on opening a category: a real video when
 * one has been uploaded for it, else its pieces on a turning ring: one
 * matching-background card per piece (images/showcase/<photo name>.jpg), at
 * most ten, a piece without a card left off, none if fewer than two.
 */
class CategoryShowcaseTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private const DIR = 'images/test-showcase';

    private const VIDEOS = 'images/videos/categories';

    private const CARDS = 'images/showcase';

    /** @var string[] cards this test made, removed afterwards */
    private array $cards = [];

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path(self::DIR));
        File::delete($this->cards);
        File::delete(public_path(self::VIDEOS.'/showcase-test.mp4'));
        File::delete(public_path(self::VIDEOS.'/showcase-test.jpg'));
        parent::tearDown();
    }

    /** A product photo, and (unless $withCard is false) its showcase card. */
    private function photo(string $name, bool $withCard = true): string
    {
        $name = "zz-showcase-test-{$name}";
        File::ensureDirectoryExists(public_path(self::DIR));
        File::put(public_path(self::DIR."/{$name}.jpg"), 'x');
        if ($withCard) {
            File::ensureDirectoryExists(public_path(self::CARDS));
            File::put($this->cards[] = public_path(self::CARDS."/{$name}.jpg"), 'x');
        }

        return self::DIR."/{$name}.jpg";
    }

    private function card(string $name): string
    {
        return self::CARDS."/zz-showcase-test-{$name}.jpg";
    }

    public function test_the_ring_shows_each_active_pieces_matching_card(): void
    {
        $category = $this->makeCategory(['slug' => 'showcase-test']);
        foreach (['a', 'b', 'c'] as $name) {
            $p = $this->makeProduct([], $category);
            $p->images()->create(['path' => $this->photo("{$name}-side"), 'sort_order' => 1]);
            $p->images()->create(['path' => $this->photo($name), 'is_primary' => true]);
        }
        $uncut = $this->makeProduct([], $category);
        $uncut->images()->create(['path' => $this->photo('uncut', false), 'is_primary' => true]);
        $hidden = $this->makeProduct(['active' => false], $category);
        $hidden->images()->create(['path' => $this->photo('hidden'), 'is_primary' => true]);

        $this->getJson('/api/categories/showcase-test')->assertOk()
            ->assertJsonPath('showcase.video', null)
            ->assertJsonPath('showcase.images', [$this->card('a'), $this->card('b'), $this->card('c')]);
    }

    public function test_hand_picked_photos_win_over_the_pieces_cards(): void
    {
        $category = $this->makeCategory(['slug' => 'showcase-curated']);
        foreach (['a', 'b', 'c'] as $name) {
            $this->makeProduct([], $category)->images()->create(['path' => $this->photo($name), 'is_primary' => true]);
        }
        $dir = public_path(self::CARDS.'/categories/showcase-curated');
        File::ensureDirectoryExists($dir);
        try {
            foreach (['02-y', '01-x'] as $name) {
                File::put("{$dir}/{$name}.jpg", 'x');
            }
            // Two hand-picked photos are too few: the pieces' cards are used.
            $this->getJson('/api/categories/showcase-curated')->assertOk()
                ->assertJsonPath('showcase.images', [$this->card('a'), $this->card('b'), $this->card('c')]);

            File::put("{$dir}/03-z.jpg", 'x');
            $this->getJson('/api/categories/showcase-curated')->assertOk()
                ->assertJsonPath('showcase.images', [
                    self::CARDS.'/categories/showcase-curated/01-x.jpg',
                    self::CARDS.'/categories/showcase-curated/02-y.jpg',
                    self::CARDS.'/categories/showcase-curated/03-z.jpg',
                ]);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_a_single_piece_gives_no_ring_two_do_and_ten_is_the_most(): void
    {
        $small = $this->makeCategory(['slug' => 'showcase-small']);
        $this->makeProduct([], $small)->images()->create(['path' => $this->photo('a'), 'is_primary' => true]);
        $this->getJson('/api/categories/showcase-small')->assertOk()->assertJsonPath('showcase.images', []);

        $this->makeProduct([], $small)->images()->create(['path' => $this->photo('b'), 'is_primary' => true]);
        $this->assertCount(2, $this->getJson('/api/categories/showcase-small')->json('showcase.images'));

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

    public function test_ring_cards_come_with_their_large_versions(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $showcase = $this->getJson('/api/categories/rings')->assertOk()->json('showcase');

        $this->assertCount(count($showcase['images']), $showcase['images_big']);
        $this->assertNotEmpty(array_filter($showcase['images_big']));
        foreach (array_filter($showcase['images_big']) as $i => $big) {
            $this->assertFileExists(public_path($big));
            $this->assertSame(pathinfo($showcase['images'][$i], PATHINFO_FILENAME), pathinfo($big, PATHINFO_FILENAME));
        }
    }
}
