<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->index('status', 'idx_bills_status');
            $table->index('bill_date', 'idx_bills_date');
            $table->index('customer_phone', 'idx_bills_cust_phone');
            $table->index('customer_name', 'idx_bills_cust_name');
            $table->index('updated_at', 'idx_bills_updated_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index('phone', 'idx_customers_phone');
            $table->index('name', 'idx_customers_name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('name', 'idx_products_name');
            $table->index('status', 'idx_products_status');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->index(['product_id', 'stock_qty', 'expiry_date'], 'idx_batches_search');
            $table->index('expiry_date', 'idx_batches_expiry');
            $table->index('batch_no', 'idx_batches_no');
            $table->index('stock_qty', 'idx_batches_stock');
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->index('name', 'idx_doctors_name');
            $table->index('status', 'idx_doctors_status');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->index('key', 'idx_settings_key');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex('idx_bills_status');
            $table->dropIndex('idx_bills_date');
            $table->dropIndex('idx_bills_cust_phone');
            $table->dropIndex('idx_bills_cust_name');
            $table->dropIndex('idx_bills_updated_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_phone');
            $table->dropIndex('idx_customers_name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_name');
            $table->dropIndex('idx_products_status');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex('idx_batches_search');
            $table->dropIndex('idx_batches_expiry');
            $table->dropIndex('idx_batches_no');
            $table->dropIndex('idx_batches_stock');
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropIndex('idx_doctors_name');
            $table->dropIndex('idx_doctors_status');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropIndex('idx_settings_key');
        });
    }
};
