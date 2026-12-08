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
        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'status')) {
                $table->string('status')->default('POSTED')->index();
            }
            if (!Schema::hasColumn('purchases', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'pre_tax_amount')) {
                $table->decimal('pre_tax_amount', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'taxable_amount')) {
                $table->decimal('taxable_amount', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'cgst_amount')) {
                $table->decimal('cgst_amount', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'sgst_amount')) {
                $table->decimal('sgst_amount', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'igst_amount')) {
                $table->decimal('igst_amount', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'round_off')) {
                $table->decimal('round_off', 5, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchases', 'receiving_location')) {
                $table->string('receiving_location')->default('Central Warehouse');
            }
            if (!Schema::hasColumn('purchases', 'posted_by')) {
                $table->unsignedBigInteger('posted_by')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'posted_at')) {
                $table->timestamp('posted_at')->nullable();
            }
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_items', 'ptr')) {
                $table->decimal('ptr', 10, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchase_items', 'cgst_amount')) {
                $table->decimal('cgst_amount', 10, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchase_items', 'sgst_amount')) {
                $table->decimal('sgst_amount', 10, 2)->default(0.00);
            }
            if (!Schema::hasColumn('purchase_items', 'igst_amount')) {
                $table->decimal('igst_amount', 10, 2)->default(0.00);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'discount_percent', 'pre_tax_amount', 'taxable_amount',
                'cgst_amount', 'sgst_amount', 'igst_amount', 'round_off',
                'receiving_location', 'posted_by', 'posted_at'
            ]);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['ptr', 'cgst_amount', 'sgst_amount', 'igst_amount']);
        });
    }
};
