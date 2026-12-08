<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseSuggestion;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\AutoReorderService;
use App\Services\ShortbookService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutoPurchaseSuggestionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $pharmacist;
    protected Supplier $supplier;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = Str::random(5);

        $this->admin = User::create([
            'name' => 'Central Admin',
            'username' => 'admin_' . $uniq,
            'email' => 'admin_' . $uniq . '@davahome.com',
            'phone' => '987' . rand(1000000, 9999999),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->pharmacist = User::create([
            'name' => 'Outlet Pharmacist',
            'username' => 'pharmacist_' . $uniq,
            'email' => 'pharmacist_' . $uniq . '@davahome.com',
            'phone' => '987' . rand(1000000, 9999999),
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Apex Pharma Distributor',
            'company_name' => 'Apex Pharma Pvt Ltd',
            'phone' => '9800011122',
            'status' => 'active',
        ]);

        $this->product = Product::create([
            'product_code' => 'DOL650',
            'name' => 'Dolo 650mg Paracetamol',
            'composition' => 'Paracetamol 650mg',
            'unit' => 'Strip',
            'pack_size' => '1x15',
            'selling_unit' => 'Strip',
            'units_per_pack' => 15,
            'shortbook_threshold' => 10,
            'min_stock_level' => 10,
            'preferred_stock_level' => 50,
            'status' => 'active',
        ]);

        // Map supplier
        SupplierProduct::create([
            'supplier_id' => $this->supplier->id,
            'product_id' => $this->product->id,
            'purchase_rate' => 20.00,
            'is_preferred' => true,
            'status' => 'active',
        ]);
    }

    /** @test */
    public function test_a_below_minimum_stock_creates_suggestion()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B101',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 5,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);

        $suggestion = PurchaseSuggestion::where('product_id', $this->product->id)->first();
        $this->assertNotNull($suggestion);
        $this->assertEquals('SUGGESTED', $suggestion->status);
        $this->assertEquals($this->supplier->id, $suggestion->supplier_id);
    }

    /** @test */
    public function test_b_above_threshold_creates_no_suggestion()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B102',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 20, // Above threshold of 10
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);

        $suggestion = PurchaseSuggestion::where('product_id', $this->product->id)
            ->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED'])
            ->first();
        $this->assertNull($suggestion);
    }

    /** @test */
    public function test_c_correct_suggested_quantity()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B103',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 5,
            'status' => 'active',
        ]);

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $this->assertNotNull($suggestion);
        // Target stock level is 50. Available stock is 5. Suggested Qty = 50 - 5 = 45
        $this->assertEquals(45, $suggestion->suggested_qty);
    }

    /** @test */
    public function test_d_reserved_stock_considered_correctly()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B104',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 12, // Physical stock 12
            'status' => 'active',
        ]);

        LocationStock::create([
            'batch_id' => $batch->id,
            'outlet_id' => 1,
            'physical_qty' => 12,
            'reserved_qty' => 5, // 5 reserved -> Available = 7 (<= min_stock_level 10)
        ]);

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $this->assertNotNull($suggestion);
        $this->assertEquals(7, $suggestion->available_stock);
        $this->assertEquals(5, $suggestion->reserved_stock);
        $this->assertEquals('SUGGESTED', $suggestion->status);
    }

    /** @test */
    public function test_e_supplier_mapping_works()
    {
        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $this->assertNotNull($suggestion);
        $this->assertEquals($this->supplier->id, $suggestion->supplier_id);
        $this->assertEquals('SUGGESTED', $suggestion->status);
    }

    /** @test */
    public function test_f_unmapped_supplier_requires_mapping()
    {
        $unmappedProduct = Product::create([
            'product_code' => 'UNMAP001',
            'name' => 'Unmapped Generic Medicine',
            'min_stock_level' => 10,
            'preferred_stock_level' => 50,
            'status' => 'active',
        ]);

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($unmappedProduct);

        $this->assertNotNull($suggestion);
        $this->assertNull($suggestion->supplier_id);
        $this->assertEquals('MAPPING REQUIRED', $suggestion->status);
    }

    /** @test */
    public function test_g_and_h_multiple_outlet_demands_consolidate_and_preserve_traceability()
    {
        $outletA = Outlet::create([
            'name' => 'Outlet A',
            'store_name' => 'Outlet A Store',
            'store_code' => 'OUT-A',
            'gstin' => '08AAAAA0000A1Z5',
            'mobile' => '9876543210',
            'email' => 'outleta@davahome.com',
            'address_line_1' => '123 Station Rd',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'status' => 'Active',
        ]);
        $outletB = Outlet::create([
            'name' => 'Outlet B',
            'store_name' => 'Outlet B Store',
            'store_code' => 'OUT-B',
            'gstin' => '08AAAAA0000A1Z6',
            'mobile' => '9876543211',
            'email' => 'outletb@davahome.com',
            'address_line_1' => '456 Main St',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'status' => 'Active',
        ]);

        $poA = PurchaseOrder::create([
            'order_number' => 'PO-OUT-A-001',
            'outlet_id' => $outletA->id,
            'outlet_name_snapshot' => 'Outlet A',
            'status' => 'SENT',
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $poA->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'order_qty' => 10,
        ]);

        $poB = PurchaseOrder::create([
            'order_number' => 'PO-OUT-B-001',
            'outlet_id' => $outletB->id,
            'outlet_name_snapshot' => 'Outlet B',
            'status' => 'SENT',
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $poB->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'order_qty' => 15,
        ]);

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestions = $service->generateSuggestions([$this->product->id], 'USER', $this->admin);

        $suggestion = PurchaseSuggestion::where('product_id', $this->product->id)->first();
        $this->assertNotNull($suggestion);

        // Traceability check
        $breakdown = $suggestion->outlet_demand_breakdown;
        $this->assertIsArray($breakdown);
        $this->assertCount(2, $breakdown);

        $totalConsolidatedDemand = array_sum(array_column($breakdown, 'requested_qty'));
        $this->assertEquals(25, $totalConsolidatedDemand);
    }

    /** @test */
    public function test_i_j_k_draft_po_created_correctly_with_zero_payables_and_zero_stock_change()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B105',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 2,
            'status' => 'active',
        ]);

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $initialStock = $this->product->saleableStock();

        // Admin generates Draft PO from Suggestion
        $createdPOs = $service->createDraftPOsFromSuggestions([$suggestion->id], $this->admin);

        $this->assertCount(1, $createdPOs);
        $purchase = $createdPOs[0];
        $this->assertEquals('Pending', $purchase->status);
        $this->assertEquals($this->supplier->id, $purchase->supplier_id);

        // Verification J: Zero Payables created at Draft PO stage
        $supplierLedgersCount = SupplierLedger::where('supplier_id', $this->supplier->id)->count();
        $this->assertEquals(0, $supplierLedgersCount);

        // Verification K: Zero Physical Stock Change at Draft PO stage
        $freshStock = $this->product->saleableStock();
        $this->assertEquals($initialStock, $freshStock);

        // Suggestion status updated
        $freshSugg = PurchaseSuggestion::find($suggestion->id);
        $this->assertEquals('DRAFT PO CREATED', $freshSugg->status);
        $this->assertEquals($purchase->id, $freshSugg->purchase_id);
    }

    /** @test */
    public function test_l_duplicate_suggestion_and_po_prevented()
    {
        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $s1 = $service->calculateAndSyncSuggestionForProduct($this->product);
        $s2 = $service->calculateAndSyncSuggestionForProduct($this->product);

        // Duplicate active suggestion rows should NOT be created
        $count = PurchaseSuggestion::where('product_id', $this->product->id)->count();
        $this->assertEquals(1, $count);
        $this->assertEquals($s1->id, $s2->id);

        // Create Draft PO for this product
        $service->createDraftPOsFromSuggestions([$s1->id], $this->admin);

        // Run calculation again -> status should be ALREADY IN DRAFT PO
        $s3 = $service->calculateAndSyncSuggestionForProduct($this->product);
        $this->assertEquals('ALREADY IN DRAFT PO', $s3->status);
    }

    /** @test */
    public function test_m_dismissal_audited()
    {
        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $reason = "Supplier out of stock until next month";
        $service->dismissSuggestion($suggestion->id, $reason, $this->admin);

        $dismissed = PurchaseSuggestion::find($suggestion->id);
        $this->assertEquals('DISMISSED', $dismissed->status);
        $this->assertEquals($this->admin->id, $dismissed->dismissed_by);
        $this->assertNotNull($dismissed->dismissed_at);
        $this->assertEquals($reason, $dismissed->dismiss_reason);
    }

    /** @test */
    public function test_n_authorization_enforced()
    {
        $this->withoutMiddleware();

        /** @var AutoReorderService $service */
        $service = app(AutoReorderService::class);
        $suggestion = $service->calculateAndSyncSuggestionForProduct($this->product);

        $this->actingAs($this->pharmacist);

        // Controller authorization: Non-admin gets redirected with UNAUTHORIZED session error
        $response1 = $this->post(route('admin.procurement_suggestions.create_draft_pos'), [
            'suggestion_ids' => [$suggestion->id]
        ]);
        $response1->assertRedirect();
        $response1->assertSessionHas('error');

        // Service authorization: Throws exception for non-admin
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('UNAUTHORIZED ACCESS');
        $service->createDraftPOsFromSuggestions([$suggestion->id], $this->pharmacist);
    }
}
