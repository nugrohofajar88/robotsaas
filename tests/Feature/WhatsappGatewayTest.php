<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Services\Whatsapp\FonnteGateway;
use App\Services\Whatsapp\GatewayFactory;
use App\Services\Whatsapp\WablasGateway;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappGatewayTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function conn(string $driver, array $attrs = []): ChannelConnection
    {
        $slug = 't'.(++$this->seq);
        $tenant = Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);

        return app(Tenancy::class)->run($tenant, fn () => ChannelConnection::create(array_merge([
            'channel' => 'whatsapp', 'driver' => $driver,
            'external_id' => 'DEV1', 'access_token' => 'TOKEN',
        ], $attrs)));
    }

    public function test_wablas_kirim_pesan_sukses_mengembalikan_id(): void
    {
        Http::fake(['wablas.com/*' => Http::response(['status' => true, 'data' => ['messages' => [['id' => 'WA123']]]])]);

        $gw = new WablasGateway($this->conn('wablas'));
        $this->assertSame('WA123', $gw->sendMessage('08123', 'halo'));

        Http::assertSent(fn ($r) => $r['phone'] === '628123' && $r['message'] === 'halo');
    }

    public function test_wablas_gagal_mengembalikan_null(): void
    {
        Http::fake(['wablas.com/*' => Http::response(['status' => false])]);

        $gw = new WablasGateway($this->conn('wablas'));
        $this->assertNull($gw->sendMessage('08123', 'halo'));
    }

    public function test_fonnte_kirim_pesan_sukses(): void
    {
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['F99']])]);

        $gw = new FonnteGateway($this->conn('fonnte'));
        $this->assertSame('F99', $gw->sendMessage('08123', 'halo'));
    }

    public function test_factory_memilih_gateway_sesuai_driver(): void
    {
        $factory = app(GatewayFactory::class);
        $this->assertInstanceOf(WablasGateway::class, $factory->make($this->conn('wablas')));
        $this->assertInstanceOf(FonnteGateway::class, $factory->make($this->conn('fonnte', ['external_id' => 'DEV2'])));
    }

    public function test_command_wa_connect_membuat_koneksi(): void
    {
        $tenant = Tenant::create(['name' => 'Toko', 'slug' => 'toko', 'status' => 'active']);

        $this->artisan('wa:connect', [
            'tenant' => 'toko',
            '--provider' => 'wablas',
            '--device' => 'DEVICE-9',
            '--token' => 'TOK',
            '--phone' => '628111',
        ])->assertSuccessful();

        $this->assertDatabaseHas('channel_connections', [
            'tenant_id' => $tenant->id, 'channel' => 'whatsapp',
            'driver' => 'wablas', 'external_id' => 'DEVICE-9',
        ]);
    }
}
