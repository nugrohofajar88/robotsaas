<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->text('chat_persona')->nullable()->after('brand_persona'); // persona balasan chat
            $table->boolean('ai_paused')->default(false)->after('chat_persona'); // jeda global auto-reply
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['chat_persona', 'ai_paused']);
        });
    }
};
