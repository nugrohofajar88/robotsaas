<?php

namespace App\Http\Middleware;

use App\Models\ChannelConnection;
use App\Support\Tenancy;
use App\Webhooks\Contracts\WebhookResolver;
use App\Webhooks\FonnteWebhookResolver;
use App\Webhooks\MetaWebhookResolver;
use App\Webhooks\WablasWebhookResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pakai pada endpoint webhook: ->middleware('tenant.webhook:meta').
 *
 * Alur: ekstrak external_id dari payload → cari channel_connections (lintas
 * tenant) → set tenant aktif → verifikasi signature pakai kredensial koneksi →
 * lampirkan koneksi ke request (ambil via $request->attributes->get('connection')).
 *
 * Catatan: handshake verifikasi GET Meta (hub.challenge) ditangani di controller,
 * bukan di sini (middleware ini untuk POST event).
 */
class ResolveTenantFromWebhook
{
    /** @var array<string, class-string<WebhookResolver>> */
    protected array $resolvers = [
        'meta' => MetaWebhookResolver::class,
        'wablas' => WablasWebhookResolver::class,
        'fonnte' => FonnteWebhookResolver::class,
    ];

    public function __construct(protected Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next, string $platform): Response
    {
        $class = $this->resolvers[$platform] ?? null;
        abort_if($class === null, 404, "Unknown webhook platform: {$platform}");

        /** @var WebhookResolver $resolver */
        $resolver = app($class);

        $channel = $resolver->channel($request);
        $externalId = $resolver->externalId($request);

        // Balas 200 agar platform tidak retry untuk payload yang memang tak bisa dipetakan.
        if (! $externalId) {
            Log::warning('webhook.no_external_id', ['platform' => $platform]);

            return response()->json(['ignored' => 'no_external_id']);
        }

        $connection = ChannelConnection::forExternalId($channel, $externalId)
            ->where('is_active', true)
            ->first();

        if (! $connection) {
            Log::warning('webhook.unknown_tenant', [
                'platform' => $platform, 'channel' => $channel, 'external_id' => $externalId,
            ]);

            return response()->json(['ignored' => 'unknown_tenant']);
        }

        if (! $resolver->verifySignature($request, $connection)) {
            Log::warning('webhook.bad_signature', [
                'platform' => $platform, 'tenant_id' => $connection->tenant_id,
            ]);

            return response()->json(['error' => 'bad_signature'], 403);
        }

        $this->tenancy->set($connection->tenant);
        $request->attributes->set('connection', $connection);

        return $next($request);
    }
}
