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
        Schema::table('users', function (Blueprint $table) {
            $table->string('last_name')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_initial', 1)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('contact_number', 20)->nullable()->unique();
            $table->string('valid_id_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn('reviewed_by');

            $table->dropUnique(['contact_number']);
            $table->dropIndex(['status']);

            $table->dropColumn([
                'last_name',
                'first_name',
                'middle_initial',
                'address',
                'contact_number',
                'valid_id_path',
                'profile_photo_path',
                'is_admin',
                'status',
                'rejection_reason',
                'submitted_at',
                'reviewed_at',
            ]);
        });
    }
};
