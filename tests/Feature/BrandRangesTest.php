<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Vikash, 24 Dec: Hemvira, Rajvira and Navira shown as Clavira's sub-brands, each switchable in Admin. */
class BrandRangesTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_new_ranges_show_and_can_be_hidden_one_by_one(): void
    {
        Storage::fake();
        $slugs = fn () => collect($this->getJson('/api/home')->json('ranges'))->pluck('slug')->all();
        foreach (['hemvira', 'rajvira', 'navira'] as $s) {
            $this->assertContains($s, $slugs());
            $this->getJson("/api/shop?range=$s")->assertOk()->assertJsonPath('range.slug', $s);
        }

        $this->actingAs($this->makeAdmin());
        $this->putJson('/api/admin/ranges-visibility', ['visible' => ['rajvira' => false]])->assertOk();
        $this->assertNotContains('rajvira', $slugs());
        $this->assertContains('navira', $slugs());
    }

    public function test_hemvira_holds_22kt_plain_gold_until_ranges_are_assigned(): void
    {
        $plain = $this->makeProduct(['diamond_type' => 'none', 'default_purity' => 22]);
        $this->makeProduct(['diamond_type' => 'lab_grown', 'default_purity' => 18]);
        $this->getJson('/api/shop?range=hemvira')->assertOk()->assertJsonCount(1, 'products.data')
            ->assertJsonPath('products.data.0.slug', $plain->slug);
    }
}
