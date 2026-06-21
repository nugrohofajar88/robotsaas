<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20)->default('whatsapp');
            $table->string('stage', 20)->default('baru');         // baru..closing
            $table->string('temperature', 10)->default('cold');   // hot|warm|cold
            $table->unsignedTinyInteger('score')->default(0);
            $table->boolean('ai_enabled')->default(true);         // toggle ambil-alih
            $table->text('summary')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('last_delivered_at')->nullable();   // watermark receipt
            $table->timestamp('last_read_at')->nullable();
            $table->unsignedInteger('unread')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'last_message_at']);
            $table->index(['tenant_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
