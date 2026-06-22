<?php

namespace App\Console\Commands;

use App\Models\Contact;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Console\Command;

/**
 * Mengisi inbox sebuah tenant dengan contoh percakapan WhatsApp (demo).
 * Idempotent: kontak demo dibuat ulang tiap dijalankan.
 *
 *   php artisan demo:inbox <tenant-slug-atau-id>
 */
class SeedDemoInbox extends Command
{
    protected $signature = 'demo:inbox {tenant : slug atau id tenant}';

    protected $description = 'Isi inbox tenant dengan contoh percakapan WhatsApp';

    public function handle(Tenancy $tenancy): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))
            ->orWhere('id', $this->argument('tenant'))->first();

        if (! $tenant) {
            $this->error("Tenant tidak ditemukan: {$this->argument('tenant')}");

            return self::FAILURE;
        }

        $threads = [
            [
                'name' => 'Rina Kurnia', 'phone' => '628990000001', 'stage' => 'baru',
                'temp' => 'warm', 'ai' => true, 'unread' => 2, 'mins' => 3,
                'msgs' => [
                    ['lead', 'Halo kak, jus alpukatnya masih ready?'],
                    ['ai', 'Halo kak Rina! 😊 Jus Alpukat ready ya, Rp 18.000/cup. Mau pesan berapa?'],
                    ['lead', 'Boleh 2 ya kak, diantar ke Jl. Melati no 5'],
                ],
            ],
            [
                'name' => 'Budi Santoso', 'phone' => '628990000002', 'stage' => 'terkualifikasi',
                'temp' => 'warm', 'ai' => true, 'unread' => 0, 'mins' => 95,
                'msgs' => [
                    ['lead', 'Min, ada paket jus untuk acara? buat 30 orang'],
                    ['ai', 'Tentu kak! Untuk 30 cup ada harga spesial Rp 15.000/cup. Boleh kami buatkan penawarannya?'],
                    ['lead', 'Oke nanti saya kabari lagi ya'],
                ],
            ],
            [
                'name' => 'Pak Andre', 'phone' => '628990000003', 'stage' => 'negosiasi',
                'temp' => 'hot', 'ai' => false, 'unread' => 1, 'mins' => 320,
                'msgs' => [
                    ['lead', 'Kalau ambil 50 cup bisa kurang harganya?'],
                    ['operator', 'Bisa pak, untuk 50 cup kami kasih Rp 14.000/cup. Sudah termasuk antar.'],
                    ['lead', 'Boleh saya pikir dulu, nanti sore saya konfirmasi'],
                ],
            ],
            [
                'name' => 'Siti Aminah', 'phone' => '628990000004', 'stage' => 'closing',
                'temp' => 'hot', 'ai' => true, 'unread' => 0, 'mins' => 1440,
                'msgs' => [
                    ['lead', 'Sudah saya transfer ya kak untuk pesanan 10 cup'],
                    ['ai', 'Terima kasih kak Siti! 🙏 Pembayaran sudah kami terima, pesanan langsung kami proses & antar hari ini.'],
                ],
            ],
            [
                'name' => 'Toko Berkah', 'phone' => '628990000005', 'stage' => 'selesai',
                'temp' => 'warm', 'ai' => true, 'unread' => 0, 'mins' => 3000,
                'msgs' => [
                    ['lead', 'Pesanan sudah sampai, rasanya enak. Makasih!'],
                    ['ai', 'Senang dengarnya kak! 😍 Ditunggu order berikutnya ya. Sehat selalu!'],
                ],
            ],
        ];

        $tenancy->run($tenant, function () use ($threads) {
            foreach ($threads as $t) {
                $contact = Contact::updateOrCreate(
                    ['phone' => $t['phone']],
                    ['name' => $t['name'], 'channel' => 'whatsapp', 'lead_since' => now()->subDays(7)],
                );

                $conv = $contact->conversations()->firstOrCreate(['channel' => 'whatsapp']);
                $conv->messages()->delete();

                $base = now()->subMinutes($t['mins']);
                foreach ($t['msgs'] as $i => [$sender, $body]) {
                    $conv->messages()->create([
                        'direction' => $sender === 'lead' ? 'in' : 'out',
                        'sender' => $sender,
                        'body' => $body,
                        'type' => 'text',
                        'created_at' => $base->copy()->addMinutes($i),
                        'updated_at' => $base->copy()->addMinutes($i),
                    ]);
                }

                $conv->update([
                    'stage' => $t['stage'],
                    'temperature' => $t['temp'],
                    'ai_enabled' => $t['ai'],
                    'unread' => $t['unread'],
                    'last_message_at' => $base->copy()->addMinutes(count($t['msgs'])),
                ]);
            }
        });

        $this->info("Inbox tenant '{$tenant->name}' diisi ".count($threads).' contoh percakapan.');

        return self::SUCCESS;
    }
}
