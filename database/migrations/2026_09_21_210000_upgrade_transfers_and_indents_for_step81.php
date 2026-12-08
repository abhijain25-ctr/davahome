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
        Schema::table('stock_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfers', 'transfer_type')) {
                $table->string('transfer_type')->default('SAME_GST')->index()->after('status'); // SAME_GST, DIFFERENT_GST
            }
            if (!Schema::hasColumn('stock_transfers', 'source_gstin')) {
                $table->string('source_gstin')->nullable()->after('transfer_type');
            }
            if (!Schema::hasColumn('stock_transfers', 'destination_gstin')) {
                $table->string('destination_gstin')->nullable()->after('source_gstin');
            }
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfer_items', 'customer_hold_qty')) {
                $table->integer('customer_hold_qty')->default(0)->after('discrepancy_qty');
            }
            if (!Schema::hasColumn('stock_transfer_items', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('customer_hold_qty');
            }
            if (!Schema::hasColumn('stock_transfer_items', 'customer_name')) {
                $table->string('customer_name')->nullable()->after('customer_id');
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_items', 'fulfilled_qty')) {
                $table->integer('fulfilled_qty')->default(0)->after('order_qty');
            }
            if (!Schema::hasColumn('purchase_order_items', 'shortfall_qty')) {
                $table->integer('shortfall_qty')->default(0)->after('fulfilled_qty');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropColumn(['transfer_type', 'source_gstin', 'destination_gstin']);
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->dropColumn(['customer_hold_qty', 'customer_id', 'customer_name']);
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropColumn(['fulfilled_qty', 'shortfall_qty']);
        });
    }
};
