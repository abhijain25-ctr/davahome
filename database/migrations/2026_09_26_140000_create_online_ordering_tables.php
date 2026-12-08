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
        // 1. Add reserved_qty to location_stocks if not existing
        if (Schema::hasTable('location_stocks') && !Schema::hasColumn('location_stocks', 'reserved_qty')) {
            Schema::table('location_stocks', function (Blueprint $table) {
                $table->integer('reserved_qty')->default(0)->after('quantity');
            });
        }

        // 2. Add online catalogue fields to products if not existing
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'is_online_visible')) {
                    $table->boolean('is_online_visible')->default(true)->after('status');
                }
                if (!Schema::hasColumn('products', 'slug')) {
                    $table->string('slug')->nullable()->after('is_online_visible');
                }
                if (!Schema::hasColumn('products', 'online_selling_price')) {
                    $table->decimal('online_selling_price', 12, 2)->nullable()->after('slug');
                }
                if (!Schema::hasColumn('products', 'max_order_quantity')) {
                    $table->integer('max_order_quantity')->default(10)->after('online_selling_price');
                }
                if (!Schema::hasColumn('products', 'image_path')) {
                    $table->string('image_path')->nullable()->after('max_order_quantity');
                }
                if (!Schema::hasColumn('products', 'short_description')) {
                    $table->text('short_description')->nullable()->after('image_path');
                }
                if (!Schema::hasColumn('products', 'is_prescription_required')) {
                    $table->boolean('is_prescription_required')->default(false)->after('short_description');
                }
                if (!Schema::hasColumn('products', 'is_restricted')) {
                    $table->boolean('is_restricted')->default(false)->after('is_prescription_required');
                }
            });
        }

        // 3. Customer Web Profiles
        if (!Schema::hasTable('customer_web_profiles')) {
            Schema::create('customer_web_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->unique()->constrained('customers')->onDelete('cascade');
                $table->string('mobile')->unique();
                $table->string('password_hash')->nullable();
                $table->string('otp_code')->nullable();
                $table->timestamp('otp_expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Online Orders
        if (!Schema::hasTable('online_orders')) {
            Schema::create('online_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number')->unique();
                $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
                $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
                $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
                $table->string('fulfillment_type')->default('HOME_DELIVERY'); // PICKUP, HOME_DELIVERY, SCHEDULED
                
                // Status: PHARMACIST_REVIEW, ORDER_PLACED, ORDER_CONFIRMED, PROCESSING, READY_FOR_PICKUP, OUT_FOR_DELIVERY, DELIVERED, CANCELLED, REJECTED
                $table->string('status')->default('ORDER_PLACED');
                $table->string('payment_status')->default('PENDING'); // PENDING, PAID, FAILED, REFUNDED
                $table->string('payment_mode')->default('COD'); // COD, ONLINE, CREDIT
                
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('delivery_charge', 12, 2)->default(0.00);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                
                $table->date('scheduled_date')->nullable();
                $table->string('scheduled_time_slot')->nullable();
                $table->json('delivery_address_snapshot')->nullable();
                $table->text('notes')->nullable();
                $table->string('rejection_reason')->nullable();
                $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'status']);
                $table->index(['outlet_id', 'status']);
            });
        }

        // 5. Online Order Items
        if (!Schema::hasTable('online_order_items')) {
            Schema::create('online_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('online_order_id')->constrained('online_orders')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('batch_id')->nullable()->constrained('batches')->onDelete('set null');
                $table->integer('quantity');
                $table->decimal('mrp', 12, 2)->default(0.00);
                $table->decimal('unit_price', 12, 2)->default(0.00);
                $table->decimal('tax_percent', 5, 2)->default(0.00);
                $table->decimal('total_price', 12, 2)->default(0.00);
                $table->timestamps();
            });
        }

        // 6. Prescription Uploads
        if (!Schema::hasTable('prescription_uploads')) {
            Schema::create('prescription_uploads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('online_order_id')->nullable()->constrained('online_orders')->onDelete('cascade');
                $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
                $table->string('file_path');
                $table->string('verification_status')->default('PENDING'); // PENDING, APPROVED, REJECTED
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->onDelete('set null');
                $table->text('pharmacist_notes')->nullable();
                $table->timestamps();
            });
        }

        // 7. Online Cart Items
        if (!Schema::hasTable('online_cart_items')) {
            Schema::create('online_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();

                $table->unique(['customer_id', 'product_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_cart_items');
        Schema::dropIfExists('prescription_uploads');
        Schema::dropIfExists('online_order_items');
        Schema::dropIfExists('online_orders');
        Schema::dropIfExists('customer_web_profiles');
    }
};
