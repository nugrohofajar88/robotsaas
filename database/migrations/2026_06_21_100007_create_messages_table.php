<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 3);                 // in | out
            $table->string('sender', 10);                   // lead | operator | ai
            $table->text('body')->nullable();
            $table->string('type', 20)->default('text');
            $table->json('payload')->nullable();            // payload mentah webhook
            $table->string('wa_message_id')->nullable();    // id pesan gateway (dedup)
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
            $table->index(['tenant_id', 'wa_message_id']);  // dedup per tenant
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
