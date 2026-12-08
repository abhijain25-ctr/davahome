<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Product;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'product_code')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('product_code')->nullable()->unique()->after('id');
            });
        }

        // Auto populate product codes for existing products
        $products = Product::whereNull('product_code')->orWhere('product_code', '')->get();
        foreach ($products as $index => $product) {
            $code = 'DAV-PRD-' . str_pad($product->id, 6, '0', STR_PAD_LEFT);
            $product->product_code = $code;
            $product->save();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'product_code')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('product_code');
            });
        }
    }
};
