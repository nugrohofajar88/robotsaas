<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PipelineTest extends TestCase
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
    }

    private function conv(string $name, string $stage = 'baru'): Conversation
    {
        return app(Tenancy::class)->run($this->tenant, function () use ($name, $stage) {
            $c = Contact::create(['phone' => '628'.random_int(100, 999), 'name' => $name, 'channel' => 'whatsapp']);

            return $c->conversations()->create(['channel' => 'whatsapp', 'stage' => $stage]);
        });
    }

    public function test_pipeline_mengelompokkan_per_stage(): void
    {
        $this->conv('Andi', 'baru');
        $this->conv('Budi', 'negosiasi');

        $this->get('/pipeline')->assertOk()
            ->assertSee('Andi')->assertSee('Budi')
            ->assertSee('Negosiasi');
    }

    public function test_pindah_stage(): void
    {
        $conv = $this->conv('Andi', 'baru');

        $this->post(route('inbox.stage', $conv->id), ['stage' => 'closing'])->assertRedirect();

        $this->assertSame('closing', $conv->fresh()->stage);
    }

    public function test_stage_tidak_valid_ditolak(): void
    {
        $conv = $this->conv('Andi');

        $this->from(route('pipeline'))
            ->post(route('inbox.stage', $conv->id), ['stage' => 'ngawur'])
            ->assertSessionHasErrors('stage');

        $this->assertSame('baru', $conv->fresh()->stage);
    }

    public function test_tak_bisa_pindah_stage_tenant_lain(): void
    {
        $b = Tenant::create(['name' => 'b', 'slug' => 'b', 'status' => 'active']);
        $other = app(Tenancy::class)->run($b, function () {
            $c = Contact::create(['phone' => '628999', 'channel' => 'whatsapp']);

            return $c->conversations()->create(['channel' => 'whatsapp']);
        });

        $this->post(route('inbox.stage', $other->id), ['stage' => 'closing'])->assertNotFound();
    }
}
