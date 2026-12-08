<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        try {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('payment_mode', 50)->default('Cash')->change();
            });
        } catch (\Throwable $e) {
            // Fallback for SQLite table rebuild if doctrine/dbal or native change encounters constraint
            DB::statement('PRAGMA foreign_keys=OFF;');
            $createSql = DB::scalar("SELECT sql FROM sqlite_master WHERE type='table' AND name='bills';");
            if ($createSql) {
                $newSql = str_replace("CHECK (\"payment_mode\" IN ('Cash', 'Card', 'UPI', 'Credit'))", "", $createSql);
                $newSql = str_replace("CHECK (`payment_mode` IN ('Cash', 'Card', 'UPI', 'Credit'))", "", $newSql);
                $newSql = str_replace('"payment_mode" varchar check ("payment_mode" in (\'Cash\', \'Card\', \'UPI\', \'Credit\'))', '"payment_mode" varchar', $newSql);
                $newSql = str_replace("bills", "bills_old", $createSql);
                
                DB::statement($newSql);
                DB::statement("INSERT INTO bills_old SELECT * FROM bills;");
                DB::statement("DROP TABLE bills;");
                
                $finalSql = str_replace("CHECK (\"payment_mode\" IN ('Cash', 'Card', 'UPI', 'Credit'))", "", $createSql);
                $finalSql = str_replace("CHECK (`payment_mode` IN ('Cash', 'Card', 'UPI', 'Credit'))", "", $finalSql);
                $finalSql = str_replace('"payment_mode" varchar check ("payment_mode" in (\'Cash\', \'Card\', \'UPI\', \'Credit\'))', '"payment_mode" varchar', $finalSql);
                
                DB::statement($finalSql);
                DB::statement("INSERT INTO bills SELECT * FROM bills_old;");
                DB::statement("DROP TABLE bills_old;");
            }
            DB::statement('PRAGMA foreign_keys=ON;');
        }
    }

    public function down(): void
    {
    }
};
