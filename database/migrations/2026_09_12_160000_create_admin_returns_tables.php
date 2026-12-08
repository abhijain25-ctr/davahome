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
        Schema::create('admin_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 50)->unique();
            $table->enum('return_type', ['STOCK_LOSS', 'SUPPLIER_RETURN'])->default('STOCK_LOSS');
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->onDelete('set null');
            $table->date('return_date');
            $table->string('reason', 255)->default('Stock Adjustment');
            $table->text('notes')->nullable();
            
            $table->decimal('subtotal_amount', 12, 2)->default(0);
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('expected_credit', 12, 2)->default(0);

            $table->enum('status', ['PENDING_APPROVAL', 'APPROVED', 'REJECTED', 'CANCELLED'])->default('PENDING_APPROVAL');
            
            $table->foreignId('submitted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('employee_name', 100)->nullable();
            $table->string('employee_code', 50)->nullable();
            
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            
            $table->foreignId('rejected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            
            $table->timestamps();
        });

        Schema::create('admin_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_return_id')->constrained('admin_returns')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('batch_id')->nullable()->constrained('batches')->onDelete('set null');
            $table->string('batch_no', 100)->nullable();
            $table->date('expiry_date')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('purchase_rate', 10, 2)->default(0);
            $table->decimal('mrp', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->decimal('taxable_amount', 10, 2)->default(0);
            $table->decimal('gst_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_return_items');
        Schema::dropIfExists('admin_returns');
    }
};
