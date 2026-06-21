<?php

namespace App\Services\Whatsapp;

/**
 * Kontrak gateway WhatsApp per-tenant. Implementasi: WablasGateway / FonnteGateway.
 * Dikonstruksi dari satu ChannelConnection (token & konfigurasi milik tenant).
 */
interface WhatsappGateway
{
    /** Kirim teks. Mengembalikan message id gateway bila sukses, null bila gagal. */
    public function sendMessage(string $phone, string $message): ?string;

    /** Normalkan nomor (08xx -> 62xx). */
    public function normalize(string $phone): string;
}
