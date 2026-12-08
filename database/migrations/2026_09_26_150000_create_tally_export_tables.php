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
        Schema::create('tally_ledger_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->onDelete('cascade');
            $table->string('mapping_key');
            $table->string('ledger_name');
            $table->timestamps();

            $table->unique(['outlet_id', 'mapping_key']);
        });

        Schema::create('tally_export_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number')->unique();
            $table->foreignId('generated_by')->constrained('users')->onDelete('cascade');
            $table->date('from_date');
            $table->date('to_date');
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->onDelete('set null');
            $table->integer('transaction_count')->default(0);
            $table->decimal('total_value', 15, 2)->default(0.00);
            $table->string('file_name');
            $table->string('file_path');
            $table->string('checksum');
            $table->enum('status', ['DRAFT', 'VALIDATED', 'EXPORTED', 'FAILED'])->default('EXPORTED');
            $table->json('summary_json')->nullable();
            $table->json('filters_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tally_exported_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('export_batch_id')->constrained('tally_export_batches')->onDelete('cascade');
            $table->string('transaction_type'); // sale, sales_return, purchase, purchase_return, customer_receipt, supplier_payment, expense
            $table->unsignedBigInteger('transaction_id');
            $table->string('reference_no');
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->timestamps();

            $table->index(['transaction_type', 'transaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tally_exported_transactions');
        Schema::dropIfExists('tally_export_batches');
        Schema::dropIfExists('tally_ledger_mappings');
    }
};
