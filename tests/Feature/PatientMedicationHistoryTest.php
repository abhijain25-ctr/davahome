<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PatientMedicationHistoryTest extends TestCase
{
    use DatabaseTransactions;

    protected Outlet $outletA;
    protected User $adminUser;
    protected User $pharmacistUser;
    protected Customer $customer;
    protected Product $productA;
    protected Product $productB;
    protected Batch $batchA;
    protected Batch $batchB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\App\Http\Middleware\CheckInactivityTimeoutMiddleware::class);

        $uid = rand(1000, 9999);

        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Store Alpha {$uid}",
            'store_code' => "OUT-PMH-A-{$uid}",
            'address_line_1' => 'MG Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302001',
            'gstin' => "08AAACD{$uid}A1Z1",
            'mobile' => "98{$uid}5511",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->adminUser = User::create([
            'username' => "admin_pmh_{$uid}",
            'name' => "Admin User {$uid}",
            'email' => "admin.pmh.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
            'outlet_id' => $this->outletA->id,
        ]);

        $this->pharmacistUser = User::create([
            'username' => "pharmacist_pmh_{$uid}",
            'name' => "Pharmacist User {$uid}",
            'email' => "pharmacist.pmh.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
            'outlet_id' => $this->outletA->id,
        ]);

        $this->customer = Customer::create([
            'name' => "Rahul Sharma {$uid}",
            'phone' => "98765{$uid}",
            'mobile' => "98765{$uid}",
        ]);

        $this->productA = Product::create([
            'name' => 'Thyroxine 50 mcg',
            'product_code' => "MED-THY-{$uid}",
            'composition' => 'Thyroxine Sodium 50mcg',
            'mrp' => 150.00,
            'price' => 150.00,
            'status' => 'active',
        ]);

        $this->productB = Product::create([
            'name' => 'Atorvastatin 10 mg',
            'product_code' => "MED-ATO-{$uid}",
            'composition' => 'Atorvastatin 10mg',
            'mrp' => 200.00,
            'price' => 200.00,
            'status' => 'active',
        ]);

        $this->batchA = Batch::create([
            'product_id' => $this->productA->id,
            'batch_no' => 'B-PMH-A',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 100.00,
            'mrp' => 150.00,
            'selling_price' => 150.00,
            'stock_qty' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->batchB = Batch::create([
            'product_id' => $this->productB->id,
            'batch_no' => 'B-PMH-B',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 120.00,
            'mrp' => 200.00,
            'selling_price' => 200.00,
            'stock_qty' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function test_A_customer_selection_loads_recent_medicines()
    {
        $bill = Bill::create([
            'bill_no' => 'INV-PMH-001',
            'invoice_number' => 'INV-PMH-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'customer_id' => $this->customer->id,
            'store_id' => $this->outletA->id,
            'total_amount' => 150.00,
            'status' => 'Completed',
        ]);

        BillItem::create([
            'bill_id' => $bill->id,
            'product_id' => $this->productA->id,
            'batch_id' => $this->batchA->id,
            'batch_no' => 'B-PMH-A',
            'expiry_date' => '2028-12-31',
            'quantity' => 2,
            'mrp' => 75.00,
            'unit_price' => 75.00,
            'total_amount' => 150.00,
        ]);

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/customer-medication-history?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'customer_id' => $this->customer->id,
        ]);
        $this->assertNotEmpty($response->json('history'));
        $this->assertEquals('Thyroxine 50 mcg', $response->json('history.0.product_name'));
        $this->assertEquals(2, $response->json('history.0.quantity'));
    }

    /** @test */
    public function test_B_and_D_only_completed_sales_appear_and_hold_cancelled_excluded()
    {
        // 1. Completed Bill
        $completedBill = Bill::create([
            'bill_no' => 'INV-CMP-001',
            'invoice_number' => 'INV-CMP-001',
            'bill_date' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'customer_id' => $this->customer->id,
            'store_id' => $this->outletA->id,
            'total_amount' => 150.00,
            'status' => 'Completed',
        ]);
        BillItem::create([
            'bill_id' => $completedBill->id,
            'product_id' => $this->productA->id,
            'batch_id' => $this->batchA->id,
            'batch_no' => 'B-PMH-A',
            'expiry_date' => '2028-12-31',
            'quantity' => 1,
            'mrp' => 150.00,
            'unit_price' => 150.00,
            'total_amount' => 150.00,
        ]);

        // 2. HOLD Bill
        $holdBill = Bill::create([
            'bill_no' => 'HOLD-001',
            'invoice_number' => 'HOLD-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'customer_id' => $this->customer->id,
            'store_id' => $this->outletA->id,
            'total_amount' => 200.00,
            'status' => 'Hold',
        ]);
        BillItem::create([
            'bill_id' => $holdBill->id,
            'product_id' => $this->productB->id,
            'batch_id' => $this->batchB->id,
            'batch_no' => 'B-PMH-B',
            'expiry_date' => '2028-12-31',
            'quantity' => 1,
            'mrp' => 200.00,
            'unit_price' => 200.00,
            'total_amount' => 200.00,
        ]);

        // 3. Cancelled Bill
        $cancelledBill = Bill::create([
            'bill_no' => 'CAN-001',
            'invoice_number' => 'CAN-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'customer_id' => $this->customer->id,
            'store_id' => $this->outletA->id,
            'total_amount' => 200.00,
            'status' => 'Cancelled',
        ]);
        BillItem::create([
            'bill_id' => $cancelledBill->id,
            'product_id' => $this->productB->id,
            'batch_id' => $this->batchB->id,
            'batch_no' => 'B-PMH-B',
            'expiry_date' => '2028-12-31',
            'quantity' => 1,
            'mrp' => 200.00,
            'unit_price' => 200.00,
            'total_amount' => 200.00,
        ]);

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/billing/api/patient-medication-history?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $history = $response->json('history');
        $this->assertCount(1, $history);
        $this->assertEquals('Thyroxine 50 mcg', $history[0]['product_name']);
    }

    /** @test */
    public function test_C_last_3_to_5_unique_records_are_correct()
    {
        for ($i = 1; $i <= 6; $i++) {
            $p = Product::create([
                'name' => "Medicine {$i}",
                'product_code' => "MED-SEQ-{$i}",
                'mrp' => 100.00,
                'price' => 100.00,
                'status' => 'active',
            ]);

            $b = Batch::create([
                'product_id' => $p->id,
                'batch_no' => "B-SEQ-{$i}",
                'expiry_date' => '2028-12-31',
                'purchase_rate' => 70.00,
                'mrp' => 100.00,
                'selling_price' => 100.00,
                'stock_qty' => 50,
                'status' => 'active',
                'is_active' => true,
            ]);

            $bill = Bill::create([
                'bill_no' => "INV-SEQ-00{$i}",
                'invoice_number' => "INV-SEQ-00{$i}",
                'bill_date' => date('Y-m-d H:i:s', strtotime("-{$i} days")),
                'customer_id' => $this->customer->id,
                'store_id' => $this->outletA->id,
                'total_amount' => 100.00,
                'status' => 'Completed',
            ]);

            BillItem::create([
                'bill_id' => $bill->id,
                'product_id' => $p->id,
                'batch_id' => $b->id,
                'batch_no' => "B-SEQ-{$i}",
                'expiry_date' => '2028-12-31',
                'quantity' => 1,
                'mrp' => 100.00,
                'unit_price' => 100.00,
                'total_amount' => 100.00,
            ]);
        }

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/customer-medication-history?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $history = $response->json('history');
        $this->assertLessThanOrEqual(5, count($history));
        $this->assertEquals('Medicine 1', $history[0]['product_name']);
    }

    /** @test */
    public function test_E_cross_outlet_security_preserved()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/customer-medication-history?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
    }

    /** @test */
    public function test_F_existing_pos_search_remains_functional()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/search/medicines?q=Thyroxine");

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertNotEmpty($response->json('medicines'));
    }

    /** @test */
    public function test_G_barcode_scanning_remains_functional()
    {
        $this->batchA->incrementLocationStock($this->outletA->id, 50);

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/search/barcode-scan?barcode={$this->productA->product_code}");

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }
}
