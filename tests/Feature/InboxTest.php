<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();
        $this->actingAs($user);

        app(Tenancy::class)->run($this->tenant, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas', 'external_id' => 'DEV1',
            'access_token' => 'T', 'meta' => ['base_url' => 'https://wablas.com'],
        ]));
    }

    private function conversation(string $phone = '628123', int $unread = 2): Conversation
    {
        return app(Tenancy::class)->run($this->tenant, function () use ($phone, $unread) {
            $c = Contact::create(['phone' => $phone, 'name' => 'Budi', 'channel' => 'whatsapp']);
            $conv = $c->conversations()->create(['channel' => 'whatsapp', 'unread' => $unread, 'last_message_at' => now()]);
            $conv->messages()->create(['direction' => 'in', 'sender' => 'lead', 'body' => 'halo']);

            return $conv;
        });
    }

    public function test_index_menampilkan_percakapan(): void
    {
        $this->conversation();
        $this->get('/inbox')->assertOk()->assertSee('Budi')->assertSee('halo');
    }

    public function test_buka_percakapan_menandai_terbaca(): void
    {
        $conv = $this->conversation(unread: 3);

        $this->get(route('inbox.show', $conv->id))->assertOk()->assertSee('halo');

        $this->assertSame(0, $conv->fresh()->unread);
    }

    public function test_balas_manual_terkirim_dan_tersimpan_sebagai_operator(): void
    {
        Http::fake(['wablas.com/*' => Http::response(['status' => true, 'data' => ['messages' => [['id' => 'WA9']]]])]);
        $conv = $this->conversation();

        $this->post(route('inbox.reply', $conv->id), ['body' => 'Baik kak, dibantu ya'])->assertRedirect();

        $msg = app(Tenancy::class)->run($this->tenant, fn () => $conv->messages()->where('sender', 'operator')->first());
        $this->assertNotNull($msg);
        $this->assertSame('Baik kak, dibantu ya', $msg->body);
        $this->assertSame('WA9', $msg->wa_message_id);
    }

    public function test_toggle_ai_mengubah_status(): void
    {
        $conv = $this->conversation();
        $this->assertTrue($conv->fresh()->ai_enabled);

        $this->post(route('inbox.toggle-ai', $conv->id))->assertRedirect();
        $this->assertFalse($conv->fresh()->ai_enabled);
    }

    public function test_tak_bisa_buka_percakapan_tenant_lain(): void
    {
        $b = Tenant::create(['name' => 'b', 'slug' => 'b', 'status' => 'active']);
        $other = app(Tenancy::class)->run($b, function () {
            $c = Contact::create(['phone' => '628999', 'channel' => 'whatsapp']);

            return $c->conversations()->create(['channel' => 'whatsapp']);
        });

        $this->get(route('inbox.show', $other->id))->assertNotFound();
    }
}
