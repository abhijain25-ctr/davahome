<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for high-traffic composite performance indexes.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->index(['outlet_id', 'bill_date'], 'idx_bills_outlet_date');
            $table->index(['outlet_id', 'status'], 'idx_bills_outlet_status');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->index(['outlet_id', 'invoice_date'], 'idx_purchases_outlet_date');
            $table->index(['supplier_id', 'invoice_date'], 'idx_purchases_supplier_date');
            $table->index('status', 'idx_purchases_status');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->index(['outlet_id', 'is_active', 'stock_qty'], 'idx_batches_outlet_active');
            $table->index('is_active', 'idx_batches_is_active');
        });

        Schema::table('outlet_cash_transactions', function (Blueprint $table) {
            $table->index(['outlet_id', 'status', 'transaction_type'], 'idx_cash_tx_outlet_status');
        });

        if (Schema::hasTable('admin_returns')) {
            Schema::table('admin_returns', function (Blueprint $table) {
                $table->index(['outlet_id', 'status'], 'idx_admin_returns_outlet_status');
                $table->index('return_type', 'idx_admin_returns_type');
            });
        }

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->index(['user_id', 'is_read'], 'idx_notifications_user_read');
                $table->index(['outlet_id', 'is_read'], 'idx_notifications_outlet_read');
            });
        }

        if (Schema::hasTable('offers')) {
            Schema::table('offers', function (Blueprint $table) {
                $table->index(['status', 'start_date', 'end_date'], 'idx_offers_status_dates');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex('idx_bills_outlet_date');
            $table->dropIndex('idx_bills_outlet_status');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex('idx_purchases_outlet_date');
            $table->dropIndex('idx_purchases_supplier_date');
            $table->dropIndex('idx_purchases_status');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex('idx_batches_outlet_active');
            $table->dropIndex('idx_batches_is_active');
        });

        Schema::table('outlet_cash_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_cash_tx_outlet_status');
        });

        if (Schema::hasTable('admin_returns')) {
            Schema::table('admin_returns', function (Blueprint $table) {
                $table->dropIndex('idx_admin_returns_outlet_status');
                $table->dropIndex('idx_admin_returns_type');
            });
        }

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex('idx_notifications_user_read');
                $table->dropIndex('idx_notifications_outlet_read');
            });
        }

        if (Schema::hasTable('offers')) {
            Schema::table('offers', function (Blueprint $table) {
                $table->dropIndex('idx_offers_status_dates');
            });
        }
    }
};
