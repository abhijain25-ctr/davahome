<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Outlet;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\AdminCashController;

echo "--- TESTING ADMIN CASH OVERVIEW SERVICE & CONTROLLER ---\n\n";

$admin = User::where('role', 'admin')->first() ?? User::first();
auth()->login($admin);
echo "Logged in as Admin: {$admin->name} ({$admin->email})\n";

$outlets = Outlet::all();
echo "Found " . $outlets->count() . " outlets.\n";

$controller = new AdminCashController();

// Test 1: Multi-outlet overview (All Outlets)
$reqAll = new Request(['outlet_id' => 'all']);
$response = $controller->overview($reqAll);
$data = $response->getData();

echo "\n[TEST 1: ALL OUTLETS OVERVIEW]\n";
echo "Total Available Cash: ₹" . number_format($data['totalAvailableCash'], 2) . "\n";
echo "Total Cash Sales: ₹" . number_format($data['totalCashSales'], 2) . "\n";
echo "Total Approved Deposits: ₹" . number_format($data['totalApprovedDeposits'], 2) . "\n";
echo "Total Approved Expenses: ₹" . number_format($data['totalApprovedExpenses'], 2) . "\n";

echo "Pending Deposits Total: ₹" . number_format($data['pendingDeposits'], 2) . "\n";
echo "Pending Expenses Total: ₹" . number_format($data['pendingExpenses'], 2) . "\n";

echo "Expected Closing Cash: ₹" . number_format($data['expectedClosing'], 2) . "\n";
echo "Actual Closing Cash: " . ($data['actualClosing'] !== null ? "₹" . number_format($data['actualClosing'], 2) : "N/A") . "\n";
echo "Reconciliation Status: " . $data['reconciliationStatus'] . "\n";

echo "Outlet Summaries count: " . count($data['outletSummaries']) . "\n";
echo "Activities count: " . count($data['activities']) . "\n";

// Test 2: Single outlet overview
if ($outlets->count() > 0) {
    $singleId = $outlets->first()->id;
    $reqSingle = new Request(['outlet_id' => $singleId]);
    $resSingle = $controller->overview($reqSingle);
    $dataSingle = $resSingle->getData();
    echo "\n[TEST 2: SINGLE OUTLET OVERVIEW (ID: {$singleId})]\n";
    echo "Selected Outlet ID: " . $dataSingle['selectedOutletId'] . "\n";
    echo "Available Cash: ₹" . number_format($dataSingle['totalAvailableCash'], 2) . "\n";
    echo "Cash Sales: ₹" . number_format($dataSingle['totalCashSales'], 2) . "\n";
}

echo "\n--- CASH OVERVIEW SERVICE TEST COMPLETE SUCCESS ---\n";
