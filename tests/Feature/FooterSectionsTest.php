<?php

namespace Tests\Feature;

use App\Support\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Tanishq-style footer (Vikash, 24 Dec): new pages, and contact details staff enter later. */
class FooterSectionsTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_new_footer_pages_are_served_and_in_the_sitemap(): void
    {
        foreach (['international-shipping' => 'International Shipping', 'payment-options' => 'Payment Options',
            'your-rights' => 'Exercise Your Rights', 'disclaimer' => 'Disclaimer', 'cyber-security' => 'Cyber Security Policy',
            'cancellation' => 'Cancellation Policy', 'price-assurance' => 'Price Assurance', 'why-clavira' => 'Why Choose Clavira', 'press' => 'Press', 'careers' => 'Careers'] as $slug => $title) {
            $this->get("/policies/$slug")->assertOk()->assertSee("<title>".e($title)." | Clavira</title>", false);
            $this->get('/sitemap.xml')->assertSee("/policies/$slug", false);
        }
    }

    public function test_grievance_and_coming_soon_pages_are_served(): void
    {
        foreach (['grievance' => 'Grievance Redressal', 'gift-cards' => 'Clavira Gift Cards', 'privilege-club' => 'Clavira Privé',
            'app' => 'The Clavira App', 'gift-message' => 'Gift Video Message', 'digital-gold' => 'Clavira Digital Gold',
            'gold-savings-plan' => 'Gold Savings Plan'] as $path => $title) {
            $this->get("/$path")->assertOk()->assertSee('<title>'.e($title).' | Clavira</title>', false);
        }
        $this->postJson('/api/newsletter', ['email' => 'shopper@example.com', 'source' => 'interest:digital-gold'])->assertOk();
    }

    public function test_corporate_gifting_page_is_gone(): void
    {
        $this->get('/sitemap.xml')->assertDontSee('corporate-gifting', false);
        $this->get('/policies/corporate-gifting')->assertDontSee('<title>Corporate', false);
    }

    public function test_no_social_page_is_invented_and_staff_details_reach_the_site(): void
    {
        Storage::fake();
        Contact::save([]);
        $this->get('/')->assertOk()->assertSee('"social":[]', false)->assertDontSee('instagram.com/clavira', false);
        config(['clavira.email' => 'care@clavira.in']); // the old default, not a confirmed mailbox
        $this->get('/')->assertSee('"email":null', false)->assertDontSee('care@clavira.in', false);

        $this->putJson('/api/admin/contact-details', ['phone' => '+91 98765 43210'])->assertUnauthorized();
        $this->actingAs($this->makeAdmin());
        $this->putJson('/api/admin/contact-details', ['instagram' => 'http://insecure.example'])->assertStatus(422);
        $this->putJson('/api/admin/contact-details', [
            'phone' => '+91 98765 43210', 'whatsapp' => '+91 98765 43210', 'email' => 'care@clavira.in',
            'instagram' => 'https://www.instagram.com/example', 'store_address' => '1 Example Road, Mumbai 400001',
            'company_name' => 'Example Jewels Private Limited', 'cin' => 'U12345MH2026PTC000001', 'grievance_officer' => 'A. Person, Grievance Officer',
        ])->assertOk()->assertJsonPath('instagram', 'https://www.instagram.com/example');

        $this->get('/')->assertSee('+91 98765 43210', false)->assertSee('"whatsapp":"919876543210"', false)
            ->assertSee('1 Example Road', false)->assertSee('U12345MH2026PTC000001', false)->assertSee('A. Person, Grievance Officer', false)->assertSee('"email":"care@clavira.in"', false)->assertSee('https:\/\/www.instagram.com\/example', false);
    }
}
