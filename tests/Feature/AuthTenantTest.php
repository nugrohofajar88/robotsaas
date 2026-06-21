<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_membuat_tenant_owner_dan_login(): void
    {
        $this->seed(PlanSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Budi',
            'company' => 'Toko Budi',
            'email' => 'budi@test.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@test.id')->firstOrFail();
        $tenant = Tenant::where('slug', 'toko-budi')->firstOrFail();

        $this->assertSame($tenant->id, $user->current_tenant_id);
        $this->assertSame('trial', $tenant->status);
        $this->assertSame('Free', $tenant->plan->name);
        $this->assertSame('owner', $tenant->users()->first()->pivot->role);
    }

    public function test_dashboard_menampilkan_tenant_aktif(): void
    {
        $this->seed(PlanSeeder::class);
        $this->post('/register', [
            'name' => 'Sari', 'company' => 'CV Sari',
            'email' => 'sari@test.id', 'password' => 'password', 'password_confirmation' => 'password',
        ]);

        $this->get('/dashboard')->assertOk()->assertSee('CV Sari');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_berhasil_dengan_kredensial_benar(): void
    {
        $user = User::create([
            'name' => 'Tono', 'email' => 'tono@test.id', 'password' => 'password',
        ]);

        $this->post('/login', ['email' => 'tono@test.id', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertSame($user->id, Auth::id());
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::create(['name' => 'X', 'email' => 'x@test.id', 'password' => 'password']);

        $this->from('/login')
            ->post('/login', ['email' => 'x@test.id', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
