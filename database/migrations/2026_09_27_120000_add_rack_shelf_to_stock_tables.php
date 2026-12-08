<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Rack & Shelf Physical Location Engine.
     */
    public function up(): void
    {
        // 1. Add physical location to location_stocks
        Schema::table('location_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('location_stocks', 'rack')) {
                $table->string('rack')->nullable()->after('reserved_qty');
            }
            if (!Schema::hasColumn('location_stocks', 'shelf')) {
                $table->string('shelf')->nullable()->after('rack');
            }
            if (!Schema::hasColumn('location_stocks', 'bin')) {
                $table->string('bin')->nullable()->after('shelf');
            }
            if (!Schema::hasColumn('location_stocks', 'is_location_locked')) {
                $table->boolean('is_location_locked')->default(false)->after('bin');
            }
        });

        // 2. Add physical location to batches for batch-level fallback
        Schema::table('batches', function (Blueprint $table) {
            if (!Schema::hasColumn('batches', 'rack')) {
                $table->string('rack')->nullable()->after('status');
            }
            if (!Schema::hasColumn('batches', 'shelf')) {
                $table->string('shelf')->nullable()->after('rack');
            }
            if (!Schema::hasColumn('batches', 'bin')) {
                $table->string('bin')->nullable()->after('shelf');
            }
            if (!Schema::hasColumn('batches', 'is_location_locked')) {
                $table->boolean('is_location_locked')->default(false)->after('bin');
            }
        });

        // 3. Add receiving location to purchase_items
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_items', 'rack')) {
                    $table->string('rack')->nullable()->after('total_amount');
                }
                if (!Schema::hasColumn('purchase_items', 'shelf')) {
                    $table->string('shelf')->nullable()->after('rack');
                }
                if (!Schema::hasColumn('purchase_items', 'bin')) {
                    $table->string('bin')->nullable()->after('shelf');
                }
            });
        }

        // 4. Add destination receiving location to stock_transfer_items
        if (Schema::hasTable('stock_transfer_items')) {
            Schema::table('stock_transfer_items', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_transfer_items', 'destination_rack')) {
                    $table->string('destination_rack')->nullable();
                }
                if (!Schema::hasColumn('stock_transfer_items', 'destination_shelf')) {
                    $table->string('destination_shelf')->nullable();
                }
                if (!Schema::hasColumn('stock_transfer_items', 'destination_bin')) {
                    $table->string('destination_bin')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('location_stocks', function (Blueprint $table) {
            $table->dropColumn(['rack', 'shelf', 'bin', 'is_location_locked']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['rack', 'shelf', 'bin', 'is_location_locked']);
        });

        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->dropColumn(['rack', 'shelf', 'bin']);
            });
        }

        if (Schema::hasTable('stock_transfer_items')) {
            Schema::table('stock_transfer_items', function (Blueprint $table) {
                $table->dropColumn(['destination_rack', 'destination_shelf', 'destination_bin']);
            });
        }
    }
};
