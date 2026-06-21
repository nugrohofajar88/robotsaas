<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainTenancyTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }

    /** Simulasikan inbound: buat contact → conversation → message dalam konteks tenant. */
    private function seedThread(Tenant $t, string $phone, string $body): Message
    {
        return app(Tenancy::class)->run($t, function () use ($phone, $body) {
            $contact = Contact::create(['phone' => $phone, 'channel' => 'whatsapp']);
            $convo = $contact->conversations()->create(['channel' => 'whatsapp']);

            return $convo->messages()->create([
                'direction' => 'in', 'sender' => 'lead', 'body' => $body,
            ]);
        });
    }

    public function test_tenant_id_mengalir_ke_seluruh_rantai_domain(): void
    {
        $a = $this->tenant('a');
        $msg = $this->seedThread($a, '628111', 'halo');

        $this->assertSame($a->id, $msg->tenant_id);
        $this->assertSame($a->id, $msg->conversation->tenant_id);
        $this->assertSame($a->id, $msg->conversation->contact->tenant_id);
    }

    public function test_isolasi_antar_tenant_pada_model_domain(): void
    {
        $a = $this->tenant('a');
        $b = $this->tenant('b');
        $this->seedThread($a, '628111', 'dari A');
        $this->seedThread($b, '628222', 'dari B');

        $tenancy = app(Tenancy::class);

        $tenancy->run($a, function () {
            $this->assertSame(1, Contact::count());
            $this->assertSame(1, Conversation::count());
            $this->assertSame('628111', Contact::first()->phone);
        });
        $tenancy->run($b, function () {
            $this->assertSame('628222', Contact::first()->phone);
        });

        // Tanpa konteks: lihat semua (mis. job admin lintas tenant).
        $this->assertSame(2, Contact::count());
    }

    public function test_nomor_sama_boleh_ada_di_tenant_berbeda(): void
    {
        $a = $this->tenant('a');
        $b = $this->tenant('b');

        $this->seedThread($a, '628000', 'A');
        $this->seedThread($b, '628000', 'B'); // tidak melanggar unique (composite tenant_id+phone)

        $this->assertSame(2, Contact::withoutGlobalScope('tenant')->where('phone', '628000')->count());
    }
}
