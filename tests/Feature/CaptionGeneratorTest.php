<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Ai\CaptionGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CaptionGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.gemini.key', 'TESTKEY');
        Config::set('services.gemini.model', 'gemini-test');
    }

    private function fakeGemini(string $text): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
            ]),
        ]);
    }

    public function test_generate_caption_berhasil(): void
    {
        $this->fakeGemini('Promo spesial hari ini! 🎉 #promo #diskon');

        $res = app(CaptionGenerator::class)->generate('promo diskon', 'Toko Budi');

        $this->assertTrue($res['ok']);
        $this->assertStringContainsString('Promo spesial', $res['caption']);

        // Brand tenant ikut ke instruksi sistem yang dikirim ke Gemini.
        Http::assertSent(fn ($req) => str_contains(json_encode($req->data()), 'Toko Budi'));
    }

    public function test_tanpa_api_key_mengembalikan_error(): void
    {
        Config::set('services.gemini.key', '');

        $res = app(CaptionGenerator::class)->generate('x');

        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('GEMINI_API_KEY', $res['error']);
    }

    public function test_error_api_ditangani(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota habis']], 429),
        ]);

        $res = app(CaptionGenerator::class)->generate('x');

        $this->assertFalse($res['ok']);
        $this->assertSame('quota habis', $res['error']);
    }

    public function test_endpoint_generate_mengisi_caption_ke_sesi(): void
    {
        $this->fakeGemini('Caption hasil AI #keren');

        // user + tenant + login
        $tenant = Tenant::create(['name' => 'CV Sari', 'slug' => 'cv-sari', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();

        $this->actingAs($user)
            ->post('/compose/generate', ['prompt' => 'promo lebaran'])
            ->assertRedirect(route('compose'))
            ->assertSessionHas('generated', 'Caption hasil AI #keren');
    }

    public function test_prompt_wajib(): void
    {
        $tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();

        $this->actingAs($user)->from(route('compose'))
            ->post('/compose/generate', [])
            ->assertSessionHasErrors('prompt');
    }
}
