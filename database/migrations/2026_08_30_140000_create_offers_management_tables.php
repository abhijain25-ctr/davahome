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
        if (!Schema::hasTable('offers')) {
            Schema::create('offers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('offer_type'); // EXTRA_DISCOUNT_PERCENT, EXTRA_DISCOUNT_FLAT, FREE_PRODUCT, BUY_X_GET_Y, BILL_VALUE_BASED, PRODUCT_BASED
                $table->enum('status', ['DRAFT', 'SCHEDULED', 'ACTIVE', 'PAUSED', 'EXPIRED', 'CANCELLED'])->default('ACTIVE');
                $table->decimal('minimum_bill_value', 12, 2)->default(0);
                $table->decimal('maximum_discount', 12, 2)->nullable();
                $table->decimal('discount_percent', 5, 2)->nullable();
                $table->decimal('discount_amount', 12, 2)->nullable();
                $table->enum('apply_on', ['BASE_PRICE', 'MRP'])->default('BASE_PRICE');
                $table->integer('buy_quantity')->nullable();
                $table->foreignId('buy_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('free_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->integer('free_quantity')->nullable();
                $table->boolean('allow_stacking')->default(false);
                $table->dateTime('start_at');
                $table->dateTime('end_at');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('offer_outlets')) {
            Schema::create('offer_outlets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['offer_id', 'outlet_id']);
            });
        }

        if (!Schema::hasTable('offer_usages')) {
            Schema::create('offer_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('bill_id')->constrained('bills')->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('offer_name_snapshot');
                $table->decimal('benefit_amount', 12, 2)->default(0);
                $table->foreignId('free_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->integer('free_quantity')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offer_usages');
        Schema::dropIfExists('offer_outlets');
        Schema::dropIfExists('offers');
    }
};
