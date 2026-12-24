<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** "Check delivery": hidden until staff upload BVC's pincodes, then dated from them. */
class DeliveryCheckTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_it_stays_hidden_until_a_pincode_list_is_uploaded(): void
    {
        Storage::fake();
        $this->getJson('/api/delivery/check?pincode=400001')->assertOk()->assertExactJson(['available' => false]);
    }

    public function test_staff_upload_then_shoppers_get_a_window_or_a_no(): void
    {
        Storage::fake();
        $this->travelTo(now()->parse('2026-12-28 10:00')); // a Monday
        $ready = $this->makeProduct(['slug' => 'ready', 'stock_status' => 'in_stock']);
        $this->makeProduct(['slug' => 'mto', 'stock_status' => 'made_to_order']);

        $csv = "Pincode,Days\n400001,1\n110001,\n";
        $this->post('/api/admin/delivery', ['file' => UploadedFile::fake()->createWithContent('b.csv', $csv), 'default_days' => 2], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->actingAs($this->makeAdmin());
        $this->post('/api/admin/delivery', ['file' => UploadedFile::fake()->createWithContent('b.csv', "x\ny\n"), 'default_days' => 2], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/api/admin/delivery', ['file' => UploadedFile::fake()->createWithContent('b.csv', $csv), 'default_days' => 2], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('count', 2);

        // Ready piece to a 24-hour pincode: 3-5 working days dispatch + 1, Sundays skipped.
        $this->getJson('/api/delivery/check?pincode=400001&product=ready')->assertOk()
            ->assertJsonPath('serviceable', true)->assertJsonPath('from', '2027-01-01')->assertJsonPath('to', '2027-01-04');
        $this->getJson('/api/delivery/check?pincode=110001&product=mto')->assertJsonPath('made_to_order', true);
        $this->getJson('/api/delivery/check?pincode=999999')->assertJsonPath('serviceable', false);
        $this->getJson('/api/delivery/check?pincode=12')->assertStatus(422);
        $this->getJson('/api/delivery/check')->assertExactJson(['available' => true]);

        $this->deleteJson('/api/admin/delivery')->assertOk();
        $this->getJson('/api/delivery/check?pincode=400001')->assertExactJson(['available' => false]);
    }
}
