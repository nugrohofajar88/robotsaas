<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Support\Tenancy;
use App\Support\TenantCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChannelConnectionTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }

    public function test_token_dan_app_secret_tersimpan_terenkripsi(): void
    {
        $tenancy = app(Tenancy::class);
        $a = $this->tenant('a');

        $conn = $tenancy->run($a, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas',
            'external_id' => 'DEVICE123',
            'access_token' => 'rahasia-token', 'app_secret' => 'rahasia-secret',
        ]));

        // Nilai mentah di DB harus terenkripsi, bukan plaintext.
        $raw = DB::table('channel_connections')->where('id', $conn->id)->first();
        $this->assertNotSame('rahasia-token', $raw->access_token);
        $this->assertNotSame('rahasia-secret', $raw->app_secret);

        // Tapi via model ter-dekripsi normal.
        $this->assertSame('rahasia-token', $conn->fresh()->access_token);
    }

    public function test_tenant_credentials_mengembalikan_koneksi_tenant_aktif(): void
    {
        $tenancy = app(Tenancy::class);
        $creds = app(TenantCredentials::class);
        $a = $this->tenant('a');
        $b = $this->tenant('b');

        $tenancy->run($a, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'external_id' => 'WA-A', 'access_token' => 'token-a',
        ]));
        $tenancy->run($b, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'external_id' => 'WA-B', 'access_token' => 'token-b',
        ]));

        $tenancy->run($a, function () use ($creds) {
            $this->assertSame('token-a', $creds->forOrFail('whatsapp')->access_token);
            $this->assertNull($creds->for('instagram'));
        });
        $tenancy->run($b, function () use ($creds) {
            $this->assertSame('token-b', $creds->for('whatsapp')->access_token);
        });
    }

    public function test_resolve_tenant_dari_external_id_webhook(): void
    {
        $tenancy = app(Tenancy::class);
        $a = $this->tenant('a');
        $b = $this->tenant('b');

        $tenancy->run($a, fn () => ChannelConnection::create([
            'channel' => 'instagram', 'external_id' => 'IGSID-A', 'access_token' => 't',
        ]));
        $tenancy->run($b, fn () => ChannelConnection::create([
            'channel' => 'instagram', 'external_id' => 'IGSID-B', 'access_token' => 't',
        ]));

        // Tanpa konteks tenant (seperti di webhook): resolve via external_id.
        $conn = ChannelConnection::forExternalId('instagram', 'IGSID-B')->first();
        $this->assertNotNull($conn);
        $this->assertSame($b->id, $conn->tenant_id);
    }
}
