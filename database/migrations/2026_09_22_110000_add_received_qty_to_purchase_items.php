<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_items') && !Schema::hasColumn('purchase_items', 'received_qty')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->integer('received_qty')->default(0)->after('quantity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_items') && Schema::hasColumn('purchase_items', 'received_qty')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->dropColumn('received_qty');
            });
        }
    }
};
