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
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'shortbook_threshold')) {
                $table->integer('shortbook_threshold')->default(10)->after('min_stock_level');
            }
            if (!Schema::hasColumn('products', 'preferred_stock_level')) {
                $table->integer('preferred_stock_level')->nullable()->after('shortbook_threshold');
            }
        });

        if (!Schema::hasTable('shortbook_histories')) {
            Schema::create('shortbook_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamp('entered_at')->useCurrent();
                $table->integer('stock_at_entry')->default(0);
                $table->integer('threshold')->default(10);
                $table->timestamp('fulfilled_at')->nullable();
                $table->integer('stock_after_fulfillment')->nullable();
                $table->integer('restock_quantity')->nullable();
                $table->string('status')->default('LOW STOCK'); // LOW STOCK, OUT OF STOCK
                $table->string('source')->default('System'); // Sale, Purchase, Return, Adjustment, Initial
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shortbook_histories');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'shortbook_threshold')) {
                $table->dropColumn('shortbook_threshold');
            }
            if (Schema::hasColumn('products', 'preferred_stock_level')) {
                $table->dropColumn('preferred_stock_level');
            }
        });
    }
};
