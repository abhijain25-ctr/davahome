<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_suggestions')) {
            Schema::create('purchase_suggestions', function (Blueprint $table) {
                $table->id();
                $table->string('suggestion_number', 50)->unique();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('outlet_id')->nullable();
                $table->string('sku', 100)->nullable();
                $table->integer('current_stock')->default(0);
                $table->integer('reserved_stock')->default(0);
                $table->integer('available_stock')->default(0);
                $table->integer('min_stock_level')->default(0);
                $table->integer('reorder_level')->default(0);
                $table->integer('target_stock_level')->default(0);
                $table->integer('suggested_qty')->default(0);
                $table->string('status', 40)->default('SUGGESTED');
                $table->string('priority', 20)->default('MEDIUM');
                $table->text('outlet_demand_breakdown')->nullable();
                $table->unsignedBigInteger('dismissed_by')->nullable();
                $table->timestamp('dismissed_at')->nullable();
                $table->text('dismiss_reason')->nullable();
                $table->unsignedBigInteger('purchase_id')->nullable();
                $table->unsignedBigInteger('procurement_run_id')->nullable();
                $table->string('generated_by_type', 20)->default('SYSTEM');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['product_id', 'status']);
                $table->index(['supplier_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_suggestions');
    }
};
