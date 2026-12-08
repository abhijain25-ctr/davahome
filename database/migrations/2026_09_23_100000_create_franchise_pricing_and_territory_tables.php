<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Franchise Price Rules
        if (!Schema::hasTable('franchise_price_rules')) {
            Schema::create('franchise_price_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id')->nullable(); // null means global franchise rule
                $table->unsignedBigInteger('product_id')->nullable(); // null means global store rule
                $table->enum('price_type', ['MARKUP_PERCENT', 'CUSTOM_MRP', 'CUSTOM_SELLING_PRICE'])->default('CUSTOM_SELLING_PRICE');
                $table->decimal('override_value', 12, 2);
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamps();

                $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade');
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }

        // 2. Franchise Territories
        if (!Schema::hasTable('franchise_territories')) {
            Schema::create('franchise_territories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('code')->unique();
                $table->string('pincode_start', 10)->nullable();
                $table->string('pincode_end', 10)->nullable();
                $table->unsignedBigInteger('assigned_outlet_id')->nullable();
                $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
                $table->timestamps();

                $table->foreign('assigned_outlet_id')->references('id')->on('outlets')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('franchise_territories');
        Schema::dropIfExists('franchise_price_rules');
    }
};
