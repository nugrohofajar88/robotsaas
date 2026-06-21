<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('brand_name')->nullable()->after('name');       // default: name
            $table->string('brand_description')->nullable()->after('brand_name');
            $table->text('brand_persona')->nullable()->after('brand_description'); // gaya/tone caption AI
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['brand_name', 'brand_description', 'brand_persona']);
        });
    }
};
