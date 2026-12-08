<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\Company;
use App\Models\Customer;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SmartPosSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected Outlet $outletA;
    protected Outlet $outletB;
    protected User $pharmacistUser;
    protected Product $otcProduct;
    protected Product $rxProduct;
    protected Product $inactiveProduct;
    protected Batch $batchFEFO1;
    protected Batch $batchFEFO2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);

        $uid = rand(1000, 9999);

        // Outlets
        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Store A {$uid}",
            'store_code' => "OUT-A-{$uid}",
            'address_line_1' => 'Main Market, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'gstin' => "08AAAAA{$uid}A1Z5",
            'dl_number' => "DL-{$uid}1",
            'mobile' => "98{$uid}55511",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->outletB = Outlet::create([
            'store_name' => "DavaHome Store B {$uid}",
            'store_code' => "OUT-B-{$uid}",
            'address_line_1' => 'Hiran Magri, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313002',
            'gstin' => "08BBBBB{$uid}B2Z8",
            'dl_number' => "DL-{$uid}2",
            'mobile' => "98{$uid}55522",
            'status' => 'Active',
            'store_type' => 'Franchise',
        ]);

        // Pharmacist User
        $this->pharmacistUser = User::create([
            'name' => 'Pharmacist Tester',
            'username' => 'pharm_' . $uid,
            'email' => 'pharm_' . $uid . '@davahome.com',
            'phone' => '999' . $uid,
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        // Company
        $company = Company::create(['name' => 'SmartPharma Ltd ' . $uid, 'status' => 'active']);

        // Active OTC Product
        $this->otcProduct = Product::create([
            'product_code' => 'BAR-OTC-' . $uid,
            'name' => 'Dolo 650mg Paracetamol ' . $uid,
            'composition' => 'Paracetamol 650mg',
            'company_id' => $company->id,
            'hsn_code' => '890100' . $uid,
            'gst_rate' => 12.00,
            'pack_size' => '1x15 Tablets',
            'units_per_pack' => 15,
            'mrp' => 30.00,
            'price' => 30.00,
            'status' => 'active',
            'is_prescription_required' => false,
            'schedule' => 'OTC',
        ]);

        // Rx Schedule H1 Product
        $this->rxProduct = Product::create([
            'product_code' => 'BAR-RX-' . $uid,
            'name' => 'Ciplox 500mg Rx ' . $uid,
            'composition' => 'Ciprofloxacin 500mg',
            'company_id' => $company->id,
            'hsn_code' => '890200' . $uid,
            'gst_rate' => 12.00,
            'pack_size' => '1x10 Tablets',
            'units_per_pack' => 10,
            'mrp' => 80.00,
            'price' => 80.00,
            'status' => 'active',
            'is_prescription_required' => true,
            'schedule' => 'H1',
        ]);

        // Inactive Product
        $this->inactiveProduct = Product::create([
            'product_code' => 'BAR-INACTIVE-' . $uid,
            'name' => 'Banned Drug ' . $uid,
            'composition' => 'Banned Salt',
            'company_id' => $company->id,
            'hsn_code' => '890999' . $uid,
            'status' => 'inactive',
        ]);

        // Batches for OTC Product (FEFO Ordering: batch1 expires sooner than batch2)
        $this->batchFEFO1 = Batch::create([
            'product_id' => $this->otcProduct->id,
            'batch_no' => 'BATCH-EARLY-' . $uid,
            'mrp' => 30.00,
            'purchase_rate' => 18.00,
            'selling_price' => 30.00,
            'stock_qty' => 50,
            'expiry_date' => now()->addMonths(3)->toDateString(),
            'is_active' => true,
        ]);

        $this->batchFEFO2 = Batch::create([
            'product_id' => $this->otcProduct->id,
            'batch_no' => 'BATCH-LATER-' . $uid,
            'mrp' => 30.00,
            'purchase_rate' => 18.00,
            'selling_price' => 30.00,
            'stock_qty' => 100,
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'is_active' => true,
        ]);

        // LocationStock in Outlet A
        LocationStock::create([
            'batch_id' => $this->batchFEFO1->id,
            'outlet_id' => $this->outletA->id,
            'physical_qty' => 50,
            'reserved_qty' => 0,
        ]);

        LocationStock::create([
            'batch_id' => $this->batchFEFO2->id,
            'outlet_id' => $this->outletA->id,
            'physical_qty' => 100,
            'reserved_qty' => 0,
        ]);

        // Batch for Rx Product
        $batchRx = Batch::create([
            'product_id' => $this->rxProduct->id,
            'batch_no' => 'BATCH-RX-' . $uid,
            'mrp' => 80.00,
            'purchase_rate' => 50.00,
            'selling_price' => 80.00,
            'stock_qty' => 40,
            'expiry_date' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        LocationStock::create([
            'batch_id' => $batchRx->id,
            'outlet_id' => $this->outletA->id,
            'physical_qty' => 40,
            'reserved_qty' => 0,
        ]);
    }

    /** @test A. Barcode Auto-Add & FEFO Batch Resolution */
    public function test_a_barcode_scan_auto_adds_fefo_batch()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->otcProduct->product_code}");

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('auto_add', true);
        $response->assertJsonPath('product.id', $this->otcProduct->id);
        // FEFO Verification: earliest expiring batch must be auto-selected
        $response->assertJsonPath('batch.id', $this->batchFEFO1->id);
    }

    /** @test B & C & D. Repeat Barcode Scan & Cart Behavior (Server Endpoint Integrity) */
    public function test_b_c_d_repeat_barcode_scan_endpoint_consistency()
    {
        // Scan 1
        $res1 = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->otcProduct->hsn_code}");
        $res1->assertStatus(200);
        $res1->assertJsonPath('success', true);

        // Scan 2 (same code)
        $res2 = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->otcProduct->hsn_code}");
        $res2->assertStatus(200);
        $res2->assertJsonPath('batch.id', $this->batchFEFO1->id);
    }

    /** @test E. Unknown Barcode Error */
    public function test_e_unknown_barcode_returns_404_error()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson('/sale-invoice/search/barcode-scan?barcode=UNKNOWN-999999');

        $response->assertStatus(404);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('reason', 'NOT_FOUND');
    }

    /** @test F & G. Out-of-Stock or Expired-Only Barcode Handling */
    public function test_f_g_out_of_stock_or_expired_only_barcode_returns_422()
    {
        // Create product with only expired batch
        $uid = rand(1000, 9999);
        $expProduct = Product::create([
            'product_code' => 'EXPIRED-' . $uid,
            'name' => 'Expired Medicine ' . $uid,
            'status' => 'active',
        ]);

        $expBatch = Batch::create([
            'product_id' => $expProduct->id,
            'batch_no' => 'EXP-BATCH-' . $uid,
            'mrp' => 50.00,
            'purchase_rate' => 30.00,
            'selling_price' => 50.00,
            'stock_qty' => 10,
            'expiry_date' => now()->subMonth()->toDateString(), // Expired
            'is_active' => true,
        ]);

        LocationStock::create([
            'batch_id' => $expBatch->id,
            'outlet_id' => $this->outletA->id,
            'physical_qty' => 10,
            'reserved_qty' => 0,
        ]);

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$expProduct->product_code}");

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('reason', 'OUT_OF_STOCK');
    }

    /** @test H. Inactive Product Handling */
    public function test_h_inactive_product_barcode_returns_422()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->inactiveProduct->product_code}");

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('reason', 'INACTIVE');
    }

    /** @test I & J & K. Prescription & Schedule H1 Medicine Warning Flagging */
    public function test_i_j_k_prescription_medicine_flagged_correctly()
    {
        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->rxProduct->product_code}");

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('requires_prescription', true);
        $response->assertJsonPath('product.schedule', 'H1');
    }

    /** @test L, M, N, O. Smart Search Modes (Brand, Salt, Code, Batch) */
    public function test_l_m_n_o_smart_search_modes()
    {
        // Brand Search
        $brandRes = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson('/sale-invoice/search/medicines?q=Dolo&mode=smart');
        $brandRes->assertStatus(200);
        $brandRes->assertJsonPath('success', true);

        // Salt / Generic Search
        $saltRes = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson('/sale-invoice/search/medicines?q=Paracetamol&mode=generic');
        $saltRes->assertStatus(200);
        $saltRes->assertJsonPath('success', true);

        // Code Search
        $codeRes = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/medicines?q={$this->otcProduct->product_code}&mode=code");
        $codeRes->assertStatus(200);
        $codeRes->assertJsonPath('success', true);

        // Batch Search
        $batchRes = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/medicines?q={$this->batchFEFO1->batch_no}&mode=batch");
        $batchRes->assertStatus(200);
        $batchRes->assertJsonPath('success', true);
    }

    /** @test P. Outlet Stock Scoping */
    public function test_p_outlet_stock_scoping_isolation()
    {
        // Create user for Outlet B where Outlet A batches have 0 stock
        $userB = User::create([
            'name' => 'Outlet B Pharm',
            'username' => 'pharm_b_' . rand(1000, 9999),
            'email' => 'pharm_b_' . rand(1000, 9999) . '@davahome.com',
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletB->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($userB, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->otcProduct->product_code}");

        // Stock in Outlet B is 0, so should return OUT_OF_STOCK
        $response->assertStatus(422);
        $response->assertJsonPath('reason', 'OUT_OF_STOCK');
    }

    /** @test Q & R & S. No Stock Deduction on Scan / Cart Add & Authoritative Stock Deduction on Bill Save */
    public function test_q_r_s_stock_deduction_only_at_bill_completion()
    {
        $initialStock = $this->batchFEFO1->stock_qty; // 50

        // 1. Scan barcode (cart operation only)
        $scanRes = $this->actingAs($this->pharmacistUser, 'web')
            ->getJson("/sale-invoice/search/barcode-scan?barcode={$this->otcProduct->product_code}");
        $scanRes->assertStatus(200);

        // Assert physical batch stock is NOT deducted by scan
        $this->assertEquals($initialStock, $this->batchFEFO1->fresh()->stock_qty);

        // 2. Complete POS Bill transaction
        $customer = Customer::create(['name' => 'Counter Customer', 'phone' => '98290' . rand(10000, 99999)]);

        $billData = [
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'doctor_name' => 'Dr. Consultation',
            'payment_mode' => 'Cash',
            'status' => 'Completed',
            'items' => [
                [
                    'product_id' => $this->otcProduct->id,
                    'batch_id' => $this->batchFEFO1->id,
                    'quantity' => 10,
                ],
            ],
        ];

        $postRes = $this->actingAs($this->pharmacistUser, 'web')
            ->postJson(route('billing.store'), $billData);

        $postRes->assertStatus(200);
        $postRes->assertJsonPath('success', true);

        // Assert stock deducted ONLY upon final bill completion (50 - 10 = 40)
        $this->assertEquals(40, $this->batchFEFO1->fresh()->stock_qty);
    }
}
