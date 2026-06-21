<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('channel'); // whatsapp|messenger|instagram
            $table->string('driver')->nullable(); // fonnte|wablas|meta
            // ID eksternal untuk routing webhook → tenant: Page ID / IGSID / device/nomor WA
            $table->string('external_id');
            $table->text('access_token')->nullable();   // encrypted
            $table->timestamp('token_expires_at')->nullable();
            $table->text('app_secret')->nullable();      // encrypted
            $table->string('webhook_secret')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Satu external_id hanya boleh milik satu koneksi per channel (kunci routing).
            $table->unique(['channel', 'external_id']);
            $table->index(['tenant_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_connections');
    }
};
