<?php

namespace App\Services\Whatsapp;

use App\Models\ChannelConnection;
use App\Models\Tenant;

/**
 * Menempelkan koneksi WhatsApp (Wablas/Fonnte) milik developer ke sebuah tenant
 * (onboarding Model A). Dipakai oleh command wa:connect dan halaman /admin.
 */
class WhatsappConnector
{
    /**
     * @param  array{provider?:string, device:string, token:string, secret?:?string, base?:?string, phone?:?string}  $data
     */
    public function attach(Tenant $tenant, array $data): ChannelConnection
    {
        $meta = [];
        if (! empty($data['phone'])) {
            $meta['phone'] = $data['phone'];
        }
        if (! empty($data['base'])) {
            $meta['base_url'] = $data['base'];
        }

        return ChannelConnection::updateOrCreate(
            ['channel' => 'whatsapp', 'external_id' => $data['device']],
            [
                'tenant_id' => $tenant->id,
                'driver' => $data['provider'] ?? 'wablas',
                'access_token' => $data['token'],
                'app_secret' => $data['secret'] ?? null,
                'meta' => $meta,
                'is_active' => true,
            ],
        );
    }
}
