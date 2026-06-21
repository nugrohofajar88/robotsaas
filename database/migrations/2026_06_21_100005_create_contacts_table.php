<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('phone', 30)->nullable();         // null untuk kontak Meta
            $table->string('psid', 64)->nullable();          // PSID / IGSID
            $table->string('email')->nullable();
            $table->string('channel', 20)->default('whatsapp');
            $table->json('prefs')->nullable();
            $table->timestamp('lead_since')->nullable();
            $table->timestamps();

            // Identitas unik PER tenant (bukan global) — tenant beda boleh punya nomor sama.
            $table->unique(['tenant_id', 'phone']);
            $table->index(['tenant_id', 'channel', 'psid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
