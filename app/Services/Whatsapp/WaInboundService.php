<?php

namespace App\Services\Whatsapp;

use App\Models\Contact;
use App\Models\Conversation;
use App\Services\Whatsapp\Concerns\NormalizesPhone;

/**
 * Memproses pesan WhatsApp masuk untuk CRM (tenant aktif sudah di-set oleh
 * middleware webhook): cari/buat Contact + Conversation, simpan pesan masuk.
 * Auto-reply AI ditangani terpisah (lihat ChatAutoReply).
 */
class WaInboundService
{
    use NormalizesPhone;

    public function handleIncoming(string $phone, string $text, ?string $name = null): Conversation
    {
        $phone = $this->normalize($phone);

        $contact = Contact::firstOrCreate(
            ['phone' => $phone],
            ['name' => $name ?: $phone, 'channel' => 'whatsapp', 'lead_since' => now()],
        );

        if ($name && $contact->name === $phone) {
            $contact->update(['name' => $name]);
        }

        $conv = $contact->conversations()->firstOrCreate(
            ['channel' => 'whatsapp'],
            ['stage' => 'baru', 'temperature' => 'cold', 'score' => 0, 'ai_enabled' => true],
        );

        $conv->messages()->create([
            'direction' => 'in',
            'sender' => 'lead',
            'body' => $text,
            'type' => 'text',
        ]);

        $conv->increment('unread');
        $conv->update(['last_message_at' => now()]);

        return $conv;
    }
}
