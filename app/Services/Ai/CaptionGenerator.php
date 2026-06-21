<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generator caption media sosial — STANDALONE (memanggil Gemini REST langsung,
 * tidak bergantung pada SDK/aplikasi lain). Brand bersifat per-tenant: caller
 * mengoper nama & deskripsi bisnis tenant; ada default generik (tanpa hardcode).
 *
 * @return array{ok: bool, caption?: string, error?: string}
 */
class CaptionGenerator
{
    public function generate(string $prompt, ?string $brand = null, ?string $desc = null, ?string $persona = null, ?string $product = null): array
    {
        $key = (string) config('services.gemini.key');
        if ($key === '') {
            return ['ok' => false, 'error' => 'GEMINI_API_KEY belum diisi'];
        }

        if ($product) {
            $prompt = "Buat caption untuk produk ini:\n{$product}\n\nArahan tambahan: {$prompt}";
        }

        $model = (string) config('services.gemini.model', 'gemini-2.0-flash');
        $brand = trim((string) ($brand ?: 'bisnis Anda'));
        $descLine = $desc ? ", {$desc}" : '';
        $personaLine = $persona ? "\n- Gaya/tone: {$persona}." : '';

        $instructions = <<<TXT
        Anda copywriter media sosial untuk {$brand}{$descLine}.
        Tulis SATU caption postingan Facebook/Instagram berdasarkan permintaan pengguna:
        - Bahasa Indonesia, menarik, persuasif, dan natural (bukan kaku/robotik).
        - Pakai emoji secukupnya dan 3-6 hashtag relevan di akhir.
        - Jangan mengarang fakta spesifik (harga, alamat, angka) bila tidak diberikan.{$personaLine}
        - Hanya keluarkan teks caption-nya saja, tanpa label/penjelasan.
        TXT;

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $res = Http::timeout(30)->post($endpoint."?key={$key}", [
                'system_instruction' => ['parts' => [['text' => $instructions]]],
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        if (! $res->successful()) {
            Log::warning('caption.ai.failed', ['http' => $res->status()]);

            return ['ok' => false, 'error' => $res->json('error.message') ?? 'Gagal memanggil AI'];
        }

        $text = $res->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            return ['ok' => false, 'error' => 'Respons AI kosong'];
        }

        return ['ok' => true, 'caption' => trim($text)];
    }
}
