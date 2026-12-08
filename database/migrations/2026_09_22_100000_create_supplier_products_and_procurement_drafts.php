<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('supplier_products')) {
            Schema::create('supplier_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('supplier_sku')->nullable();
                $table->decimal('purchase_rate', 10, 2);
                $table->decimal('ptr', 10, 2)->nullable();
                $table->decimal('mrp', 10, 2)->nullable();
                $table->boolean('is_preferred')->default(false);
                $table->string('status', 30)->default('active');
                $table->timestamps();

                $table->unique(['supplier_id', 'product_id']);
            });
        }

        if (!Schema::hasTable('central_procurement_runs')) {
            Schema::create('central_procurement_runs', function (Blueprint $table) {
                $table->id();
                $table->string('run_number', 50)->unique();
                $table->string('status', 40)->default('DRAFT_PO');
                $table->integer('total_skus')->default(0);
                $table->integer('total_shortfall_qty')->default(0);
                $table->decimal('total_estimated_amount', 12, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('central_procurement_items')) {
            Schema::create('central_procurement_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('procurement_run_id')->constrained('central_procurement_runs')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('product_name');
                $table->integer('total_demand_qty');
                $table->integer('central_stock_allocated_qty')->default(0);
                $table->integer('shortfall_qty');
                $table->integer('proposed_qty');
                $table->integer('received_qty')->default(0);
                $table->decimal('unit_price', 10, 2)->default(0.00);
                $table->decimal('ptr', 10, 2)->nullable();
                $table->decimal('mrp', 10, 2)->nullable();
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->string('status', 40)->default('DRAFT_PO');
                $table->text('outlet_demand_breakdown')->nullable();
                $table->text('override_reason')->nullable();
                $table->unsignedBigInteger('purchase_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('central_procurement_items');
        Schema::dropIfExists('central_procurement_runs');
        Schema::dropIfExists('supplier_products');
    }
};
