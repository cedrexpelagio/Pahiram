<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('price_per_day', 8, 2)->nullable()->after('price_per_hour');
            $table->unsignedTinyInteger('weekly_discount_percent')->default(0)->after('price_per_day');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['price_per_day', 'weekly_discount_percent']);
        });
    }
};