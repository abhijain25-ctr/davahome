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
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->string('fulfillment_type')->default('HOME_DELIVERY')->after('bill_id'); // PICKUP, HOME_DELIVERY, SCHEDULED
            $table->date('scheduled_date')->nullable()->after('fulfillment_type');
            $table->string('scheduled_time_slot')->nullable()->after('scheduled_date');
            $table->decimal('delivery_charge', 12, 2)->default(0.00)->after('total_amount');
            $table->timestamp('pickup_completed_at')->nullable()->after('delivered_at');

            // Reserved fields for future 3PL / external provider integration
            $table->string('provider')->nullable()->after('notes');
            $table->string('provider_order_id')->nullable()->after('provider');
            $table->string('provider_tracking_id')->nullable()->after('provider_order_id');
            $table->string('provider_tracking_url')->nullable()->after('provider_tracking_id');
            $table->string('provider_status')->nullable()->after('provider_tracking_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn([
                'fulfillment_type',
                'scheduled_date',
                'scheduled_time_slot',
                'delivery_charge',
                'pickup_completed_at',
                'provider',
                'provider_order_id',
                'provider_tracking_id',
                'provider_tracking_url',
                'provider_status',
            ]);
        });
    }
};
