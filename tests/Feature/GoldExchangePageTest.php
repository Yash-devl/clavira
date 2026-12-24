<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Vikash, 24 Dec: the old gold exchange calculator must be easy to find. */
class GoldExchangePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_gold_exchange_page_is_served_with_its_title_and_listed_in_the_sitemap(): void
    {
        $this->get('/gold-exchange')->assertOk()->assertSee('Old Gold Exchange Calculator', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/gold-exchange', false);
        $this->getJson('/api/gold-rate')->assertOk();
    }
}
