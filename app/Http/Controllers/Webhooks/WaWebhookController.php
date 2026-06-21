<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Whatsapp\ChatAutoReply;
use App\Services\Whatsapp\WaInboundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhook inbound WhatsApp (Wablas/Fonnte). Tenant aktif sudah di-resolve oleh
 * middleware tenant.webhook (by deviceId). Payload diparse generik dengan
 * fallback antar-provider.
 */
class WaWebhookController extends Controller
{
    public function handle(Request $request, WaInboundService $inbound, ChatAutoReply $autoReply): JsonResponse
    {
        // Abaikan pesan grup.
        if ($request->boolean('isGroup')) {
            return response()->json(['ignored' => 'group']);
        }

        $phone = (string) ($request->input('phone') ?? $request->input('sender') ?? '');
        $text = (string) ($request->input('message') ?? '');
        $name = $request->input('pushName') ?? $request->input('name');

        if ($phone === '' || $text === '') {
            return response()->json(['ignored' => 'no_message']);
        }

        $conv = $inbound->handleIncoming($phone, $text, is_string($name) ? $name : null);

        $autoReply->handle($conv);

        return response()->json(['ok' => true]);
    }
}
