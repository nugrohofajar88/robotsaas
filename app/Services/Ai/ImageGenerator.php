<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Generator GAMBAR AI — STANDALONE (Gemini Imagen REST langsung, tanpa SDK).
 * Hasil disimpan ke disk publik, ter-scope per tenant: posts/{tenantId}/uuid.png.
 *
 * @return array{ok: bool, path?: string, url?: string, error?: string}
 */
class ImageGenerator
{
    /** @param '1:1'|'3:4'|'4:3'|'9:16'|'16:9' $aspect */
    public function generate(string $prompt, ?int $tenantId = null, string $aspect = '1:1'): array
    {
        $key = (string) config('services.gemini.key');
        if ($key === '') {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY belum diisi'];
        }

        // Model gemini-*-image ("nano banana") pakai generateContent + inlineData,
        // tersedia di free-tier (Imagen :predict hanya untuk paket berbayar).
        $model = (string) config('services.gemini.image_model', 'gemini-2.5-flash-image');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $res = Http::timeout(60)->post($endpoint."?key={$key}", [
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
            Log::warning('image.ai.failed', ['model' => $model, 'http' => $res->status()]);

            return ['ok' => false, 'error' => $res->json('error.message') ?? 'Gagal memanggil AI gambar'];
        }

        // Cari part yang berisi data gambar (inlineData / inline_data).
        $b64 = null;
        foreach ((array) $res->json('candidates.0.content.parts', []) as $part) {
            $b64 = $part['inlineData']['data'] ?? $part['inline_data']['data'] ?? null;
            if ($b64) {
                break;
            }
        }
        if (! is_string($b64) || $b64 === '') {
            return ['ok' => false, 'error' => 'Respons gambar kosong'];
        }

        $binary = base64_decode($b64, true);
        if ($binary === false) {
            return ['ok' => false, 'error' => 'Data gambar tidak valid'];
        }

        $path = 'posts/'.($tenantId ?: 'shared').'/'.Str::uuid()->toString().'.png';
        Storage::disk('public')->put($path, $binary);

        return ['ok' => true, 'path' => $path, 'url' => Storage::disk('public')->url($path)];
    }
}
