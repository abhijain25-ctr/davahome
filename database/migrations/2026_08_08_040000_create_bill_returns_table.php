<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bill_returns')) {
            Schema::create('bill_returns', function (Blueprint $table) {
                $table->id();
                $table->string('return_no')->unique();
                $table->foreignId('bill_id')->constrained('bills')->cascadeOnDelete();
                $table->string('bill_no');
                $table->dateTime('return_date');
                $table->decimal('refund_amount', 12, 2)->default(0.00);
                $table->string('payment_mode')->default('Cash');
                $table->string('reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_returns');
    }
};
