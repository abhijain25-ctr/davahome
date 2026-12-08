<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Offer;
use App\Models\Outlet;
use App\Models\Product;

echo "Seeding Marketing & Offers Demo Data...\n";

$udaipur = Outlet::where('store_code', 'UDA001')->first();
$vitC = Product::where('name', 'like', '%Vitamin%')->first() ?: Product::first();

// 1. Extra Discount 10% Offer
$off1 = Offer::updateOrCreate(
    ['name' => 'Udaipur Opening Offer'],
    [
        'description' => '10% Extra Discount on minimum bill of ₹500 for Udaipur Outlet opening',
        'offer_type' => 'EXTRA_DISCOUNT_PERCENT',
        'status' => 'ACTIVE',
        'minimum_bill_value' => 500,
        'discount_percent' => 10,
        'maximum_discount' => 100,
        'apply_on' => 'BASE_PRICE',
        'start_at' => now()->startOfDay(),
        'end_at' => now()->addDays(30)->endOfDay(),
        'created_by' => 1,
    ]
);
if ($udaipur) {
    $off1->outlets()->sync([$udaipur->id]);
}

// 2. Free Product Offer (Buy ₹999 Get Free)
$off2 = Offer::updateOrCreate(
    ['name' => 'Buy ₹999 Get Free'],
    [
        'description' => "Get 1 Free {$vitC->name} on minimum bill of ₹999",
        'offer_type' => 'FREE_PRODUCT',
        'status' => 'ACTIVE',
        'minimum_bill_value' => 999,
        'free_product_id' => $vitC->id,
        'free_quantity' => 1,
        'start_at' => now()->startOfDay(),
        'end_at' => now()->addDays(30)->endOfDay(),
        'created_by' => 1,
    ]
);
if ($udaipur) {
    $off2->outlets()->sync([$udaipur->id]);
}

echo "Successfully seeded 'Udaipur Opening Offer' & 'Buy ₹999 Get Free' linked to Udaipur Outlet!\n";
