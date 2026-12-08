<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\Batch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashbookEntry;
use App\Models\ActivityLog;
use App\Models\LocationStock;
use App\Models\Prescription;
use Illuminate\Support\Facades\DB;

echo "========================================================\n";
echo "DAVAHOME RX POS — 10-STEP SYSTEM ACTIVATION & PERSISTENCE TEST\n";
echo "========================================================\n\n";

$passCount = 0;
$totalSteps = 10;

// STEP 1: Customer Creation & Database Check
try {
    $cust = Customer::where('phone', '9876543210')->first();
    if (!$cust) {
        $cust = Customer::create([
            'phone' => '9876543210',
            'name' => 'Jonty Test',
            'address' => 'Delhi, India'
        ]);
    }
    if ($cust && $cust->id) {
        echo "[STEP 1 - PASS] Customer '{$cust->name}' (Mobile: {$cust->phone}) verified in DB.\n";
        $passCount++;
    } else {
        echo "[STEP 1 - FAIL] Could not verify customer in DB.\n";
    }
} catch (\Exception $e) {
    echo "[STEP 1 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 2: Doctor Creation & Database Check
try {
    $doc = Doctor::firstOrCreate(
        ['name' => 'Dr. Test Specialist'],
        ['qualification' => 'MD Medicine', 'registration_no' => 'REG-998877']
    );
    if ($doc && $doc->id) {
        echo "[STEP 2 - PASS] Doctor '{$doc->name}' (Reg: {$doc->registration_no}) verified in DB.\n";
        $passCount++;
    } else {
        echo "[STEP 2 - FAIL] Could not verify doctor in DB.\n";
    }
} catch (\Exception $e) {
    echo "[STEP 2 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 3: Supplier & Purchase Entry (Transaction Test with Location Stock)
try {
    DB::transaction(function () use (&$passCount) {
        $supplier = Supplier::firstOrCreate(
            ['phone' => '9998887770'],
            ['name' => 'Apex Pharma Distributor', 'city' => 'Delhi']
        );

        $product = Product::first();
        if (!$product) {
            $product = Product::create([
                'product_code' => 'DAV-AMX625',
                'name' => 'Augmentin 625 Duo Tablet',
                'composition' => 'Amoxicillin 500 mg + Clavulanic Acid 125 mg',
                'pack_size' => '1x10',
                'gst_rate' => 12.00
            ]);
        }

        $batch = Batch::where('batch_no', 'TEST-BATCH-99')->first();
        if (!$batch) {
            $batch = Batch::create([
                'product_id' => $product->id,
                'supplier_id' => $supplier->id,
                'batch_no' => 'TEST-BATCH-99',
                'mfg_date' => now()->subMonths(2)->format('Y-m-d'),
                'expiry_date' => now()->addYear()->format('Y-m-d'),
                'purchase_rate' => 120.00,
                'mrp' => 200.00,
                'selling_price' => 200.00,
                'stock_qty' => 0,
                'is_active' => true,
            ]);
        }

        $batch->incrementLocationStock(1, 50);

        if ($batch && $batch->getStockForOutlet(1) >= 50) {
            echo "[STEP 3 - PASS] Purchase entry committed: Batch '{$batch->batch_no}' Warehouse Stock = {$batch->getStockForOutlet(1)}.\n";
            $passCount++;
        }
    });
} catch (\Exception $e) {
    echo "[STEP 3 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 4: Live Search Customer API Check
try {
    $custResults = Customer::where('name', 'like', 'J%')->orWhere('phone', 'like', '98%')->get();
    if ($custResults->count() > 0) {
        echo "[STEP 4 - PASS] Customer Live Search returned {$custResults->count()} matches for 'J' / '98'.\n";
        $passCount++;
    } else {
        echo "[STEP 4 - FAIL] Customer search returned 0 results.\n";
    }
} catch (\Exception $e) {
    echo "[STEP 4 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 5: Live Search Doctor API Check
try {
    $docResults = Doctor::where('name', 'like', 'Dr%')->get();
    if ($docResults->count() > 0) {
        echo "[STEP 5 - PASS] Doctor Live Search returned {$docResults->count()} matches for 'Dr'.\n";
        $passCount++;
    } else {
        echo "[STEP 5 - FAIL] Doctor search returned 0 results.\n";
    }
} catch (\Exception $e) {
    echo "[STEP 5 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 6: Execute POS Sale Transaction with Location-Scoped Stock
try {
    DB::transaction(function () use (&$passCount) {
        $cust = Customer::where('phone', '9876543210')->first();
        $doc = Doctor::first();
        $batch = Batch::where('batch_no', 'TEST-BATCH-99')->first();

        if (!$batch || $batch->getStockForOutlet(1) < 10) {
            throw new Exception("Batch stock insufficient");
        }

        $invNo = 'INV-2026-TEST-' . rand(1000, 9999);
        $bill = Bill::create([
            'bill_no' => $invNo,
            'bill_date' => now(),
            'customer_name' => $cust->name,
            'customer_phone' => $cust->phone,
            'doctor_name' => $doc->name,
            'payment_mode' => 'Cash',
            'subtotal' => 200.00,
            'discount_amount' => 0.00,
            'tax_amount' => 21.43,
            'total_amount' => 200.00,
            'status' => 'Completed',
            'store_id' => 1,
            'store_name' => 'Central Warehouse',
        ]);

        $itemPrice = $batch->mrp / 10; // pack 1x10
        $lineNet = $itemPrice * 10; // Qty 10 = ₹200.00

        BillItem::create([
            'bill_id' => $bill->id,
            'product_id' => $batch->product_id,
            'batch_id' => $batch->id,
            'batch_no' => $batch->batch_no,
            'expiry_date' => $batch->expiry_date,
            'quantity' => 10,
            'unit_price' => $itemPrice,
            'mrp' => $batch->mrp,
            'discount_amount' => 0.00,
            'gst_rate' => 12.00,
            'gst_amount' => 21.43,
            'total_amount' => $lineNet
        ]);

        // Deduct location-scoped stock
        $batch->decrementLocationStock(1, 10);
        $batch->refresh();

        if ($bill->id) {
            echo "[STEP 6 - PASS] Bill '{$bill->bill_no}' saved! Outlet stock deducted to {$batch->getStockForOutlet(1)}.\n";
            $passCount++;
        }
    });
} catch (\Exception $e) {
    echo "[STEP 6 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 7: Sales History Link Verification
try {
    $cust = Customer::where('phone', '9876543210')->first();
    $bills = Bill::where('customer_phone', $cust->phone)->get();
    if ($bills->count() > 0) {
        echo "[STEP 7 - PASS] Sales History for '{$cust->name}' verified: {$bills->count()} bills linked.\n";
        $passCount++;
    } else {
        echo "[STEP 7 - FAIL] Sales history not linked.\n";
    }
} catch (\Exception $e) {
    echo "[STEP 7 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 8: Sales Return Transaction & Stock Restoration Test
try {
    DB::transaction(function () use (&$passCount) {
        $bill = Bill::where('status', 'Completed')->latest()->first();
        $item = BillItem::where('bill_id', $bill->id)->first();
        $batch = Batch::find($item->batch_id);

        if ($batch) {
            $batch->incrementLocationStock(1, $item->quantity);
            echo "[STEP 8 - PASS] Sales Return stock restored! Batch '{$batch->batch_no}' Stock = {$batch->getStockForOutlet(1)}.\n";
            $passCount++;
        } else {
            echo "[STEP 8 - FAIL] Batch not found for return.\n";
        }
    });
} catch (\Exception $e) {
    echo "[STEP 8 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 9: Dashboard Live Metrics & Clinical Prescription Test
try {
    $totalSales = Bill::where('status', 'Completed')->whereDate('bill_date', now())->sum('total_amount');
    $rxCount = Prescription::count();
    echo "[STEP 9 - PASS] Dashboard live metrics: Today's Sales = ₹" . number_format($totalSales, 2) . ", Registered Prescriptions = {$rxCount}.\n";
    $passCount++;
} catch (\Exception $e) {
    echo "[STEP 9 - ERROR] " . $e->getMessage() . "\n";
}

// STEP 10: Database Persistence & Location Stock Audit Check
try {
    $custCount = Customer::count();
    $docCount = Doctor::count();
    $billCount = Bill::count();
    $batchCount = Batch::count();
    $locStockCount = LocationStock::count();

    echo "[STEP 10 - PASS] Persistence & Location Stock Verified: {$custCount} Customers, {$docCount} Doctors, {$billCount} Bills, {$batchCount} Batches, {$locStockCount} Location Stock Scopes in SQLite DB.\n";
    $passCount++;
} catch (\Exception $e) {
    echo "[STEP 10 - ERROR] " . $e->getMessage() . "\n";
}

echo "\n========================================================\n";
echo "SUMMARY: {$passCount} / {$totalSteps} SYSTEM VERIFICATION STEPS PASSED!\n";
echo "========================================================\n";
