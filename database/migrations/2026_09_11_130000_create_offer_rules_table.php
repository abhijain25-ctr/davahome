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
        if (!Schema::hasTable('offer_rules')) {
            Schema::create('offer_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
                $table->decimal('minimum_bill_value', 12, 2)->default(0);
                $table->foreignId('free_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->integer('free_quantity')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('offers', 'outlet_id')) {
            Schema::table('offers', function (Blueprint $table) {
                $table->foreignId('outlet_id')->nullable()->after('status')->constrained('outlets')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('offers', 'outlet_id')) {
            Schema::table('offers', function (Blueprint $table) {
                $table->dropForeign(['outlet_id']);
                $table->dropColumn('outlet_id');
            });
        }
        Schema::dropIfExists('offer_rules');
    }
};
