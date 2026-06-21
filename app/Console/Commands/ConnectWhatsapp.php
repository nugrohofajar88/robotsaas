<?php

namespace App\Console\Commands;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Onboarding WhatsApp Model A (dikelola developer). Setelah kamu menambah
 * device di Wablas/Fonnte (klien scan QR) & set webhook, daftarkan koneksinya
 * ke tenant dengan perintah ini.
 *
 *   php artisan wa:connect <tenant-slug-atau-id> --device=<deviceId> --token=<token>
 *       [--provider=wablas|fonnte] [--secret=<wablasSecret>] [--base=<baseUrl>] [--phone=<628xx>]
 */
class ConnectWhatsapp extends Command
{
    protected $signature = 'wa:connect {tenant : slug atau id tenant}
        {--provider=wablas : wablas|fonnte}
        {--device= : device id (jadi external_id untuk routing webhook)}
        {--token= : API token device}
        {--secret= : secret Wablas (opsional, untuk Authorization token.secret)}
        {--base= : base URL gateway (opsional)}
        {--phone= : nomor WA (opsional, untuk tampilan)}';

    protected $description = 'Sambungkan WhatsApp (Wablas/Fonnte) milik developer ke sebuah tenant';

    public function handle(): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))
            ->orWhere('id', $this->argument('tenant'))
            ->first();

        if (! $tenant) {
            $this->error("Tenant tidak ditemukan: {$this->argument('tenant')}");

            return self::FAILURE;
        }

        $device = (string) $this->option('device');
        $token = (string) $this->option('token');
        if ($device === '' || $token === '') {
            $this->error('--device dan --token wajib diisi.');

            return self::FAILURE;
        }

        $meta = [];
        if ($phone = $this->option('phone')) {
            $meta['phone'] = $phone;
        }
        if ($base = $this->option('base')) {
            $meta['base_url'] = $base;
        }

        $conn = ChannelConnection::updateOrCreate(
            ['channel' => 'whatsapp', 'external_id' => $device],
            [
                'tenant_id' => $tenant->id,
                'driver' => $this->option('provider'),
                'access_token' => $token,
                'app_secret' => $this->option('secret') ?: null,
                'meta' => $meta,
                'is_active' => true,
            ],
        );

        $this->info("WhatsApp tersambung ke tenant '{$tenant->name}' (device {$device}, driver {$conn->driver}).");

        return self::SUCCESS;
    }
}
