<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Http\Controllers\BillingController;
use Illuminate\Http\Request;

echo "--- PRODUCTS IN DB ---\n";
foreach (\App\Models\Product::all() as $p) {
    echo "ID: {$p->id} | Name: {$p->name} | Comp: {$p->composition}\n";
}

echo "\n--- BATCHES IN DB ---\n";
foreach (\App\Models\Batch::all() as $b) {
    echo "ID: {$b->id} | ProductID: {$b->product_id} | Batch: {$b->batch_no} | Stock: {$b->stock_qty} | Exp: {$b->expiry_date}\n";
}

echo "\n--- TESTING SEARCH FOR 'Dolo' ---\n";
$req = new Request(['q' => 'Dolo']);
$controller = new BillingController();
$res = $controller->searchMedicines($req);
echo $res->getContent() . "\n";

echo "\n--- TESTING SEARCH FOR 'par' ---\n";
$req2 = new Request(['q' => 'par']);
$res2 = $controller->searchMedicines($req2);
echo $res2->getContent() . "\n";
