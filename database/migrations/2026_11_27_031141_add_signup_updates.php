<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('barangay_id')->nullable()->constrained('barangays')->restrictOnDelete();
            $table->string('street_address', 255)->nullable();
            $table->string('id_selfie_path')->nullable();
            $table->unsignedInteger('resubmission_count')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['barangay_id']);
            $table->dropColumn([
                'barangay_id',
                'street_address',
                'id_selfie_path',
                'resubmission_count',
            ]);
        });

        Schema::dropIfExists('barangays');
    }
};
