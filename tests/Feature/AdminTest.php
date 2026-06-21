<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('admin.emails', ['dev@test.id']);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@test.id', 'password' => 'password']);
    }

    private function nonAdmin(): User
    {
        return User::create(['name' => 'X', 'email' => 'biasa@test.id', 'password' => 'password']);
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->nonAdmin())->get('/admin')->assertForbidden();
    }

    public function test_tamu_diarahkan_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_admin_melihat_semua_tenant(): void
    {
        Tenant::create(['name' => 'Toko A', 'slug' => 'a', 'status' => 'active']);
        Tenant::create(['name' => 'Toko B', 'slug' => 'b', 'status' => 'active']);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()->assertSee('Toko A')->assertSee('Toko B');
    }

    public function test_admin_menyambungkan_whatsapp_ke_tenant(): void
    {
        $tenant = Tenant::create(['name' => 'Toko A', 'slug' => 'a', 'status' => 'active']);

        $this->actingAs($this->admin())
            ->post("/admin/tenants/{$tenant->id}/whatsapp", [
                'provider' => 'wablas', 'device' => 'DEV-9', 'token' => 'TOK',
                'phone' => '628111', 'base' => 'https://sgp.wablas.com',
            ])->assertRedirect(route('admin.tenant', $tenant->id));

        $this->assertDatabaseHas('channel_connections', [
            'tenant_id' => $tenant->id, 'channel' => 'whatsapp',
            'driver' => 'wablas', 'external_id' => 'DEV-9',
        ]);
    }

    public function test_admin_menghapus_koneksi(): void
    {
        $tenant = Tenant::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        $conn = app(Tenancy::class)->run($tenant, fn () => ChannelConnection::create([
            'channel' => 'whatsapp', 'driver' => 'wablas', 'external_id' => 'D1', 'access_token' => 'T',
        ]));

        $this->actingAs($this->admin())
            ->delete("/admin/connections/{$conn->id}")
            ->assertRedirect(route('admin.tenant', $tenant->id));

        $this->assertDatabaseMissing('channel_connections', ['id' => $conn->id]);
    }
}
