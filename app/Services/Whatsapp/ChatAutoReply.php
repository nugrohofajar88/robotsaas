<?php

namespace App\Services\Whatsapp;

use App\Models\Conversation;
use App\Services\Ai\ChatReplyGenerator;
use App\Support\Tenancy;

/**
 * Auto-reply AI untuk percakapan masuk: hormati toggle per-percakapan
 * (ai_enabled) & jeda global tenant (ai_paused). Kirim via gateway tenant,
 * simpan balasan sebagai pesan keluar (sender: ai).
 */
class ChatAutoReply
{
    public function __construct(
        protected ChatReplyGenerator $ai,
        protected GatewayFactory $gateways,
        protected Tenancy $tenancy,
    ) {}

    public function handle(Conversation $conv): void
    {
        $tenant = $this->tenancy->current();

        if (! $conv->ai_enabled || $tenant === null || $tenant->ai_paused) {
            return;
        }

        $reply = $this->ai->generate($conv, $tenant);
        if ($reply === '') {
            return;
        }

        $gateway = $this->gateways->forActiveTenant();
        if ($gateway === null) {
            return;
        }

        $conv->loadMissing('contact');
        $mid = $gateway->sendMessage($conv->contact->phone, $reply);

        if ($mid !== null) {
            $conv->messages()->create([
                'direction' => 'out',
                'sender' => 'ai',
                'body' => $reply,
                'type' => 'text',
                'wa_message_id' => $mid,
            ]);
            $conv->update(['last_message_at' => now()]);
        }
    }
}
