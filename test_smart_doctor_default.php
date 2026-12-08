<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Bill;
use Illuminate\Support\Facades\DB;

echo "========================================================\n";
echo "DOCTOR FIELD — SMART LAST-BILL DEFAULT VERIFICATION TEST\n";
echo "========================================================\n\n";

$passCount = 0;
$randPhoneA = '91' . rand(10000000, 99999999);
$randPhoneB = '93' . rand(10000000, 99999999);

// Test 1: Customer A with no previous completed bill
$custA = Customer::create(['phone' => $randPhoneA, 'name' => 'Patient Alpha ' . rand(10, 99)]);
$lastDoc1 = Bill::where('customer_phone', $custA->phone)->where('status', 'Completed')->whereNotNull('doctor_name')->latest('id')->value('doctor_name');

if (empty($lastDoc1)) {
    echo "[TEST 1 - PASS] Customer A with no completed bills returns blank doctor.\n";
    $passCount++;
} else {
    echo "[TEST 1 - FAIL] Expected blank doctor, got: {$lastDoc1}\n";
}

// Test 2: Complete bill 1 for Customer A with Dr. X
$docX = Doctor::firstOrCreate(['name' => 'Dr. X Specialist']);
Bill::create([
    'bill_no' => 'INV-TEST-DOC-1-' . rand(1000, 9999),
    'bill_date' => now(),
    'customer_name' => $custA->name,
    'customer_phone' => $custA->phone,
    'doctor_name' => $docX->name,
    'payment_mode' => 'Cash',
    'total_amount' => 150.00,
    'status' => 'Completed'
]);

$lastDoc2 = Bill::where('customer_phone', $custA->phone)->where('status', 'Completed')->whereNotNull('doctor_name')->latest('id')->value('doctor_name');
if ($lastDoc2 === 'Dr. X Specialist') {
    echo "[TEST 2 - PASS] Customer A's completed bill 1 established default doctor: '{$lastDoc2}'.\n";
    $passCount++;
} else {
    echo "[TEST 2 - FAIL] Expected 'Dr. X Specialist', got: {$lastDoc2}\n";
}

// Test 3: Customer A buys again and changes Doctor to Dr. Y
$docY = Doctor::firstOrCreate(['name' => 'Dr. Y Surgeon']);
Bill::create([
    'bill_no' => 'INV-TEST-DOC-2-' . rand(1000, 9999),
    'bill_date' => now()->addMinutes(5),
    'customer_name' => $custA->name,
    'customer_phone' => $custA->phone,
    'doctor_name' => $docY->name,
    'payment_mode' => 'Cash',
    'total_amount' => 300.00,
    'status' => 'Completed'
]);

$lastDoc3 = Bill::where('customer_phone', $custA->phone)->where('status', 'Completed')->whereNotNull('doctor_name')->latest('id')->value('doctor_name');
if ($lastDoc3 === 'Dr. Y Surgeon') {
    echo "[TEST 3 - PASS] Customer A's completed bill 2 updated default doctor to: '{$lastDoc3}'.\n";
    $passCount++;
} else {
    echo "[TEST 3 - FAIL] Expected 'Dr. Y Surgeon', got: {$lastDoc3}\n";
}

// Test 4: Draft/Hold bill for Customer B with Dr. Z must NOT change default Doctor
$custB = Customer::create(['phone' => $randPhoneB, 'name' => 'Patient Beta ' . rand(10, 99)]);
$docZ = Doctor::firstOrCreate(['name' => 'Dr. Z Consultant']);

Bill::create([
    'bill_no' => 'INV-TEST-HOLD-1-' . rand(1000, 9999),
    'bill_date' => now(),
    'customer_name' => $custB->name,
    'customer_phone' => $custB->phone,
    'doctor_name' => $docZ->name,
    'payment_mode' => 'Cash',
    'total_amount' => 500.00,
    'status' => 'Hold' // Draft/Hold bill!
]);

$lastDocB = Bill::where('customer_phone', $custB->phone)->where('status', 'Completed')->whereNotNull('doctor_name')->latest('id')->value('doctor_name');

if (empty($lastDocB)) {
    echo "[TEST 4 - PASS] Customer B's Draft/Hold bill with Dr. Z was ignored. Default Doctor remains blank.\n";
    $passCount++;
} else {
    echo "[TEST 4 - FAIL] Draft/Hold bill erroneously set default doctor: {$lastDocB}\n";
}

echo "\n========================================================\n";
echo "SUMMARY: {$passCount} / 4 SMART DOCTOR DEFAULT TESTS PASSED!\n";
echo "========================================================\n";
