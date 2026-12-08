<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;
use App\Models\Product;

echo "--- PRODUCTS TABLE COLUMNS ---\n";
print_r(Schema::getColumnListing('products'));

echo "\n--- SAMPLE PRODUCTS ---\n";
foreach (Product::take(10)->get() as $p) {
    echo "ID: {$p->id} | Code: " . ($p->product_code ?? 'NULL') . " | Name: {$p->name} | Comp: {$p->composition}\n";
}
