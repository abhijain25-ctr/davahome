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
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'store_id')) {
                $table->unsignedBigInteger('store_id')->nullable()->default(1)->after('bill_no');
            }
            if (!Schema::hasColumn('bills', 'store_name')) {
                $table->string('store_name')->nullable()->default('DAVAHOME Udaipur')->after('store_id');
            }
            if (!Schema::hasColumn('bills', 'state')) {
                $table->string('state')->nullable()->default('Rajasthan')->after('store_name');
            }
            if (!Schema::hasColumn('bills', 'gstin')) {
                $table->string('gstin')->nullable()->default('08AAAAA0000A1Z5')->after('state');
            }
            if (!Schema::hasColumn('bills', 'cgst_amount')) {
                $table->decimal('cgst_amount', 12, 2)->default(0.00)->after('gst_amount');
            }
            if (!Schema::hasColumn('bills', 'sgst_amount')) {
                $table->decimal('sgst_amount', 12, 2)->default(0.00)->after('cgst_amount');
            }
            if (!Schema::hasColumn('bills', 'igst_amount')) {
                $table->decimal('igst_amount', 12, 2)->default(0.00)->after('sgst_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['store_id', 'store_name', 'state', 'gstin', 'cgst_amount', 'sgst_amount', 'igst_amount']);
        });
    }
};
