<?php

namespace App\Webhooks;

use App\Models\ChannelConnection;
use App\Webhooks\Contracts\WebhookResolver;
use Illuminate\Http\Request;

/**
 * Meta Graph webhook (Facebook Messenger + Instagram).
 * - object=instagram → channel instagram (external_id = IGSID di entry[].id)
 * - selain itu        → channel messenger (external_id = Page ID di entry[].id)
 * Signature: header X-Hub-Signature-256 = 'sha256='.hmac_sha256(rawBody, app_secret).
 */
class MetaWebhookResolver implements WebhookResolver
{
    public function channel(Request $request): string
    {
        return $request->input('object') === 'instagram' ? 'instagram' : 'messenger';
    }

    public function externalId(Request $request): ?string
    {
        return $request->input('entry.0.id');
    }

    public function verifySignature(Request $request, ChannelConnection $connection): bool
    {
        $header = $request->header('X-Hub-Signature-256');
        $secret = $connection->app_secret;

        if (! $header || ! $secret) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $header);
    }
}
