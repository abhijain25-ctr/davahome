<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Bill;
use App\Models\Outlet;
use App\Models\OutletCashTransaction;
use App\Services\OutletCashService;

echo "Syncing completed bills into Outlet Cash Transactions...\n";

$bills = Bill::where('status', 'COMPLETED')->get();
foreach ($bills as $bill) {
    OutletCashService::syncSaleBill($bill);
}

// Seed Opening Cash ₹10,000 for each outlet
$outlets = Outlet::all();
foreach ($outlets as $o) {
    OutletCashTransaction::firstOrCreate(
        [
            'outlet_id' => $o->id,
            'transaction_type' => 'OPENING_BALANCE',
            'reference_no' => 'OPEN-' . $o->store_code,
        ],
        [
            'amount' => 10000,
            'cash_in' => 10000,
            'cash_out' => 0,
            'transaction_date' => '2026-08-01',
            'status' => 'APPROVED',
            'description' => 'Initial Cash Opening Balance for ' . $o->store_name,
            'submitted_by' => 1,
            'approved_by' => 1,
            'approved_at' => now(),
        ]
    );
}

echo "Successfully synced " . count($bills) . " bills and seeded opening cash balances!\n";
