<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to add batch lifecycle and deactivation fields.
     */
    public function up(): void
    {
        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (!Schema::hasColumn('batches', 'is_active')) {
                    $table->boolean('is_active')->default(true)->index()->after('status');
                }
                if (!Schema::hasColumn('batches', 'deactivated_at')) {
                    $table->timestamp('deactivated_at')->nullable()->after('is_active');
                }
                if (!Schema::hasColumn('batches', 'deactivated_by')) {
                    $table->foreignId('deactivated_by')->nullable()->after('deactivated_at')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('batches', 'deactivation_reason')) {
                    $table->string('deactivation_reason')->nullable()->after('deactivated_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (Schema::hasColumn('batches', 'deactivated_by')) {
                    $table->dropForeign(['deactivated_by']);
                    $table->dropColumn('deactivated_by');
                }
                $table->dropColumn(['is_active', 'deactivated_at', 'deactivation_reason']);
            });
        }
    }
};
