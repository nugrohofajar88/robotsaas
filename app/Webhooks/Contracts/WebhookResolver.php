<?php

namespace App\Webhooks\Contracts;

use App\Models\ChannelConnection;
use Illuminate\Http\Request;

/**
 * Mengekstrak identitas tenant dari payload webhook satu platform.
 * Implementasi: Meta (messenger/instagram), Wablas, Fonnte.
 */
interface WebhookResolver
{
    /** Channel logis dari payload: whatsapp|messenger|instagram. */
    public function channel(Request $request): string;

    /** ID eksternal untuk memetakan ke channel_connections (Page ID / IGSID / device WA). */
    public function externalId(Request $request): ?string;

    /** Verifikasi keaslian payload memakai kredensial koneksi tenant. */
    public function verifySignature(Request $request, ChannelConnection $connection): bool;
}
