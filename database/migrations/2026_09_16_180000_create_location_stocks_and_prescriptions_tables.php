<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create Location Stocks Table (Multi-Outlet Inventory Scoping Engine)
        if (!Schema::hasTable('location_stocks')) {
            Schema::create('location_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->integer('physical_qty')->default(0);
                $table->integer('reserved_qty')->default(0);
                $table->timestamps();

                $table->unique(['batch_id', 'outlet_id']);
                $table->index(['outlet_id', 'batch_id']);
            });

            // SAFE DATA MIGRATION: Migrate existing global batch stock into location_stocks for Central Warehouse (outlet_id = 1)
            $existingBatches = DB::table('batches')->get();
            $warehouseOutletId = 1;
            
            // Ensure outlet 1 exists
            $defaultOutlet = DB::table('outlets')->where('id', $warehouseOutletId)->first();
            if (!$defaultOutlet) {
                $now = now();
                DB::table('outlets')->insert([
                    'id' => 1,
                    'store_code' => 'WH-001',
                    'store_name' => 'Central Warehouse',
                    'store_type' => 'Warehouse',
                    'status' => 'Active',
                    'address_line_1' => 'Main Warehouse',
                    'city' => 'Udaipur',
                    'state' => 'Rajasthan',
                    'pincode' => '313001',
                    'mobile' => '9999999999',
                    'gstin' => '08AALCV4046K1ZV',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $migratedCount = 0;
            $totalPhysicalMigrated = 0;

            foreach ($existingBatches as $batch) {
                $stockQty = (int) ($batch->stock_qty ?? 0);
                DB::table('location_stocks')->insert([
                    'batch_id' => $batch->id,
                    'outlet_id' => $warehouseOutletId,
                    'physical_qty' => $stockQty,
                    'reserved_qty' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $migratedCount++;
                $totalPhysicalMigrated += $stockQty;
            }

            // RECONCILIATION AUDIT VERIFICATION
            $sumGlobalBatches = (int) DB::table('batches')->sum('stock_qty');
            $sumLocationStocks = (int) DB::table('location_stocks')->sum('physical_qty');

            if ($sumGlobalBatches !== $sumLocationStocks) {
                throw new \Exception("CRITICAL DATA RECONCILIATION MISMATCH: Global batch stock ({$sumGlobalBatches}) does not match Location stock ({$sumLocationStocks}). Migration aborted.");
            }
        }

        // 2. Create Prescriptions Table (Clinical Pharmacy Workflow)
        if (!Schema::hasTable('prescriptions')) {
            Schema::create('prescriptions', function (Blueprint $table) {
                $table->id();
                $table->string('prescription_number')->unique();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->string('doctor_name')->nullable();
                $table->string('doctor_reg_no')->nullable();
                $table->date('prescription_date')->nullable();
                $table->string('file_path')->nullable();
                $table->enum('status', ['PENDING', 'VERIFIED', 'REJECTED'])->default('PENDING');
                $table->text('notes')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Link prescriptions to bills
        if (!Schema::hasColumn('bills', 'prescription_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->foreignId('prescription_id')->nullable()->after('doctor_name')->constrained('prescriptions')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('bills', 'prescription_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropForeign(['prescription_id']);
                $table->dropColumn('prescription_id');
            });
        }

        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('location_stocks');
    }
};
