<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockTransferService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RackShelfLocationTest extends TestCase
{
    use DatabaseTransactions;

    protected Outlet $outletA;
    protected Outlet $outletB;
    protected User $adminUser;
    protected User $pharmacistUser;
    protected Supplier $supplier;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\App\Http\Middleware\CheckInactivityTimeoutMiddleware::class);
        $this->withoutMiddleware(\App\Http\Middleware\SetRoleSessionCookieMiddleware::class);

        $uid = rand(1000, 9999);

        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Store Alpha {$uid}",
            'store_code' => "OUT-RS-A-{$uid}",
            'address_line_1' => 'MG Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302001',
            'gstin' => "08AAACD{$uid}A1Z1",
            'mobile' => "98{$uid}5511",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->outletB = Outlet::create([
            'store_name' => "DavaHome Store Beta {$uid}",
            'store_code' => "OUT-RS-B-{$uid}",
            'address_line_1' => 'Tonk Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302015',
            'gstin' => "08AAACD{$uid}B1Z2",
            'mobile' => "98{$uid}5522",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->adminUser = User::create([
            'username' => "admin_rs_{$uid}",
            'name' => "Admin User {$uid}",
            'email' => "admin.rs.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
            'outlet_id' => $this->outletA->id,
        ]);

        $this->pharmacistUser = User::create([
            'username' => "pharmacist_rs_{$uid}",
            'name' => "Pharmacist User {$uid}",
            'email' => "pharmacist.rs.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
            'outlet_id' => $this->outletA->id,
        ]);

        $this->supplier = Supplier::create([
            'name' => "Pharma Wholesale {$uid}",
            'phone' => "9876543210",
        ]);

        $this->product = Product::create([
            'name' => "Paracetamol 500 mg {$uid}",
            'product_code' => "MED-PCM-{$uid}",
            'composition' => "Paracetamol 500mg",
            'mrp' => 50.00,
            'price' => 50.00,
            'status' => 'active',
        ]);
    }

    /** @test */
    public function test_H_and_I_stock_save_requires_and_stores_rack_shelf_correctly()
    {
        $token = 'test-csrf-token';
        $response = $this->actingAs($this->adminUser, 'web')
            ->withSession(['_token' => $token])
            ->post('/purchase', [
                '_token' => $token,
                'supplier_id' => $this->supplier->id,
                'invoice_no' => 'INV-PUR-RS-001',
                'invoice_date' => date('Y-m-d'),
                'payment_mode' => 'Cash',
                'status' => 'POSTED',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'batch_no' => 'BATCH-RS-001',
                    'expiry_date' => '2028-12-31',
                    'quantity' => 100,
                    'purchase_rate' => 30.00,
                    'mrp' => 50.00,
                    'rack' => 'A-04',
                    'shelf' => '02',
                    'bin' => 'B-01',
                ]
            ]
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertStatus(302);

        $pItem = \App\Models\PurchaseItem::where('batch_no', 'BATCH-RS-001')->first();
        $this->assertNotNull($pItem);
        $batch = Batch::where('batch_no', 'BATCH-RS-001')->first();
        $ls = LocationStock::where('batch_id', $batch->id)->first();
        $this->assertNotNull($ls);
        $this->assertEquals('A-04', $ls->rack);
        $this->assertEquals('02', $ls->shelf);
    }

    /** @test */
    public function test_J_saved_rack_shelf_becomes_locked()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-LOCK-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->assignLocation('A-04', '02');

        $this->assertTrue($ls->fresh()->is_location_locked);
    }

    /** @test */
    public function test_K_L_and_M_direct_forged_mutation_rejected_by_server()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-FORGE-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->assignLocation('A-04', '02');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Physical storage location (Rack/Shelf) is locked');

        $ls->update([
            'rack' => 'B-99',
            'shelf' => '99',
        ]);
    }

    /** @test */
    public function test_N_quantity_adjustment_does_not_alter_rack_shelf()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-QTY-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->assignLocation('A-04', '02');
        $ls->update(['physical_qty' => 100]);

        // Qty 100 -> 80
        $ls->update(['physical_qty' => 80]);
        $freshLs = $ls->fresh();
        $this->assertEquals(80, $freshLs->physical_qty);
        $this->assertEquals('A-04', $freshLs->rack);
        $this->assertEquals('02', $freshLs->shelf);

        // Qty 80 -> 120
        $ls->update(['physical_qty' => 120]);
        $freshLs2 = $ls->fresh();
        $this->assertEquals(120, $freshLs2->physical_qty);
        $this->assertEquals('A-04', $freshLs2->rack);
        $this->assertEquals('02', $freshLs2->shelf);
    }

    /** @test */
    public function test_O_same_product_can_have_different_locations_at_different_outlets()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-MULTI-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);

        $lsA = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $lsA->assignLocation('A-04', '02');

        $lsB = LocationStock::getOrCreateForBatch($batch->id, $this->outletB->id);
        $lsB->assignLocation('B-03', '01');

        $this->assertEquals('A-04', $lsA->fresh()->rack);
        $this->assertEquals('B-03', $lsB->fresh()->rack);
    }

    /** @test */
    public function test_P_different_batches_can_have_different_locations()
    {
        $batch1 = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-LOC-01',
            'expiry_date' => '2027-06-30',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);
        $ls1 = LocationStock::getOrCreateForBatch($batch1->id, $this->outletA->id);
        $ls1->assignLocation('RACK-1', 'SHELF-1');

        $batch2 = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-LOC-02',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);
        $ls2 = LocationStock::getOrCreateForBatch($batch2->id, $this->outletA->id);
        $ls2->assignLocation('RACK-2', 'SHELF-2');

        $this->assertEquals('RACK-1', $ls1->fresh()->rack);
        $this->assertEquals('RACK-2', $ls2->fresh()->rack);
    }

    /** @test */
    public function test_Q_and_R_stock_transfer_destination_requires_location_and_source_remains_correct()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-TRF-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);
        $lsSource = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $lsSource->assignLocation('A-04', '02');
        $lsSource->update(['physical_qty' => 100]);

        $service = new StockTransferService();
        $transfer = $service->createTransfer([
            'source_outlet_id' => $this->outletA->id,
            'destination_outlet_id' => $this->outletB->id,
            'status' => StockTransfer::STATUS_DISPATCHED,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'batch_id' => $batch->id,
                    'batch_no' => 'BATCH-TRF-001',
                    'transfer_qty' => 40,
                ]
            ]
        ], $this->adminUser);

        // Receive at destination with new physical location
        $tItem = $transfer->items->first();
        $service->receiveTransfer($transfer->id, [
            [
                'item_id' => $tItem->id,
                'received_qty' => 40,
                'destination_rack' => 'B-03',
                'destination_shelf' => '01',
            ]
        ], $this->adminUser);

        // Verify source location remains historical
        $this->assertEquals('A-04', $lsSource->fresh()->rack);

        // Verify destination location is assigned and locked
        $lsDest = LocationStock::where('batch_id', $batch->id)->where('outlet_id', $this->outletB->id)->first();
        $this->assertNotNull($lsDest);
        $this->assertEquals('B-03', $lsDest->rack);
        $this->assertEquals('01', $lsDest->shelf);
    }

    /** @test */
    public function test_S_and_T_fefo_selects_correct_batch_and_pos_shows_location()
    {
        // Batch 1: Expiring earlier
        $batch1 = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-FEFO-EARLY',
            'expiry_date' => date('Y-m-d', strtotime('+3 months')),
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);
        $ls1 = LocationStock::getOrCreateForBatch($batch1->id, $this->outletA->id);
        $ls1->assignLocation('RACK-EARLY', 'SHELF-1');
        $ls1->update(['physical_qty' => 50]);

        // Batch 2: Expiring later
        $batch2 = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-FEFO-LATE',
            'expiry_date' => date('Y-m-d', strtotime('+12 months')),
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);
        $ls2 = LocationStock::getOrCreateForBatch($batch2->id, $this->outletA->id);
        $ls2->assignLocation('RACK-LATE', 'SHELF-9');
        $ls2->update(['physical_qty' => 50]);

        $response = $this->actingAs($this->pharmacistUser, 'web')
            ->get("/sale-invoice/search/barcode-scan?barcode={$this->product->product_code}");

        $response->assertStatus(200);
        $batchRes = $response->json('batch');
        $this->assertEquals('BATCH-FEFO-EARLY', $batchRes['batch_no']);
        $this->assertEquals('RACK-EARLY', $batchRes['rack']);
    }

    /** @test */
    public function test_U_missing_historical_location_displays_location_not_assigned()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-OLD-NO-LOC',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->update(['physical_qty' => 50]);

        $this->assertEquals('Location Not Assigned', $ls->physical_location_display);
    }

    /** @test */
    public function test_V_audit_record_created_for_mutation_rejection()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-AUDIT-001',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->assignLocation('A-04', '02');

        try {
            $ls->update(['rack' => 'ATTEMPT-MUTATE']);
        } catch (\InvalidArgumentException $e) {
            // Expected exception caught
        }

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'MUTATION_REJECTED',
            'module' => 'Stock Location Lock',
        ]);
    }

    /** @test */
    public function test_W_bin_mutation_rejected_on_locked_location()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-BIN-MUTATE',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $ls = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $ls->assignLocation('A-04', '02', 'BIN-01');

        $this->expectException(\InvalidArgumentException::class);
        $ls->update(['bin' => 'BIN-FORGED']);
    }

    /** @test */
    public function test_X_unassigned_destination_does_not_leak_source_location()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-LEAK-PREVENT',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 50,
            'status' => 'active',
            'is_active' => true,
        ]);

        $lsA = LocationStock::getOrCreateForBatch($batch->id, $this->outletA->id);
        $lsA->assignLocation('CW-RACK-99', 'CW-SHELF-99');

        $lsB = LocationStock::getOrCreateForBatch($batch->id, $this->outletB->id);
        $lsB->update(['physical_qty' => 10]);

        $this->assertEquals('Location Not Assigned', $lsB->physical_location_display);

        $pharmacistUserB = User::create([
            'username' => "pharmacist_rs_b_" . rand(1000, 9999),
            'name' => "Pharmacist User B",
            'email' => "pharmacist.rs.b." . rand(1000, 9999) . "@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
            'outlet_id' => $this->outletB->id,
        ]);

        $response = $this->actingAs($pharmacistUserB, 'web')
            ->get("/sale-invoice/search/batches/{$this->product->id}");

        $response->assertStatus(200);
        $batches = $response->json('batches');
        $this->assertNotEmpty($batches);
        $this->assertEquals('Location Not Assigned', $batches[0]['location_display']);
    }

    /** @test */
    public function test_Y_same_batch_multi_outlet_isolation_A_B_C()
    {
        $uid = rand(1000, 9999);

        $outletC = Outlet::create([
            'store_name' => "DavaHome Store Gamma {$uid}",
            'store_code' => "OUT-RS-C-{$uid}",
            'address_line_1' => 'Ajmer Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302006',
            'gstin' => "08AAACD{$uid}C1Z3",
            'mobile' => "98{$uid}5533",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $batchX = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'BATCH-MULTI-ABC',
            'expiry_date' => '2028-12-31',
            'purchase_rate' => 30.00,
            'mrp' => 50.00,
            'selling_price' => 50.00,
            'stock_qty' => 150,
            'status' => 'active',
            'is_active' => true,
        ]);

        // Outlet A -> Rack A1
        $lsA = LocationStock::getOrCreateForBatch($batchX->id, $this->outletA->id);
        $lsA->assignLocation('Rack A1', 'Shelf 01');
        $lsA->update(['physical_qty' => 50]);

        // Outlet B -> Rack B9
        $lsB = LocationStock::getOrCreateForBatch($batchX->id, $this->outletB->id);
        $lsB->assignLocation('Rack B9', 'Shelf 09');
        $lsB->update(['physical_qty' => 50]);

        // Outlet C -> Location Not Assigned
        $lsC = LocationStock::getOrCreateForBatch($batchX->id, $outletC->id);
        $lsC->update(['physical_qty' => 50]);

        // Model-level location display verification
        $this->assertEquals('Rack: Rack A1 | Shelf: Shelf 01', $lsA->physical_location_display);
        $this->assertEquals('Rack: Rack B9 | Shelf: Shelf 09', $lsB->physical_location_display);
        $this->assertEquals('Location Not Assigned', $lsC->physical_location_display);

        // API-level location resolution verification per outlet
        $userA = $this->pharmacistUser; // outlet_id = outletA

        $userB = User::create([
            'username' => "pharmacist_iso_b_{$uid}",
            'name' => "Pharmacist B {$uid}",
            'email' => "pharmacist.iso.b.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
            'outlet_id' => $this->outletB->id,
        ]);

        $userC = User::create([
            'username' => "pharmacist_iso_c_{$uid}",
            'name' => "Pharmacist C {$uid}",
            'email' => "pharmacist.iso.c.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
            'outlet_id' => $outletC->id,
        ]);

        // Query POS batch search as User A (Outlet A)
        $resA = $this->actingAs($userA, 'web')->get("/sale-invoice/search/batches/{$this->product->id}");
        $resA->assertStatus(200);
        $bA = collect($resA->json('batches'))->firstWhere('batch_no', 'BATCH-MULTI-ABC');
        $this->assertNotNull($bA);
        $this->assertEquals('Rack: Rack A1 | Shelf: Shelf 01', $bA['location_display']);

        // Query POS batch search as User B (Outlet B)
        $resB = $this->actingAs($userB, 'web')->get("/sale-invoice/search/batches/{$this->product->id}");
        $resB->assertStatus(200);
        $bB = collect($resB->json('batches'))->firstWhere('batch_no', 'BATCH-MULTI-ABC');
        $this->assertNotNull($bB);
        $this->assertEquals('Rack: Rack B9 | Shelf: Shelf 09', $bB['location_display']);

        // Query POS batch search as User C (Outlet C)
        $resC = $this->actingAs($userC, 'web')->get("/sale-invoice/search/batches/{$this->product->id}");
        $resC->assertStatus(200);
        $bC = collect($resC->json('batches'))->firstWhere('batch_no', 'BATCH-MULTI-ABC');
        $this->assertNotNull($bC);
        $this->assertEquals('Location Not Assigned', $bC['location_display']);
    }
}
