<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaAutoReplyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.gemini.key', 'TESTKEY');
        $this->tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        app(Tenancy::class)->run($this->tenant, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas',
            'external_id' => 'DEV1', 'access_token' => 'T', 'meta' => ['base_url' => 'https://wablas.com'],
        ]));

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Halo! Ada yang bisa dibantu? 😊']]]]],
            ]),
            'wablas.com/*' => Http::response(['status' => true, 'data' => ['messages' => [['id' => 'WA1']]]]),
        ]);
    }

    private function inbound(array $extra = []): void
    {
        $this->postJson('/api/webhooks/wablas', array_merge([
            'deviceId' => 'DEV1', 'phone' => '08123', 'message' => 'halo kak',
        ], $extra))->assertOk();
    }

    public function test_ai_membalas_dan_menyimpan_pesan_keluar(): void
    {
        $this->inbound();

        app(Tenancy::class)->run($this->tenant, function () {
            $conv = Conversation::first();
            $ai = $conv->messages()->where('sender', 'ai')->first();
            $this->assertNotNull($ai);
            $this->assertSame('out', $ai->direction);
            $this->assertSame('WA1', $ai->wa_message_id);
            $this->assertStringContainsString('dibantu', $ai->body);
        });

        Http::assertSent(fn ($r) => str_contains($r->url(), 'wablas.com'));
    }

    public function test_ai_paused_tidak_membalas(): void
    {
        $this->tenant->update(['ai_paused' => true]);

        $this->inbound();

        app(Tenancy::class)->run($this->tenant, function () {
            $this->assertSame(0, Conversation::first()->messages()->where('sender', 'ai')->count());
        });
    }

    public function test_conversation_ai_disabled_tidak_membalas(): void
    {
        // Pra-buat percakapan dengan AI dimatikan.
        app(Tenancy::class)->run($this->tenant, function () {
            $c = Contact::create(['phone' => '628123', 'channel' => 'whatsapp']);
            $c->conversations()->create(['channel' => 'whatsapp', 'ai_enabled' => false]);
        });

        $this->inbound();

        app(Tenancy::class)->run($this->tenant, function () {
            $this->assertSame(0, Conversation::first()->messages()->where('sender', 'ai')->count());
            $this->assertSame(1, Conversation::first()->messages()->where('sender', 'lead')->count());
        });
    }
}
