<?php

namespace App\Webhooks;

use App\Models\ChannelConnection;
use App\Webhooks\Contracts\WebhookResolver;
use Illuminate\Http\Request;

/**
 * Fonnte WhatsApp webhook. Nomor device pengirim ada di field `device`.
 * Sama seperti Wablas: cocokkan ke webhook_secret bila diisi.
 */
class FonnteWebhookResolver implements WebhookResolver
{
    public function channel(Request $request): string
    {
        return 'whatsapp';
    }

    public function externalId(Request $request): ?string
    {
        return $request->input('device');
    }

    public function verifySignature(Request $request, ChannelConnection $connection): bool
    {
        if (empty($connection->webhook_secret)) {
            return true;
        }

        $provided = $request->query('secret') ?? $request->input('secret');

        return is_string($provided) && hash_equals($connection->webhook_secret, $provided);
    }
}
