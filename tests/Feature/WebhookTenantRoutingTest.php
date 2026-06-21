<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WebhookTenantRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route uji yang melaporkan tenant & koneksi hasil resolusi middleware.
        $probe = fn (Request $r) => response()->json([
            'tenant_id' => app(Tenancy::class)->id(),
            'connection_id' => $r->attributes->get('connection')?->id,
        ]);

        Route::middleware('tenant.webhook:meta')->post('/t/meta', $probe);
        Route::middleware('tenant.webhook:wablas')->post('/t/wablas', $probe);
    }

    private function connection(string $slug, array $attrs): ChannelConnection
    {
        $tenant = Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);

        return app(Tenancy::class)->run($tenant, fn () => ChannelConnection::create($attrs));
    }

    private function postRaw(string $uri, array $payload, array $headers = []): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);
        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($k))] = $v;
        }

        return $this->call('POST', $uri, [], [], [], $server, $body);
    }

    public function test_meta_signature_valid_meresolve_tenant(): void
    {
        $conn = $this->connection('a', [
            'channel' => 'messenger', 'driver' => 'meta',
            'external_id' => 'PAGE-1', 'app_secret' => 'secret-a',
        ]);

        $payload = ['object' => 'page', 'entry' => [['id' => 'PAGE-1']]];
        $sig = 'sha256='.hash_hmac('sha256', json_encode($payload), 'secret-a');

        $this->postRaw('/t/meta', $payload, ['X-Hub-Signature-256' => $sig])
            ->assertOk()
            ->assertJson(['tenant_id' => $conn->tenant_id, 'connection_id' => $conn->id]);
    }

    public function test_meta_signature_salah_ditolak_403(): void
    {
        $this->connection('a', [
            'channel' => 'messenger', 'external_id' => 'PAGE-1', 'app_secret' => 'secret-a',
        ]);

        $payload = ['object' => 'page', 'entry' => [['id' => 'PAGE-1']]];

        $this->postRaw('/t/meta', $payload, ['X-Hub-Signature-256' => 'sha256=salah'])
            ->assertStatus(403)
            ->assertJson(['error' => 'bad_signature']);
    }

    public function test_external_id_tak_dikenal_diabaikan_200(): void
    {
        $payload = ['object' => 'instagram', 'entry' => [['id' => 'TIDAK-ADA']]];

        $this->postRaw('/t/meta', $payload, ['X-Hub-Signature-256' => 'sha256=x'])
            ->assertOk()
            ->assertJson(['ignored' => 'unknown_tenant']);
    }

    public function test_wablas_tanpa_signature_meresolve_via_device(): void
    {
        $conn = $this->connection('b', [
            'channel' => 'whatsapp', 'driver' => 'wablas', 'external_id' => 'DEV-9',
        ]);

        $this->postRaw('/t/wablas', ['deviceId' => 'DEV-9', 'message' => 'halo'])
            ->assertOk()
            ->assertJson(['tenant_id' => $conn->tenant_id, 'connection_id' => $conn->id]);
    }
}
