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
        // 1. Create Outlets / Stores Table
        if (!Schema::hasTable('outlets')) {
            Schema::create('outlets', function (Blueprint $table) {
                $table->id();
                $table->string('store_code')->unique();
                $table->string('store_name');
                $table->string('store_type')->default('Retail Pharmacy');
                $table->enum('status', ['Active', 'Inactive'])->default('Active');
                $table->string('address_line_1');
                $table->string('address_line_2')->nullable();
                $table->string('city');
                $table->string('state');
                $table->string('pincode');
                $table->string('mobile');
                $table->string('landline')->nullable();
                $table->string('email')->nullable();
                $table->string('gstin');
                $table->string('state_of_supply')->nullable();
                $table->string('fssai_no')->nullable();
                $table->string('drug_license_20')->nullable();
                $table->string('drug_license_21')->nullable();
                $table->string('drug_license_20_valid_until')->nullable();
                $table->string('drug_license_21_valid_until')->nullable();
                $table->timestamps();
            });
        }

        // 2. Create Staff Table
        if (!Schema::hasTable('staff')) {
            Schema::create('staff', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->string('employee_id');
                $table->string('name');
                $table->string('phone');
                $table->string('email')->nullable();
                $table->date('date_of_joining');
                $table->string('role')->default('Pharmacist');
                $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
                $table->timestamps();

                $table->unique(['outlet_id', 'employee_id']);
            });
        }

        // 3. Add outlet_id foreign key to users table for login isolation
        if (!Schema::hasColumn('users', 'outlet_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('outlet_id')->nullable()->after('role')->constrained('outlets')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'outlet_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['outlet_id']);
                $table->dropColumn('outlet_id');
            });
        }
        Schema::dropIfExists('staff');
        Schema::dropIfExists('outlets');
    }
};
