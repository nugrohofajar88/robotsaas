<?php

namespace App\Services\Whatsapp;

use App\Models\ChannelConnection;
use App\Services\Whatsapp\Concerns\NormalizesPhone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gateway WhatsApp via Fonnte, memakai kredensial satu ChannelConnection tenant.
 *   - Teks: POST https://api.fonnte.com/send (form: target, message)
 *   - Auth: header Authorization = "{token}"
 */
class FonnteGateway implements WhatsappGateway
{
    use NormalizesPhone;

    public function __construct(private readonly ChannelConnection $conn) {}

    public function sendMessage(string $phone, string $message): ?string
    {
        $base = rtrim((string) ($this->conn->meta['base_url'] ?? 'https://api.fonnte.com'), '/');
        $token = (string) $this->conn->access_token;

        if ($token === '') {
            Log::error('fonnte.send.no_token', ['tenant' => $this->conn->tenant_id]);

            return null;
        }

        try {
            $res = Http::withHeaders(['Authorization' => $token])
                ->asForm()->timeout(20)
                ->post($base.'/send', [
                    'target' => $this->normalize($phone),
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            Log::error('fonnte.send.exception', ['error' => $e->getMessage()]);

            return null;
        }

        $ok = $res->successful() && (bool) data_get($res->json(), 'status', false);
        $mid = (string) data_get($res->json(), 'id.0', data_get($res->json(), 'id', ''));

        Log::info('fonnte.send', ['tenant' => $this->conn->tenant_id, 'http' => $res->status(), 'ok' => $ok]);

        return $ok ? ($mid !== '' ? $mid : 'sent') : null;
    }
}
