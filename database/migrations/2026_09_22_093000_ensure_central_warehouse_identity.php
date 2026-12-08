<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('outlets')->where('id', 1)->update([
            'store_code' => 'WH-001',
            'store_name' => 'Central Warehouse',
            'store_type' => 'Warehouse',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('outlets')->where('id', 1)->update([
            'store_code' => 'UDA001',
            'store_name' => 'Davahome Udaipur',
            'store_type' => 'Retail Pharmacy',
            'updated_at' => now(),
        ]);
    }
};
