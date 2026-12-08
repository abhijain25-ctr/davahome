<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Loyalty Program Settings
        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->id();
            $table->string('program_name')->default('DavaHome HealthRewards');
            $table->boolean('is_enabled')->default(true);
            $table->decimal('earn_amount_per_point', 10, 2)->default(100.00); // e.g. ₹100 = 1 point
            $table->decimal('redemption_value_per_point', 10, 2)->default(1.00); // e.g. 1 point = ₹1.00
            $table->decimal('min_qualifying_amount', 10, 2)->default(100.00);
            $table->decimal('max_redemption_percent_per_bill', 5, 2)->default(50.00); // Max 50% bill amount payable by points
            $table->integer('point_expiry_days')->default(365); // 0 = no expiry
            $table->boolean('allow_cross_outlet_redemption')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // 2. Membership Tiers
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // BASIC, SILVER, GOLD, PLATINUM
            $table->string('code')->unique();
            $table->decimal('min_spend', 12, 2)->default(0.00);
            $table->decimal('earn_multiplier', 5, 2)->default(1.00); // 1.0x, 1.25x, 1.5x, 2.0x
            $table->decimal('bonus_points_on_tier_up', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(1);
            $table->timestamps();
        });

        // 3. Customer Loyalty Accounts (Global per customer_id)
        Schema::create('customer_loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->unsignedBigInteger('tier_id')->nullable();
            $table->decimal('total_spend', 14, 2)->default(0.00);
            $table->decimal('total_points_earned', 12, 2)->default(0.00);
            $table->decimal('total_points_redeemed', 12, 2)->default(0.00);
            $table->decimal('current_balance', 12, 2)->default(0.00);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('tier_id')->references('id')->on('membership_tiers')->onDelete('set null');
        });

        // 4. Append-Only Points Ledger
        Schema::create('loyalty_point_ledgers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('outlet_id')->index();
            $table->enum('type', ['EARN', 'REDEEM', 'REVERSAL', 'ADJUSTMENT', 'EXPIRY', 'BONUS']);
            $table->decimal('points', 12, 2); // Positive for earn/adjustment/bonus, negative for redeem/reversal/expiry
            $table->string('reference_type')->nullable(); // BILL, RETURN, MANUAL, SYSTEM
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('balance_after', 12, 2);
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade');
        });

        // Seed Default Settings
        DB::table('loyalty_settings')->insert([
            'program_name' => 'DavaHome HealthRewards',
            'is_enabled' => true,
            'earn_amount_per_point' => 100.00,
            'redemption_value_per_point' => 1.00,
            'min_qualifying_amount' => 100.00,
            'max_redemption_percent_per_bill' => 50.00,
            'point_expiry_days' => 365,
            'allow_cross_outlet_redemption' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed Default Tiers
        DB::table('membership_tiers')->insert([
            ['name' => 'BASIC', 'code' => 'BASIC', 'min_spend' => 0.00, 'earn_multiplier' => 1.00, 'bonus_points_on_tier_up' => 0, 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'SILVER', 'code' => 'SILVER', 'min_spend' => 5000.00, 'earn_multiplier' => 1.25, 'bonus_points_on_tier_up' => 50, 'is_active' => true, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'GOLD', 'code' => 'GOLD', 'min_spend' => 15000.00, 'earn_multiplier' => 1.50, 'bonus_points_on_tier_up' => 150, 'is_active' => true, 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'PLATINUM', 'code' => 'PLATINUM', 'min_spend' => 50000.00, 'earn_multiplier' => 2.00, 'bonus_points_on_tier_up' => 500, 'is_active' => true, 'sort_order' => 4, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_point_ledgers');
        Schema::dropIfExists('customer_loyalty_accounts');
        Schema::dropIfExists('membership_tiers');
        Schema::dropIfExists('loyalty_settings');
    }
};
