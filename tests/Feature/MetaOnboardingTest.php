<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Meta\MetaOAuthService;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.meta.app_id', 'APP123');
        Config::set('services.meta.app_secret', 'SECRET');
        Config::set('services.meta.redirect_uri', 'http://localhost/oauth/meta/callback');
        Config::set('services.meta.graph_version', 'v21.0');
    }

    /** Buat user + tenant + login, kembalikan [user, tenant]. */
    private function actingTenant(string $slug = 'a'): array
    {
        $tenant = Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => "$slug@test.id", 'password' => 'password']);
        $tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        $this->actingAs($user);

        return [$user, $tenant];
    }

    public function test_authorize_url_berisi_client_id_state_dan_scope(): void
    {
        $url = app(MetaOAuthService::class)->authorizeUrl('STATE123');

        $this->assertStringContainsString('client_id=APP123', $url);
        $this->assertStringContainsString('state=STATE123', $url);
        $this->assertStringContainsString('instagram_content_publish', $url);
        $this->assertStringContainsString('pages_manage_posts', $url);
    }

    public function test_redirect_menyimpan_state_dan_mengarah_ke_facebook(): void
    {
        $this->actingTenant();

        $res = $this->get(route('oauth.meta.redirect'));

        $res->assertRedirectContains('facebook.com');
        $this->assertNotEmpty(session('meta_oauth_state'));
    }

    public function test_callback_menyimpan_page_dan_ig_ke_tenant(): void
    {
        [, $tenant] = $this->actingTenant('a');

        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => function ($request) {
                return str_contains($request->url(), 'fb_exchange_token')
                    ? Http::response(['access_token' => 'LONG', 'expires_in' => 5184000])
                    : Http::response(['access_token' => 'SHORT']);
            },
            'graph.facebook.com/*/me/accounts*' => Http::response(['data' => [[
                'id' => 'PAGE1', 'name' => 'Toko Budi', 'access_token' => 'PAGE_TOKEN',
                'instagram_business_account' => ['id' => 'IG1', 'username' => 'tokobudi'],
            ]]]),
        ]);

        $res = $this->withSession(['meta_oauth_state' => 'st'])
            ->get(route('oauth.meta.callback', ['code' => 'CODE', 'state' => 'st']));

        $res->assertRedirect(route('channels'));

        $tenancy = app(Tenancy::class);
        $tenancy->run($tenant, function () {
            $this->assertSame(2, ChannelConnection::count());
            $fb = ChannelConnection::where('channel', 'facebook')->first();
            $this->assertSame('PAGE1', $fb->external_id);
            $this->assertSame('PAGE_TOKEN', $fb->access_token);     // ter-dekripsi
            $this->assertSame('Toko Budi', $fb->meta['name']);
            $this->assertSame('IG1', ChannelConnection::where('channel', 'instagram')->first()->external_id);
        });
    }

    public function test_callback_state_salah_ditolak_403(): void
    {
        $this->actingTenant();

        $this->withSession(['meta_oauth_state' => 'benar'])
            ->get(route('oauth.meta.callback', ['code' => 'X', 'state' => 'salah']))
            ->assertStatus(403);
    }

    public function test_tenant_lain_tak_bisa_memutus_koneksi(): void
    {
        // Koneksi milik tenant B.
        $b = Tenant::create(['name' => 'b', 'slug' => 'b', 'status' => 'active']);
        $conn = app(Tenancy::class)->run($b, fn () => ChannelConnection::create([
            'channel' => 'facebook', 'external_id' => 'PAGE-B', 'access_token' => 't',
        ]));

        // Login sebagai tenant A, coba hapus koneksi B → tak ditemukan (scoped).
        $this->actingTenant('a');
        $this->delete(route('channels.destroy', $conn))->assertNotFound();

        $this->assertDatabaseHas('channel_connections', ['id' => $conn->id]);
    }
}
