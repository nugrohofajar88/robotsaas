<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_tenant_render(): void
    {
        $tenant = Tenant::create(['name' => 'Toko', 'slug' => 'toko', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        $this->actingAs($user);

        foreach (['/dashboard', '/inbox', '/pipeline', '/compose', '/products', '/products/create', '/categories', '/channels', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_halaman_admin_render(): void
    {
        Config::set('admin.emails', ['dev@test.id']);
        $tenant = Tenant::create(['name' => 'Toko', 'slug' => 'toko', 'status' => 'active']);
        $admin = User::create(['name' => 'Dev', 'email' => 'dev@test.id', 'password' => 'password']);
        $this->actingAs($admin);

        $this->get('/admin')->assertOk();
        $this->get("/admin/tenants/{$tenant->id}")->assertOk();
    }
}
