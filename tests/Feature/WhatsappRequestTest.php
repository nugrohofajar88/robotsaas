<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\WhatsappRequest;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class WhatsappRequestTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Toko', 'slug' => 'toko', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();
        $this->actingAs($user);
    }

    public function test_klien_mengajukan_nomor_dan_alamat(): void
    {
        $this->post('/channels/whatsapp-request', [
            'phone' => '08123456789', 'address' => 'Jl. Merdeka 1, Jakarta', 'note' => 'CS utama',
        ])->assertRedirect(route('channels'));

        $this->assertDatabaseHas('whatsapp_requests', [
            'tenant_id' => $this->tenant->id, 'phone' => '08123456789',
            'address' => 'Jl. Merdeka 1, Jakarta', 'status' => 'pending',
        ]);
    }

    public function test_nomor_dan_alamat_wajib(): void
    {
        $this->from(route('channels'))
            ->post('/channels/whatsapp-request', ['phone' => ''])
            ->assertSessionHasErrors(['phone', 'address']);
    }

    public function test_ajukan_ulang_memperbarui_bukan_duplikat(): void
    {
        $this->post('/channels/whatsapp-request', ['phone' => '0811', 'address' => 'A']);
        $this->post('/channels/whatsapp-request', ['phone' => '0822', 'address' => 'B baru']);

        app(Tenancy::class)->run($this->tenant, function () {
            $this->assertSame(1, WhatsappRequest::count());
            $this->assertSame('0822', WhatsappRequest::first()->phone);
        });
    }

    public function test_admin_melihat_dan_menyambungkan_menutup_permintaan(): void
    {
        Config::set('admin.emails', ['dev@test.id']);
        $admin = User::create(['name' => 'Dev', 'email' => 'dev@test.id', 'password' => 'password']);

        // Klien ajukan.
        $this->post('/channels/whatsapp-request', ['phone' => '0899', 'address' => 'Alamat klien']);

        // Admin lihat permintaan di detail tenant.
        $this->actingAs($admin)->get("/admin/tenants/{$this->tenant->id}")
            ->assertOk()->assertSee('0899')->assertSee('Alamat klien');

        // Admin sambungkan WA → permintaan jadi connected.
        $this->actingAs($admin)->post("/admin/tenants/{$this->tenant->id}/whatsapp", [
            'provider' => 'wablas', 'device' => 'DEV1', 'token' => 'T',
        ])->assertRedirect();

        $this->assertDatabaseHas('whatsapp_requests', ['phone' => '0899', 'status' => 'connected']);
    }
}
