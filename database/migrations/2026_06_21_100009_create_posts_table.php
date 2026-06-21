<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->text('prompt')->nullable();         // prompt AI (opsional, untuk caption AI nanti)
            $table->text('caption');
            $table->string('image_url')->nullable();     // URL gambar publik (wajib utk IG)
            $table->json('platforms');                   // ["facebook","instagram"]
            $table->string('status')->default('pending'); // pending|published|failed
            $table->string('fb_post_id')->nullable();
            $table->string('ig_post_id')->nullable();
            $table->json('result')->nullable();          // detail per platform {ok,id,error}
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
