<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Ai\ImageGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.image.provider', 'openrouter');
        Config::set('services.openrouter.key', 'TESTKEY');
        Config::set('services.openrouter.image_model', 'google/gemini-2.5-flash-image');
        Storage::fake('public');
    }

    private function fakeImagen(): void
    {
        $dataUri = 'data:image/png;base64,'.base64_encode('FAKE_PNG_BYTES');
        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [['message' => ['images' => [
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                ]]]],
            ]),
        ]);
    }

    public function test_generate_gambar_disimpan_ke_disk_publik(): void
    {
        $this->fakeImagen();

        $res = app(ImageGenerator::class)->generate('foto produk', 7);

        $this->assertTrue($res['ok']);
        $this->assertStringStartsWith('posts/7/', $res['path']);
        Storage::disk('public')->assertExists($res['path']);
        $this->assertStringContainsString('/storage/posts/7/', $res['url']);
    }

    public function test_tanpa_key_error(): void
    {
        Config::set('services.openrouter.key', '');

        $res = app(ImageGenerator::class)->generate('x');

        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('OPENROUTER_API_KEY', $res['error']);
    }

    public function test_error_api_ditangani(): void
    {
        Http::fake([
            'openrouter.ai/*' => Http::response(['error' => ['message' => 'quota habis']], 429),
        ]);

        $res = app(ImageGenerator::class)->generate('x');

        $this->assertFalse($res['ok']);
        $this->assertSame('quota habis', $res['error']);
    }

    public function test_endpoint_image_mengisi_image_url_ke_sesi(): void
    {
        $this->fakeImagen();

        $tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();

        $res = $this->actingAs($user)
            ->post('/compose/image', ['image_prompt' => 'foto produk', 'aspect' => '1:1']);

        $res->assertRedirect(route('compose'));
        $this->assertStringContainsString('/storage/posts/'.$tenant->id.'/', session('image_url'));
    }
}
