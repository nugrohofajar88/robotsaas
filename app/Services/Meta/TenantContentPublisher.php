<?php

namespace App\Services\Meta;

use App\Models\ChannelConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Publikasi konten ke FB Page & Instagram memakai kredensial koneksi TENANT
 * (bukan config global). Token & ID Page/IG diambil dari ChannelConnection.
 *
 *   - FB:  POST /{page_id}/feed (teks) atau /{page_id}/photos (gambar)
 *   - IG:  POST /{ig_id}/media (container) -> poll status -> /{ig_id}/media_publish
 *          IG WAJIB image_url publik + izin instagram_content_publish.
 *
 * @return array{ok: bool, id?: string, error?: string}
 */
class TenantContentPublisher
{
    private function base(): string
    {
        $version = (string) config('services.meta.graph_version', 'v21.0');

        return "https://graph.facebook.com/{$version}";
    }

    public function publishFacebook(ChannelConnection $fb, string $caption, ?string $imageUrl): array
    {
        $token = $fb->access_token;
        $pageId = $fb->external_id;

        try {
            $res = $imageUrl
                ? Http::withToken($token)->timeout(30)->post("{$this->base()}/{$pageId}/photos", ['url' => $imageUrl, 'caption' => $caption])
                : Http::withToken($token)->timeout(30)->post("{$this->base()}/{$pageId}/feed", ['message' => $caption]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        Log::info('post.facebook', ['ok' => $res->successful(), 'http' => $res->status()]);

        if (! $res->successful()) {
            return ['ok' => false, 'error' => $res->json('error.message') ?? $res->body()];
        }

        return ['ok' => true, 'id' => (string) ($res->json('post_id') ?? $res->json('id') ?? '')];
    }

    public function publishInstagram(ChannelConnection $ig, string $caption, ?string $imageUrl): array
    {
        if (! $imageUrl) {
            return ['ok' => false, 'error' => 'Instagram wajib menyertakan gambar (URL publik)'];
        }

        $token = $ig->access_token;
        $igId = $ig->external_id; // sudah disimpan saat onboarding — tak perlu fetch ulang

        try {
            // 1. Buat container media.
            $container = Http::withToken($token)->timeout(30)
                ->post("{$this->base()}/{$igId}/media", ['image_url' => $imageUrl, 'caption' => $caption]);

            $creationId = (string) $container->json('id', '');
            if (! $container->successful() || $creationId === '') {
                Log::warning('post.instagram.container_failed', ['http' => $container->status()]);

                return ['ok' => false, 'error' => $container->json('error.message') ?? $container->body()];
            }

            // 1b. Tunggu IG selesai memproses gambar sebelum publish.
            $ready = false;
            for ($i = 0; $i < 8; $i++) {
                $status = Http::withToken($token)->timeout(15)->get("{$this->base()}/{$creationId}", ['fields' => 'status_code']);
                $code = (string) $status->json('status_code', '');
                if ($code === 'FINISHED') {
                    $ready = true;
                    break;
                }
                if ($code === 'ERROR') {
                    return ['ok' => false, 'error' => 'Gambar gagal diproses Instagram'];
                }
                sleep(2);
            }
            if (! $ready) {
                return ['ok' => false, 'error' => 'Gambar belum siap diproses Instagram — coba publish lagi'];
            }

            // 2. Publish container.
            $publish = Http::withToken($token)->timeout(30)
                ->post("{$this->base()}/{$igId}/media_publish", ['creation_id' => $creationId]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        Log::info('post.instagram', ['ok' => $publish->successful(), 'http' => $publish->status()]);

        if (! $publish->successful()) {
            return ['ok' => false, 'error' => $publish->json('error.message') ?? $publish->body()];
        }

        return ['ok' => true, 'id' => (string) ($publish->json('id') ?? '')];
    }
}
