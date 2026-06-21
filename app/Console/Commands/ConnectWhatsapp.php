<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Whatsapp\WhatsappConnector;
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

    public function handle(WhatsappConnector $connector): int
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

        $conn = $connector->attach($tenant, [
            'provider' => $this->option('provider'),
            'device' => $device,
            'token' => $token,
            'secret' => $this->option('secret') ?: null,
            'base' => $this->option('base') ?: null,
            'phone' => $this->option('phone') ?: null,
        ]);

        $this->info("WhatsApp tersambung ke tenant '{$tenant->name}' (device {$device}, driver {$conn->driver}).");

        return self::SUCCESS;
    }
}
