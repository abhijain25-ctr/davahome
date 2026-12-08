<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'payment_details')) {
                $table->json('payment_details')->nullable()->after('payment_mode');
            }
            if (!Schema::hasColumn('bills', 'refill_reminder_days')) {
                $table->integer('refill_reminder_days')->nullable()->after('status');
            }
            if (!Schema::hasColumn('bills', 'refill_date')) {
                $table->date('refill_date')->nullable()->after('refill_reminder_days');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['payment_details', 'refill_reminder_days', 'refill_date']);
        });
    }
};
