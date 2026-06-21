<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrandSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.gemini.key', 'TESTKEY');

        $this->tenant = Tenant::create(['name' => 'Workspace Budi', 'slug' => 'budi', 'status' => 'active']);
        $user = User::create(['name' => 'Budi', 'email' => 'b@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();
        $this->actingAs($user);
    }

    public function test_brand_name_fallback_ke_nama_tenant(): void
    {
        $this->assertSame('Workspace Budi', $this->tenant->brandName());

        $this->tenant->update(['brand_name' => 'Toko Budi']);
        $this->assertSame('Toko Budi', $this->tenant->fresh()->brandName());
    }

    public function test_update_brand_tersimpan(): void
    {
        $this->put('/settings', [
            'brand_name' => 'Toko Budi',
            'brand_description' => 'toko fashion online di Indonesia',
            'brand_persona' => 'santai dan ramah',
        ])->assertRedirect(route('settings'));

        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'brand_name' => 'Toko Budi',
            'brand_description' => 'toko fashion online di Indonesia',
            'brand_persona' => 'santai dan ramah',
        ]);
    }

    public function test_generate_caption_pakai_brand_dan_persona_tenant(): void
    {
        $this->tenant->update([
            'brand_name' => 'Toko Budi',
            'brand_description' => 'toko fashion online',
            'brand_persona' => 'santai dan ramah',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Caption AI #promo']]]]],
            ]),
        ]);

        $this->post('/compose/generate', ['prompt' => 'promo baju'])
            ->assertSessionHas('generated');

        Http::assertSent(function ($req) {
            $body = json_encode($req->data());

            return str_contains($body, 'Toko Budi')
                && str_contains($body, 'toko fashion online')
                && str_contains($body, 'santai dan ramah');
        });
    }
}
