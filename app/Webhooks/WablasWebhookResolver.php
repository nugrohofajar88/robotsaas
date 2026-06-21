<?php

namespace App\Webhooks;

use App\Models\ChannelConnection;
use App\Webhooks\Contracts\WebhookResolver;
use Illuminate\Http\Request;

/**
 * Wablas WhatsApp webhook. Payload flat; device diidentifikasi via deviceId.
 * Wablas tidak menandatangani payload (keaslian dijaga lewat secret di URL),
 * jadi verifikasi dicocokkan ke channel_connections.webhook_secret bila diisi.
 */
class WablasWebhookResolver implements WebhookResolver
{
    public function channel(Request $request): string
    {
        return 'whatsapp';
    }

    public function externalId(Request $request): ?string
    {
        return $request->input('deviceId') ?? $request->input('device');
    }

    public function verifySignature(Request $request, ChannelConnection $connection): bool
    {
        // Tanpa webhook_secret tersimpan → terima (keaslian via secret URL/routing).
        if (empty($connection->webhook_secret)) {
            return true;
        }

        $provided = $request->query('secret') ?? $request->input('secret');

        return is_string($provided) && hash_equals($connection->webhook_secret, $provided);
    }
}
