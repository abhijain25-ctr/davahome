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
        if (Schema::hasTable('outlet_cash_transactions')) {
            Schema::table('outlet_cash_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('outlet_cash_transactions', 'submitted_employee_name')) {
                    $table->string('submitted_employee_name')->nullable()->after('submitted_by');
                }
                if (!Schema::hasColumn('outlet_cash_transactions', 'submitted_employee_code')) {
                    $table->string('submitted_employee_code')->nullable()->after('submitted_employee_name');
                }
            });

            // Backfill existing transactions with submitter's name and employee_id from users table
            $transactions = DB::table('outlet_cash_transactions')
                ->whereNull('submitted_employee_name')
                ->get();

            foreach ($transactions as $tx) {
                if ($tx->submitted_by) {
                    $user = DB::table('users')->where('id', $tx->submitted_by)->first();
                    if ($user) {
                        $empCode = !empty($user->employee_id) ? $user->employee_id : 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);
                        DB::table('outlet_cash_transactions')
                            ->where('id', $tx->id)
                            ->update([
                                'submitted_employee_name' => $user->name,
                                'submitted_employee_code' => $empCode,
                            ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('outlet_cash_transactions')) {
            Schema::table('outlet_cash_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('outlet_cash_transactions', 'submitted_employee_name')) {
                    $table->dropColumn('submitted_employee_name');
                }
                if (Schema::hasColumn('outlet_cash_transactions', 'submitted_employee_code')) {
                    $table->dropColumn('submitted_employee_code');
                }
            });
        }
    }
};
