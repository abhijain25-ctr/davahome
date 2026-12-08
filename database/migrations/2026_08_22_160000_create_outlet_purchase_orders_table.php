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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique()->index();
            $table->unsignedBigInteger('outlet_id')->default(1)->index();
            $table->string('outlet_name_snapshot')->default('DAVAHOME UDAIPUR');
            $table->string('outlet_code_snapshot')->default('UD-001');
            $table->string('outlet_state_snapshot')->default('Rajasthan');
            $table->string('outlet_gstin_snapshot')->default('08AALCV4046K1ZV');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name')->default('Pharmacist');
            $table->string('status')->default('DRAFT')->index(); // DRAFT, SENT, APPROVED, REJECTED, PROCESSING, READY, DISPATCHED, COMPLETED, CANCELLED
            $table->integer('total_items')->default(0);
            $table->integer('total_qty')->default(0);
            $table->decimal('total_mrp_amount', 12, 2)->default(0.00);
            $table->decimal('total_discount_amount', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            $table->unsignedBigInteger('product_id')->index();
            $table->string('product_code')->nullable();
            $table->string('product_name_snapshot');
            $table->string('salt_composition_snapshot')->nullable();
            $table->string('pack_size_snapshot')->nullable();
            $table->integer('order_qty')->default(1);
            $table->decimal('mrp_snapshot', 10, 2)->default(0.00);
            $table->decimal('discount_price_snapshot', 10, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique()->index();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->onDelete('set null');
            $table->string('source_location')->default('Central Warehouse');
            $table->unsignedBigInteger('destination_outlet_id')->default(1);
            $table->string('destination_outlet_name')->default('DAVAHOME UDAIPUR');
            $table->string('status')->default('DISPATCHED'); // DISPATCHED, RECEIVED, COMPLETED
            $table->unsignedBigInteger('dispatched_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->string('batch_no')->nullable();
            $table->date('expiry_date')->nullable();
            $table->integer('transfer_qty')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
