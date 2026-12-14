<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_registration_can_never_mint_an_admin(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com',
            'password' => 'SneakyPass123', 'password_confirmation' => 'SneakyPass123',
            'is_admin' => true, // must be dropped: not mass-assignable
        ])->assertCreated()->assertJsonPath('user.is_admin', false);

        $this->assertFalse((bool) User::where('email', 'sneaky@example.com')->firstOrFail()->is_admin);
    }

    public function test_the_db_flag_alone_does_not_open_the_admin_api(): void
    {
        config([
            'admin.owners' => ['owner@winquestonline.com'],
            'admin.allowed_domains' => ['winquestonline.com'],
        ]);

        // Simulates a forced UPDATE users SET is_admin=1 on a non-company email.
        $forged = $this->makeCustomer(['email' => 'forged@gmail.com']);
        $forged->is_admin = true;
        $forged->save();

        $this->actingAs($forged);
        $this->getJson('/api/admin/stats')->assertForbidden();
        $this->getJson('/api/admin/orders')->assertForbidden();
    }

    public function test_an_eligible_admin_passes(): void
    {
        $this->actingAs($this->makeAdmin());
        $this->getJson('/api/admin/stats')->assertOk();
    }

    public function test_guests_and_plain_customers_are_kept_out(): void
    {
        $this->getJson('/api/admin/stats')->assertUnauthorized();

        $this->actingAs($this->makeCustomer());
        $this->getJson('/api/admin/stats')->assertForbidden();
    }

    /**
     * The live bug this guards: revoke() used update(['is_admin' => false]).
     * is_admin is deliberately not in User::$fillable so a request body cannot
     * forge it, and mass assignment silently DROPS a non-fillable key — so the
     * endpoint answered {"ok":true}, the panel showed the person removed, and
     * they kept full admin access.
     */
    public function test_revoking_an_admin_really_removes_their_access(): void
    {
        $owner = $this->makeAdmin();

        $colleague = $this->makeCustomer(['email' => 'colleague@winquestonline.com']);
        $colleague->is_admin = true;
        $colleague->save();

        // They genuinely hold admin access to begin with, or this proves nothing.
        $this->actingAs($colleague)->getJson('/api/admin/admins')->assertOk();

        $this->actingAs($owner)
            ->deleteJson('/api/admin/admins/'.$colleague->id)
            ->assertOk();

        $this->assertFalse(
            (bool) $colleague->fresh()->is_admin,
            'revoke() reported success but left is_admin set.'
        );

        $this->actingAs($colleague->fresh())
            ->getJson('/api/admin/admins')
            ->assertForbidden();
    }

    public function test_accepting_an_invite_leaves_the_invitee_an_admin(): void
    {
        $owner = $this->makeAdmin();

        $invited = $this->actingAs($owner)->postJson('/api/admin/admins/invite', [
            'name' => 'New Admin',
            'email' => 'newadmin@winquestonline.com',
        ])->assertCreated();

        // The link is returned outside production so an invitee is reachable in dev.
        $token = basename((string) parse_url((string) $invited->json('invite_url'), PHP_URL_PATH));
        $this->assertNotEmpty($token, 'No invite token came back to accept.');

        $this->postJson('/api/admin/invite/'.$token, [
            'password' => 'BrandNewPass123',
            'password_confirmation' => 'BrandNewPass123',
        ])->assertOk();

        $user = User::where('email', 'newadmin@winquestonline.com')->firstOrFail();
        $this->assertTrue((bool) $user->is_admin);

        $this->actingAs($user)->getJson('/api/admin/admins')->assertOk();
    }
}
