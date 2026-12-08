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
            if (!Schema::hasColumn('stock_transfers', 'source_outlet_id')) {
                $table->unsignedBigInteger('source_outlet_id')->default(1)->nullable()->index()->after('source_location');
            }
            if (!Schema::hasColumn('stock_transfers', 'source_outlet_name')) {
                $table->string('source_outlet_name')->default('Central Warehouse')->nullable()->after('source_outlet_id');
            }
            if (!Schema::hasColumn('stock_transfers', 'notes')) {
                $table->text('notes')->nullable()->after('received_at');
            }
            if (!Schema::hasColumn('stock_transfers', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('dispatched_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('dispatched_at');
            }
            if (!Schema::hasColumn('stock_transfers', 'cancelled_by')) {
                $table->unsignedBigInteger('cancelled_by')->nullable()->after('received_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('received_at');
            }
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfer_items', 'received_qty')) {
                $table->integer('received_qty')->default(0)->after('transfer_qty');
            }
            if (!Schema::hasColumn('stock_transfer_items', 'pending_qty')) {
                $table->integer('pending_qty')->default(0)->after('received_qty');
            }
            if (!Schema::hasColumn('stock_transfer_items', 'discrepancy_qty')) {
                $table->integer('discrepancy_qty')->default(0)->after('pending_qty');
            }
            if (!Schema::hasColumn('stock_transfer_items', 'notes')) {
                $table->text('notes')->nullable()->after('discrepancy_qty');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropColumn([
                'source_outlet_id', 'source_outlet_name', 'notes',
                'approved_by', 'approved_at', 'cancelled_by', 'cancelled_at'
            ]);
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->dropColumn(['received_qty', 'pending_qty', 'discrepancy_qty', 'notes']);
        });
    }
};
