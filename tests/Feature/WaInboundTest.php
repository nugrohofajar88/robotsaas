<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaInboundTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        app(Tenancy::class)->run($this->tenant, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas',
            'external_id' => 'DEV1', 'access_token' => 'T',
        ]));
    }

    public function test_pesan_masuk_membuat_contact_conversation_message(): void
    {
        $this->postJson('/api/webhooks/wablas', [
            'deviceId' => 'DEV1', 'phone' => '08123456789', 'message' => 'halo', 'pushName' => 'Budi',
        ])->assertOk()->assertJson(['ok' => true]);

        app(Tenancy::class)->run($this->tenant, function () {
            $contact = Contact::first();
            $this->assertSame('628123456789', $contact->phone);
            $this->assertSame('Budi', $contact->name);
            $this->assertSame('whatsapp', $contact->channel);

            $conv = Conversation::first();
            $this->assertSame(1, $conv->unread);
            $this->assertSame('halo', $conv->messages()->first()->body);
            $this->assertSame('lead', $conv->messages()->first()->sender);
        });
    }

    public function test_device_tak_dikenal_diabaikan(): void
    {
        $this->postJson('/api/webhooks/wablas', [
            'deviceId' => 'TIDAK-ADA', 'phone' => '08123', 'message' => 'halo',
        ])->assertOk()->assertJson(['ignored' => 'unknown_tenant']);

        app(Tenancy::class)->run($this->tenant, fn () => $this->assertSame(0, Contact::count()));
    }

    public function test_pesan_grup_diabaikan(): void
    {
        $this->postJson('/api/webhooks/wablas', [
            'deviceId' => 'DEV1', 'phone' => '08123', 'message' => 'halo', 'isGroup' => true,
        ])->assertOk()->assertJson(['ignored' => 'group']);

        app(Tenancy::class)->run($this->tenant, fn () => $this->assertSame(0, Conversation::count()));
    }

    public function test_pesan_berikutnya_masuk_ke_conversation_sama(): void
    {
        $payload = ['deviceId' => 'DEV1', 'phone' => '08123', 'message' => 'satu'];
        $this->postJson('/api/webhooks/wablas', $payload);
        $this->postJson('/api/webhooks/wablas', array_merge($payload, ['message' => 'dua']));

        app(Tenancy::class)->run($this->tenant, function () {
            $this->assertSame(1, Conversation::count());
            $this->assertSame(2, Conversation::first()->messages()->count());
            $this->assertSame(2, Conversation::first()->unread);
        });
    }
}
