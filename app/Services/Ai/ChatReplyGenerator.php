<?php

namespace App\Services\Ai;

use App\Models\Conversation;
use App\Models\Tenant;
use App\Support\ProductCatalog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Menghasilkan SATU balasan chat untuk sebuah percakapan — STANDALONE (Gemini
 * REST). Persona diambil dari tenant (chat_persona + brand). '' bila gagal.
 */
class ChatReplyGenerator
{
    public function generate(Conversation $conv, Tenant $tenant): string
    {
        $key = (string) config('services.gemini.key');
        if ($key === '') {
            return '';
        }

        $conv->load(['messages' => fn ($q) => $q->orderBy('id')]);
        $history = $conv->messages
            ->map(fn ($m) => ($m->sender === 'lead' ? 'Pengguna' : 'Asisten').': '.$m->body)
            ->implode("\n");

        $brand = $tenant->brandName();
        $descLine = $tenant->brand_description ? ", {$tenant->brand_description}" : '';
        $persona = $tenant->chat_persona
            ?: 'Asisten customer service yang ramah, membantu, dan menjawab singkat.';

        $catalog = ProductCatalog::forTenant($tenant);
        $catalogBlock = $catalog !== ''
            ? "\n\nKatalog produk kami (acuan harga & stok):\n{$catalog}\n"
                ."Jika pelanggan menanyakan produk/harga/stok, jawab BERDASARKAN katalog ini. "
                .'Bila produk tidak ada di katalog, katakan belum tersedia. Jangan mengarang harga/stok.'
            : '';

        $instructions = <<<TXT
        Anda {$persona}
        Anda mewakili {$brand}{$descLine}, membalas pesan WhatsApp pelanggan.
        - Bahasa Indonesia, natural, sopan, tidak kaku.
        - Jawab langsung ke kebutuhan pelanggan; jangan mengarang fakta (harga, stok) bila tidak diberikan.
        - Hanya keluarkan teks balasannya saja, tanpa label.{$catalogBlock}
        TXT;

        $model = (string) config('services.gemini.model', 'gemini-2.0-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = "Riwayat percakapan:\n{$history}\n\nTulis SATU balasan terbaik untuk pesan terakhir pengguna.";

        try {
            $res = Http::timeout(30)->post($endpoint."?key={$key}", [
                'system_instruction' => ['parts' => [['text' => $instructions]]],
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]);
        } catch (\Throwable $e) {
            Log::warning('chat.ai.failed', ['conversation' => $conv->id, 'error' => $e->getMessage()]);

            return '';
        }

        if (! $res->successful()) {
            Log::warning('chat.ai.failed', ['conversation' => $conv->id, 'http' => $res->status()]);

            return '';
        }

        $text = $res->json('candidates.0.content.parts.0.text');

        return is_string($text) ? trim($text) : '';
    }
}
