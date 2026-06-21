<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductAiTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.gemini.key', 'TESTKEY');
        $this->tenant = Tenant::create(['name' => 'Toko', 'slug' => 'toko', 'status' => 'active']);
        app(Tenancy::class)->run($this->tenant, fn () => Product::create([
            'nama_produk' => 'Nasi Goreng Spesial', 'harga' => 25000, 'qty' => 10, 'keterangan' => 'porsi besar',
        ]));

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Tentu kak!']]]]],
            ]),
            'wablas.com/*' => Http::response(['status' => true, 'data' => ['messages' => [['id' => 'W1']]]]),
        ]);
    }

    public function test_balasan_chat_menyertakan_katalog_produk(): void
    {
        app(Tenancy::class)->run($this->tenant, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas', 'external_id' => 'DEV1',
            'access_token' => 'T', 'meta' => ['base_url' => 'https://wablas.com'],
        ]));

        $this->postJson('/api/webhooks/wablas', [
            'deviceId' => 'DEV1', 'phone' => '08123', 'message' => 'berapa harga nasi goreng?',
        ])->assertOk();

        Http::assertSent(function ($req) {
            if (! str_contains($req->url(), 'generativelanguage')) {
                return false;
            }
            $body = json_encode($req->data());

            return str_contains($body, 'Nasi Goreng Spesial') && str_contains($body, '25.000');
        });
    }

    public function test_caption_berbasis_produk(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();

        $product = app(Tenancy::class)->run($this->tenant, fn () => Product::first());

        $this->actingAs($user)
            ->post('/compose/generate', ['product_id' => $product->id, 'prompt' => 'tekankan promo'])
            ->assertSessionHas('generated');

        Http::assertSent(function ($req) {
            $body = json_encode($req->data());

            return str_contains($req->url(), 'generativelanguage')
                && str_contains($body, 'Nasi Goreng Spesial');
        });
    }
}
