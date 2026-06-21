<?php

namespace App\Support;

use App\Models\ChannelConnection;
use RuntimeException;

/**
 * Mengambil kredensial channel milik tenant AKTIF — pengganti pola
 * config-override global (SettingsServiceProvider) dari app single-tenant.
 *
 * Service channel (WhatsappGateway, MetaService) cukup di-inject service ini,
 * lalu memanggil for()/forOrFail() per pemakaian, bukan baca config() global.
 */
class TenantCredentials
{
    public function __construct(protected Tenancy $tenancy) {}

    /** Koneksi channel tenant aktif (null jika belum tersambung). */
    public function for(string $channel): ?ChannelConnection
    {
        $tenant = $this->tenancy->current();

        if ($tenant === null) {
            return null;
        }

        return $tenant->channelConnections()
            ->where('channel', $channel)
            ->where('is_active', true)
            ->first();
    }

    /** Sama seperti for() tetapi melempar bila tenant belum menyambungkan channel. */
    public function forOrFail(string $channel): ChannelConnection
    {
        return $this->for($channel) ?? throw new RuntimeException(
            "Tenant tidak memiliki koneksi channel aktif: {$channel}"
        );
    }

    public function has(string $channel): bool
    {
        return $this->for($channel) !== null;
    }
}
