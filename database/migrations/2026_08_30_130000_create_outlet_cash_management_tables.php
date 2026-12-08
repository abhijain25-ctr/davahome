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
        if (!Schema::hasTable('outlet_cash_transactions')) {
            Schema::create('outlet_cash_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->string('transaction_type'); // CASH_SALE, CASH_IN, CASH_DEPOSIT, CASH_EXPENSE, CASH_REFUND, CASH_VARIANCE, OPENING_BALANCE
                $table->string('reference_no');
                $table->string('expense_type')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('cash_in', 12, 2)->default(0);
                $table->decimal('cash_out', 12, 2)->default(0);
                $table->decimal('upi_amount', 12, 2)->default(0);
                $table->decimal('card_amount', 12, 2)->default(0);
                $table->date('transaction_date');
                $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
                $table->text('description')->nullable();
                $table->string('receipt_path')->nullable();
                $table->string('receipt_original_name')->nullable();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('submitted_at')->useCurrent();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('outlet_daily_closings')) {
            Schema::create('outlet_daily_closings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->date('closing_date');
                $table->decimal('expected_cash', 12, 2);
                $table->decimal('physical_cash', 12, 2);
                $table->decimal('variance_amount', 12, 2);
                $table->text('reason')->nullable();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->enum('status', ['PENDING', 'REVIEWED', 'APPROVED'])->default('PENDING');
                $table->timestamps();

                $table->unique(['outlet_id', 'closing_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlet_daily_closings');
        Schema::dropIfExists('outlet_cash_transactions');
    }
};
