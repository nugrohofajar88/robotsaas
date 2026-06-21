<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Post;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostPublishTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'a@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();
        $this->actingAs($user);
    }

    private function connect(string $channel, string $externalId): void
    {
        app(Tenancy::class)->run($this->tenant, fn () => ChannelConnection::create([
            'channel' => $channel, 'driver' => 'meta',
            'external_id' => $externalId, 'access_token' => 'TOKEN',
        ]));
    }

    private function fakeGraph(): void
    {
        Http::fake([
            '*/media_publish' => Http::response(['id' => 'IG_POSTID']),
            '*/media' => Http::response(['id' => 'CREATION1']),
            '*/feed' => Http::response(['id' => 'FB_POSTID']),
            '*/photos' => Http::response(['id' => 'X', 'post_id' => 'FB_PHOTO']),
            'graph.facebook.com/*' => Http::response(['status_code' => 'FINISHED']),
        ]);
    }

    public function test_posting_facebook_teks_saja_berhasil(): void
    {
        $this->connect('facebook', 'PAGE1');
        $this->fakeGraph();

        $this->post('/compose', [
            'caption' => 'Halo dunia', 'platforms' => ['facebook'],
        ])->assertRedirect(route('compose'));

        $post = app(Tenancy::class)->run($this->tenant, fn () => Post::first());
        $this->assertSame('published', $post->status);
        $this->assertSame('FB_POSTID', $post->fb_post_id);
        $this->assertTrue($post->result['facebook']['ok']);
    }

    public function test_posting_instagram_dengan_gambar_berhasil(): void
    {
        $this->connect('instagram', 'IG1');
        $this->fakeGraph();

        $this->post('/compose', [
            'caption' => 'Foto keren', 'image_url' => 'https://example.com/a.jpg',
            'platforms' => ['instagram'],
        ])->assertRedirect(route('compose'));

        $post = app(Tenancy::class)->run($this->tenant, fn () => Post::first());
        $this->assertSame('published', $post->status);
        $this->assertSame('IG_POSTID', $post->ig_post_id);
    }

    public function test_instagram_tanpa_gambar_gagal(): void
    {
        $this->connect('instagram', 'IG1');
        $this->fakeGraph();

        $this->post('/compose', ['caption' => 'tanpa foto', 'platforms' => ['instagram']]);

        $post = app(Tenancy::class)->run($this->tenant, fn () => Post::first());
        $this->assertSame('failed', $post->status);
        $this->assertFalse($post->result['instagram']['ok']);
        $this->assertStringContainsString('gambar', $post->result['instagram']['error']);
    }

    public function test_platform_belum_tersambung_gagal(): void
    {
        $this->fakeGraph(); // tak ada koneksi facebook

        $this->post('/compose', ['caption' => 'x', 'platforms' => ['facebook']]);

        $post = app(Tenancy::class)->run($this->tenant, fn () => Post::first());
        $this->assertSame('failed', $post->status);
        $this->assertStringContainsString('belum tersambung', $post->result['facebook']['error']);
    }

    public function test_caption_wajib(): void
    {
        $this->connect('facebook', 'PAGE1');

        $this->from(route('compose'))
            ->post('/compose', ['platforms' => ['facebook']])
            ->assertSessionHasErrors('caption');
    }

    public function test_upload_gambar_disimpan_dan_mengisi_sesi(): void
    {
        Storage::fake('public_uploads');

        $this->post('/compose/upload', ['image_file' => UploadedFile::fake()->image('foto.jpg')])
            ->assertRedirect(route('compose'))
            ->assertSessionHas('image_url');

        $files = Storage::disk('public_uploads')->allFiles('posts/'.$this->tenant->id);
        $this->assertCount(1, $files);
    }

    public function test_upload_harus_file_gambar(): void
    {
        Storage::fake('public_uploads');

        $this->from(route('compose'))
            ->post('/compose/upload', ['image_file' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image_file');
    }

    public function test_riwayat_post_terisolasi_per_tenant(): void
    {
        $this->connect('facebook', 'PAGE1');
        $this->fakeGraph();
        $this->post('/compose', ['caption' => 'punya A', 'platforms' => ['facebook']]);

        // Tenant lain tak melihat post tenant A.
        $b = Tenant::create(['name' => 'b', 'slug' => 'b', 'status' => 'active']);
        app(Tenancy::class)->run($b, fn () => $this->assertSame(0, Post::count()));
        app(Tenancy::class)->run($this->tenant, fn () => $this->assertSame(1, Post::count()));
    }
}
