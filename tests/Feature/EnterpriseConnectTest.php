<?php

namespace Tests\Feature;

use App\Models\EnterpriseDomain;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Enterprise Connect portal support (MusicDesk.tech 2.1.0): root-host authority, membership, authorized domains, host migration. */
class EnterpriseConnectTest extends TestCase
{
    use RefreshDatabase;

    private License $enterprise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Http::fake(['ipapi.co/*' => Http::response(['error' => true], 429)]);
        $this->enterprise = License::core()->whereHas('plan', fn ($q) => $q->where('code', 'enterprise'))->firstOrFail();
    }

    /** Activate the enterprise_connect add-on on $domain and return its token. */
    private function addonToken(string $domain): string
    {
        $key = $this->enterprise->addonLicenses()->whereHas('addon', fn ($q) => $q->where('code', 'enterprise_connect'))->firstOrFail()->key();

        return $this->postJson('/api/license/v1/addons/activate', ['key' => $key, 'addon' => 'enterprise_connect', 'domain' => $domain])
            ->assertOk()->json('token');
    }

    public function test_root_host_resolves_for_the_root_and_members(): void
    {
        // Seed set hub.northbeat.fm as root.
        $this->postJson('/api/license/v1/enterprise/root-host', ['token' => $this->addonToken('hub.northbeat.fm'), 'domain' => 'hub.northbeat.fm'])
            ->assertOk()->assertJsonPath('enterprise_id', $this->enterprise->uuid)->assertJsonPath('is_root', true)->assertJsonPath('root_domain', 'hub.northbeat.fm');

        $this->postJson('/api/license/v1/enterprise/root-host', ['token' => $this->addonToken('sub.northbeat.fm'), 'domain' => 'sub.northbeat.fm'])
            ->assertOk()->assertJsonPath('is_root', false)->assertJsonPath('root_domain', 'hub.northbeat.fm');
    }

    public function test_first_install_claims_the_root_when_none_is_set(): void
    {
        app(\App\Licensing\EnterpriseService::class)->setRoot($this->enterprise, null, 'test');   // clear the seeded root
        $this->assertNull($this->enterprise->fresh()->enterprise_root_domain);

        $this->postJson('/api/license/v1/enterprise/root-host', ['token' => $this->addonToken('sub.northbeat.fm'), 'domain' => 'sub.northbeat.fm'])
            ->assertOk()->assertJsonPath('is_root', true)->assertJsonPath('root_domain', 'sub.northbeat.fm');
        $this->assertSame('sub.northbeat.fm', $this->enterprise->fresh()->enterprise_root_domain);
        $this->assertTrue($this->enterprise->activations()->where('domain', 'sub.northbeat.fm')->value('is_enterprise_root'));

        // A second caller does not steal the root.
        $this->postJson('/api/license/v1/enterprise/root-host', ['token' => $this->addonToken('hub.northbeat.fm'), 'domain' => 'hub.northbeat.fm'])
            ->assertOk()->assertJsonPath('is_root', false)->assertJsonPath('root_domain', 'sub.northbeat.fm');
    }

    public function test_membership_confirms_same_enterprise_and_rejects_outsiders(): void
    {
        $token = $this->addonToken('hub.northbeat.fm');

        $this->getJson('/api/license/v1/enterprise/membership?'.http_build_query(['token' => $token, 'domain' => 'sub.northbeat.fm']))
            ->assertOk()->assertJsonPath('same_enterprise', true)->assertJsonPath('domain.enterprise_id', $this->enterprise->uuid);

        // A domain on a different (non-enterprise) license is not a member.
        $this->getJson('/api/license/v1/enterprise/membership?'.http_build_query(['token' => $token, 'domain' => 'music.lowtide.com']))
            ->assertOk()->assertJsonPath('same_enterprise', false)->assertJsonPath('domain', null);
    }

    public function test_only_the_root_records_authorized_domains(): void
    {
        // A member (non-root) is refused.
        $this->postJson('/api/license/v1/enterprise/domains', ['token' => $this->addonToken('sub.northbeat.fm'), 'domain' => 'new.whitelabel.com'])
            ->assertStatus(403)->assertJsonPath('error.code', 'not_enterprise_root');

        $root = $this->addonToken('hub.northbeat.fm');
        $this->postJson('/api/license/v1/enterprise/domains', ['token' => $root, 'domain' => 'New.WhiteLabel.com'])
            ->assertOk()->assertJsonPath('domain', 'new.whitelabel.com')->assertJsonPath('status', 'approved');
        $this->assertDatabaseHas('enterprise_authorized_domains', ['license_id' => $this->enterprise->id, 'domain' => 'new.whitelabel.com', 'approved_by_domain' => 'hub.northbeat.fm']);

        // Members read the authorized set (the seed added white.sublabel.com).
        $this->getJson('/api/license/v1/enterprise/domains?'.http_build_query(['token' => $this->addonToken('sub.northbeat.fm')]))
            ->assertOk()->assertJsonPath('root_domain', 'hub.northbeat.fm')->assertJsonFragment(['domain' => 'white.sublabel.com'])->assertJsonFragment(['domain' => 'new.whitelabel.com']);

        // Revoke.
        $this->postJson('/api/license/v1/enterprise/domains', ['token' => $root, 'domain' => 'new.whitelabel.com', 'status' => 'revoked'])->assertOk()->assertJsonPath('status', 'revoked');
    }

    public function test_moving_the_root_domain_repoints_the_enterprise_root(): void
    {
        $this->assertSame('hub.northbeat.fm', $this->enterprise->enterprise_root_domain);
        $activation = $this->enterprise->activations()->where('domain', 'hub.northbeat.fm')->firstOrFail();

        app(\App\Licensing\ActivationService::class)->move($activation, 'newhub.northbeat.fm', 'test');

        $this->assertSame('newhub.northbeat.fm', $this->enterprise->fresh()->enterprise_root_domain);
        $this->assertTrue($this->enterprise->activations()->where('domain', 'newhub.northbeat.fm')->value('is_enterprise_root'));

        // Deactivating the root clears it, so a new install can claim it.
        $root = $this->enterprise->activations()->where('domain', 'newhub.northbeat.fm')->where('status', '!=', 'deactivated')->firstOrFail();
        app(\App\Licensing\ActivationService::class)->deactivate($root, 'test');
        $this->assertNull($this->enterprise->fresh()->enterprise_root_domain);
    }

    public function test_endpoints_reject_non_enterprise_addon_tokens(): void
    {
        $business = License::core()->whereHas('plan', fn ($q) => $q->where('code', 'business'))->where('billing_type', 'annual')->firstOrFail();
        $ddex = $business->addonLicenses()->whereHas('addon', fn ($q) => $q->where('code', 'ddex'))->firstOrFail();
        $token = $this->postJson('/api/license/v1/addons/activate', ['key' => $ddex->key(), 'addon' => 'ddex', 'domain' => 'music.lowtide.com'])->assertOk()->json('token');

        $this->postJson('/api/license/v1/enterprise/root-host', ['token' => $token, 'domain' => 'music.lowtide.com'])
            ->assertStatus(403)->assertJsonPath('error.code', 'not_enterprise_addon');
    }

    public function test_admin_sets_and_clears_the_root_host(): void
    {
        $admin = User::where('email', 'admin@musicdesk.test')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.licenses.show', $this->enterprise))->assertOk()
            ->assertSee('Enterprise Connect')->assertSee('hub.northbeat.fm')->assertSee('white.sublabel.com');

        $this->actingAs($admin)->post(route('admin.licenses.enterprise-root', $this->enterprise), ['domain' => 'sub.northbeat.fm'])->assertRedirect();
        $this->assertSame('sub.northbeat.fm', $this->enterprise->fresh()->enterprise_root_domain);

        // Can't set a root that isn't a live domain of the license.
        $this->actingAs($admin)->post(route('admin.licenses.enterprise-root', $this->enterprise), ['domain' => 'stranger.example.com'])
            ->assertRedirect()->assertSessionHas('toast_tone', 'danger');

        $this->actingAs($admin)->post(route('admin.licenses.enterprise-root', $this->enterprise), ['domain' => ''])->assertRedirect();
        $this->assertNull($this->enterprise->fresh()->enterprise_root_domain);

        // The enterprise panel isn't shown for a non-enterprise license.
        $business = License::core()->whereHas('plan', fn ($q) => $q->where('code', 'business'))->first();
        $this->actingAs($admin)->get(route('admin.licenses.show', $business))->assertOk()->assertDontSee('trusted record of this enterprise');
    }
}
