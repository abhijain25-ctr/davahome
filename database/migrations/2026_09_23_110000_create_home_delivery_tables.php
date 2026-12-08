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
        Schema::create('delivery_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->string('recipient_name');
            $table->string('phone');
            $table->text('address_line');
            $table->string('area_locality')->nullable();
            $table->string('city');
            $table->string('state')->default('State');
            $table->string('pincode');
            $table->string('landmark')->nullable();
            $table->string('label')->default('Home');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('riders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
            $table->string('employee_code');
            $table->string('name');
            $table->string('phone');
            $table->string('status')->default('ACTIVE'); // ACTIVE, INACTIVE
            $table->text('notes')->nullable();
            $table->date('date_of_joining')->nullable();
            $table->timestamps();

            $table->unique(['outlet_id', 'employee_code']);
        });

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
            $table->foreignId('bill_id')->constrained('bills')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('delivery_address_id')->nullable()->constrained('delivery_addresses')->onDelete('set null');
            $table->json('delivery_address_snapshot');
            $table->foreignId('rider_id')->nullable()->constrained('riders')->onDelete('set null');
            
            // Lifecycle: PENDING -> CONFIRMED -> READY_FOR_DISPATCH -> ASSIGNED -> OUT_FOR_DELIVERY -> DELIVERED
            // Exception: FAILED, CANCELLED, RETURNED
            $table->string('status')->default('PENDING');
            $table->string('payment_status')->default('PENDING'); // PENDING, COD, PAID, CREDIT
            $table->string('payment_mode')->nullable(); // CASH, UPI, CARD, CREDIT
            $table->decimal('total_amount', 12, 2);
            $table->decimal('cod_amount_collected', 12, 2)->default(0);
            $table->timestamp('cod_collected_at')->nullable();
            $table->foreignId('cod_collected_by_rider_id')->nullable()->constrained('riders')->onDelete('set null');
            
            $table->string('failure_reason')->nullable();
            $table->text('notes')->nullable();
            
            $table->foreignId('created_by_user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['outlet_id', 'status']);
            $table->index('bill_id');
        });

        Schema::create('rider_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained('delivery_orders')->onDelete('cascade');
            $table->foreignId('rider_id')->constrained('riders')->onDelete('cascade');
            $table->foreignId('assigned_by_user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('assigned_at');
            $table->foreignId('previous_rider_id')->nullable()->constrained('riders')->onDelete('set null');
            $table->text('reassignment_reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('delivery_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained('delivery_orders')->onDelete('cascade');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by_user_id')->constrained('users')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_status_histories');
        Schema::dropIfExists('rider_assignments');
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('riders');
        Schema::dropIfExists('delivery_addresses');
    }
};
