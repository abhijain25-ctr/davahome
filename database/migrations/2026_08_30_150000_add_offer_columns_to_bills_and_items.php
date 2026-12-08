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
        if (!Schema::hasColumn('bills', 'offer_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->foreignId('offer_id')->nullable()->after('payment_details')->constrained('offers')->nullOnDelete();
                $table->decimal('promotional_discount', 12, 2)->default(0)->after('discount_amount');
            });
        }

        if (!Schema::hasColumn('bill_items', 'is_promotional_free_item')) {
            Schema::table('bill_items', function (Blueprint $table) {
                $table->boolean('is_promotional_free_item')->default(false)->after('total_amount');
                $table->foreignId('offer_id')->nullable()->after('is_promotional_free_item')->constrained('offers')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('bills', 'offer_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropForeign(['offer_id']);
                $table->dropColumn(['offer_id', 'promotional_discount']);
            });
        }

        if (Schema::hasColumn('bill_items', 'is_promotional_free_item')) {
            Schema::table('bill_items', function (Blueprint $table) {
                $table->dropForeign(['offer_id']);
                $table->dropColumn(['is_promotional_free_item', 'offer_id']);
            });
        }
    }
};
