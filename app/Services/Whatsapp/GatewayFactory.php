<?php

namespace App\Services\Whatsapp;

use App\Models\ChannelConnection;
use App\Support\TenantCredentials;
use RuntimeException;

/**
 * Membuat gateway WhatsApp yang tepat dari sebuah ChannelConnection,
 * atau dari channel WhatsApp aktif milik tenant saat ini.
 */
class GatewayFactory
{
    public function __construct(protected TenantCredentials $creds) {}

    public function make(ChannelConnection $conn): WhatsappGateway
    {
        return match ($conn->driver) {
            'fonnte' => new FonnteGateway($conn),
            default => new WablasGateway($conn),
        };
    }

    /** Gateway untuk koneksi WhatsApp tenant aktif, atau null bila belum tersambung. */
    public function forActiveTenant(): ?WhatsappGateway
    {
        $conn = $this->creds->for('whatsapp');

        return $conn ? $this->make($conn) : null;
    }

    public function forActiveTenantOrFail(): WhatsappGateway
    {
        return $this->forActiveTenant()
            ?? throw new RuntimeException('Tenant belum menyambungkan WhatsApp.');
    }
}
