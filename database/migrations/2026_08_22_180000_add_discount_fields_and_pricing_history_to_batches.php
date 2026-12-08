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
        Schema::table('batches', function (Blueprint $table) {
            if (!Schema::hasColumn('batches', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('mrp');
            }
            if (!Schema::hasColumn('batches', 'discount_amount')) {
                $table->decimal('discount_amount', 10, 2)->default(0.00)->after('discount_percent');
            }
        });

        if (!Schema::hasTable('batch_price_histories')) {
            Schema::create('batch_price_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('batch_no')->index();
                $table->decimal('mrp', 10, 2)->default(0.00);
                $table->decimal('old_discount_pct', 5, 2)->default(0.00);
                $table->decimal('old_discount_amount', 10, 2)->default(0.00);
                $table->decimal('old_d_price', 10, 2)->default(0.00);
                $table->decimal('new_discount_pct', 5, 2)->default(0.00);
                $table->decimal('new_discount_amount', 10, 2)->default(0.00);
                $table->decimal('new_d_price', 10, 2)->default(0.00);
                $table->string('reason')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name')->default('System Admin');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_price_histories');
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['discount_percent', 'discount_amount']);
        });
    }
};
