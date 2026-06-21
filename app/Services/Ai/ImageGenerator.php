<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Generator GAMBAR AI — STANDALONE, provider-aware (OpenRouter / Gemini langsung).
 * Hasil disimpan ke disk publik, ter-scope per tenant: posts/{tenantId}/uuid.png.
 *
 * @return array{ok: bool, path?: string, url?: string, error?: string}
 */
class ImageGenerator
{
    /** @param '1:1'|'3:4'|'4:3'|'9:16'|'16:9' $aspect */
    public function generate(string $prompt, ?int $tenantId = null, string $aspect = '1:1'): array
    {
        $provider = (string) config('services.image.provider', 'openrouter');

        $img = match ($provider) {
            'gemini' => $this->viaGemini($prompt, $aspect),
            default => $this->viaOpenRouter($prompt, $aspect),
        };

        if (! $img['ok']) {
            return $img;
        }

        // Disk public_uploads = public/uploads (tanpa symlink — ramah shared hosting).
        $disk = Storage::disk('public_uploads');
        $path = 'posts/'.($tenantId ?: 'shared').'/'.Str::uuid()->toString().'.png';
        $disk->put($path, $img['binary']);

        return ['ok' => true, 'path' => $path, 'url' => $disk->url($path)];
    }

    /** @return array{ok: bool, binary?: string, error?: string} */
    protected function viaOpenRouter(string $prompt, string $aspect): array
    {
        $key = (string) config('services.openrouter.key');
        if ($key === '') {
            return ['ok' => false, 'error' => 'OPENROUTER_API_KEY belum diisi'];
        }

        $model = (string) config('services.openrouter.image_model', 'google/gemini-2.5-flash-image');
        $text = $aspect !== '1:1' ? "{$prompt}\n\nAspect ratio: {$aspect}." : $prompt;

        try {
            $res = Http::timeout(120)->withToken($key)
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => $text]],
                    'modalities' => ['image', 'text'],
                ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        if (! $res->successful()) {
            Log::warning('image.ai.failed', ['provider' => 'openrouter', 'model' => $model, 'http' => $res->status()]);

            return ['ok' => false, 'error' => $res->json('error.message') ?? 'Gagal memanggil AI gambar'];
        }

        $url = (string) $res->json('choices.0.message.images.0.image_url.url', '');

        return $this->decodeDataUri($url);
    }

    /** @return array{ok: bool, binary?: string, error?: string} */
    protected function viaGemini(string $prompt, string $aspect): array
    {
        $key = (string) config('services.gemini.key');
        if ($key === '') {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY belum diisi'];
        }

        $model = (string) config('services.gemini.image_model', 'gemini-2.5-flash-image');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $res = Http::timeout(120)->post($endpoint."?key={$key}", [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseModalities' => ['IMAGE'],
                    'imageConfig' => ['aspectRatio' => $aspect],
                ],
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        if (! $res->successful()) {
            Log::warning('image.ai.failed', ['provider' => 'gemini', 'model' => $model, 'http' => $res->status()]);

            return ['ok' => false, 'error' => $res->json('error.message') ?? 'Gagal memanggil AI gambar'];
        }

        foreach ((array) $res->json('candidates.0.content.parts', []) as $part) {
            $b64 = $part['inlineData']['data'] ?? $part['inline_data']['data'] ?? null;
            if ($b64) {
                $binary = base64_decode($b64, true);

                return $binary === false
                    ? ['ok' => false, 'error' => 'Data gambar tidak valid']
                    : ['ok' => true, 'binary' => $binary];
            }
        }

        return ['ok' => false, 'error' => 'Respons gambar kosong'];
    }

    /** Decode data URI "data:image/png;base64,XXXX" → biner. */
    protected function decodeDataUri(string $url): array
    {
        $pos = strpos($url, 'base64,');
        if ($pos === false) {
            return ['ok' => false, 'error' => 'Respons gambar kosong'];
        }

        $binary = base64_decode(substr($url, $pos + 7), true);

        return $binary === false
            ? ['ok' => false, 'error' => 'Data gambar tidak valid']
            : ['ok' => true, 'binary' => $binary];
    }
}
