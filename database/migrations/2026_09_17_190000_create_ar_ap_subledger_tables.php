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
        if (!Schema::hasTable('customer_ledgers')) {
            Schema::create('customer_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('outlet_id')->default(1)->index();
                $table->date('transaction_date')->index();
                $table->string('transaction_type')->index(); // SALE_CREDIT, CUSTOMER_RECEIPT, SALES_RETURN, CREDIT_ADJUSTMENT, DEBIT_ADJUSTMENT, WRITE_OFF, REVERSAL
                $table->string('reference_type')->nullable(); // Bill, BillReturn, CustomerReceipt
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('reference_no')->nullable()->index();
                $table->decimal('debit', 12, 2)->default(0.00); // Increases Receivable (e.g. Sale Credit)
                $table->decimal('credit', 12, 2)->default(0.00); // Decreases Receivable (e.g. Receipt, Return)
                $table->decimal('running_balance', 12, 2)->default(0.00);
                $table->string('payment_mode')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('supplier_ledgers')) {
            Schema::create('supplier_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('supplier_id')->index();
                $table->unsignedBigInteger('outlet_id')->default(1)->index();
                $table->date('transaction_date')->index();
                $table->string('transaction_type')->index(); // PURCHASE_CREDIT, SUPPLIER_PAYMENT, PURCHASE_RETURN, DEBIT_NOTE, CREDIT_NOTE, ADJUSTMENT, REVERSAL
                $table->string('reference_type')->nullable(); // Purchase, AdminReturn, SupplierPayment
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('reference_no')->nullable()->index();
                $table->decimal('debit', 12, 2)->default(0.00); // Decreases Payable (e.g. Payment, Return)
                $table->decimal('credit', 12, 2)->default(0.00); // Increases Payable (e.g. Purchase Credit)
                $table->decimal('running_balance', 12, 2)->default(0.00);
                $table->string('payment_mode')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_ledgers');
        Schema::dropIfExists('customer_ledgers');
    }
};
