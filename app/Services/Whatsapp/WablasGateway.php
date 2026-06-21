<?php

namespace App\Services\Whatsapp;

use App\Models\ChannelConnection;
use App\Services\Whatsapp\Concerns\NormalizesPhone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gateway WhatsApp via Wablas, memakai kredensial satu ChannelConnection tenant.
 *   - Teks: POST {base}/api/send-message (form: phone, message)
 *   - Auth: header Authorization = "{token}.{secret}" (v2) atau "{token}" (v1)
 */
class WablasGateway implements WhatsappGateway
{
    use NormalizesPhone;

    public function __construct(private readonly ChannelConnection $conn) {}

    public function sendMessage(string $phone, string $message): ?string
    {
        $base = rtrim((string) ($this->conn->meta['base_url'] ?? 'https://wablas.com'), '/');
        $token = (string) $this->conn->access_token;
        $secret = (string) $this->conn->app_secret;

        if ($token === '') {
            Log::error('wablas.send.no_token', ['tenant' => $this->conn->tenant_id]);

            return null;
        }

        $authorization = $secret !== '' ? $token.'.'.$secret : $token;

        try {
            $res = Http::withHeaders(['Authorization' => $authorization])
                ->asForm()->timeout(20)
                ->post($base.'/api/send-message', [
                    'phone' => $this->normalize($phone),
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            Log::error('wablas.send.exception', ['error' => $e->getMessage()]);

            return null;
        }

        $ok = $res->successful() && (bool) data_get($res->json(), 'status', false);
        $mid = (string) data_get($res->json(), 'data.messages.0.id', '');

        Log::info('wablas.send', ['tenant' => $this->conn->tenant_id, 'http' => $res->status(), 'ok' => $ok]);

        return $ok ? ($mid !== '' ? $mid : 'sent') : null;
    }
}
