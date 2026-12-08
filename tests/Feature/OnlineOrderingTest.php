<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerTag;
use App\Models\DeliveryOrder;
use App\Models\LocationStock;
use App\Models\OnlineCartItem;
use App\Models\OnlineOrder;
use App\Models\OnlineOrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class OnlineOrderingTest extends TestCase
{
    use DatabaseTransactions;

    protected OnlineOrderService $onlineOrderService;
    protected Outlet $outletA;
    protected Outlet $outletB;
    protected User $adminUser;
    protected User $pharmacistOutletA;
    protected User $pharmacistOutletB;
    protected Customer $customer;
    protected Product $otcProduct;
    protected Product $rxProduct;
    protected Batch $batchA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $this->onlineOrderService = app(OnlineOrderService::class);

        $uid = rand(1000, 9999);

        // Outlets
        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Online Store A {$uid}",
            'store_code' => "OUT-WEB-A-{$uid}",
            'address_line_1' => 'Main Market, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'gstin' => "08AAAAA{$uid}A1Z5",
            'dl_number' => "DL-WEB-{$uid}1",
            'mobile' => "98{$uid}55511",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->outletB = Outlet::create([
            'store_name' => "DavaHome Online Store B {$uid}",
            'store_code' => "OUT-WEB-B-{$uid}",
            'address_line_1' => 'Hiran Magri, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313002',
            'gstin' => "08BBBBB{$uid}B2Z8",
            'dl_number' => "DL-WEB-{$uid}2",
            'mobile' => "98{$uid}55522",
            'status' => 'Active',
            'store_type' => 'Franchise',
        ]);

        // Users
        $this->adminUser = User::create([
            'name' => 'Admin Order User',
            'username' => 'admin_ord_' . $uid,
            'email' => 'admin_ord_' . $uid . '@davahome.com',
            'phone' => '9991' . $uid,
            'password' => bcrypt('password'),
            'role' => 'admin',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletA = User::create([
            'name' => 'Pharm A Order User',
            'username' => 'pharm_ord_a_' . $uid,
            'email' => 'pharm_ord_a_' . $uid . '@davahome.com',
            'phone' => '9992' . $uid,
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletB = User::create([
            'name' => 'Pharm B Order User',
            'username' => 'pharm_ord_b_' . $uid,
            'email' => 'pharm_ord_b_' . $uid . '@davahome.com',
            'phone' => '9993' . $uid,
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletB->id,
            'status' => 'active',
        ]);

        // Customer & Group
        $group = CustomerGroup::create(['name' => 'VIP Online Group ' . $uid, 'code' => 'GRP-' . $uid, 'discount_percentage' => 5.00]);
        $this->customer = Customer::create([
            'name' => 'Online Shopper ' . $uid,
            'phone' => '9829' . rand(100000, 999999),
            'email' => 'shopper_' . $uid . '@example.com',
            'address' => '78 Lakeview Road, Udaipur',
            'group_id' => $group->id,
        ]);

        // Company
        $company = Company::create(['name' => 'DavaPharma Ltd ' . $uid, 'status' => 'active']);

        // Products
        $this->otcProduct = Product::create([
            'product_code' => 'OTC-' . $uid,
            'name' => 'Paracetamol 500mg OTC ' . $uid,
            'composition' => 'Paracetamol 500mg',
            'company_id' => $company->id,
            'hsn_code' => '30049099',
            'gst_rate' => 12.00,
            'selling_unit' => 'Strip',
            'status' => 'active',
            'is_online_visible' => true,
            'online_selling_price' => 40.00,
            'is_prescription_required' => false,
        ]);

        $this->rxProduct = Product::create([
            'product_code' => 'RX-' . $uid,
            'name' => 'Amoxicillin 500mg Rx ' . $uid,
            'composition' => 'Amoxicillin 500mg',
            'company_id' => $company->id,
            'hsn_code' => '30041010',
            'gst_rate' => 12.00,
            'selling_unit' => 'Strip',
            'status' => 'active',
            'is_online_visible' => true,
            'online_selling_price' => 120.00,
            'is_prescription_required' => true,
        ]);

        // Batches & LocationStock
        $this->batchA = Batch::create([
            'product_id' => $this->otcProduct->id,
            'batch_no' => 'BATCH-OTC-' . $uid,
            'mrp' => 50.00,
            'purchase_rate' => 30.00,
            'selling_price' => 40.00,
            'stock_qty' => 100,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        LocationStock::create([
            'batch_id' => $this->batchA->id,
            'outlet_id' => $this->outletA->id,
            'physical_qty' => 100,
            'reserved_qty' => 0,
        ]);
    }

    /** @test A. Product Catalogue Access */
    public function test_a_product_catalogue_access()
    {
        $response = $this->get(route('storefront.shop'));
        $response->assertStatus(200);
        $response->assertSee($this->otcProduct->name);

        $apiResponse = $this->get('/api/v1/customer/catalogue');
        $apiResponse->assertStatus(200);
        $apiResponse->assertJsonPath('success', true);
    }

    /** @test B. Product Search */
    public function test_b_product_search()
    {
        $response = $this->get(route('storefront.shop', ['search' => $this->otcProduct->name]));
        $response->assertStatus(200);
        $response->assertSee($this->otcProduct->product_code);
    }

    /** @test C. Product Detail */
    public function test_c_product_detail()
    {
        $response = $this->get(route('storefront.product', $this->otcProduct->id));
        $response->assertStatus(200);
        $response->assertSee($this->otcProduct->name);
    }

    /** @test D & E. Cart Creation and Quantity Validation */
    public function test_d_and_e_cart_creation_and_quantity_validation()
    {
        $item = $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 2);
        $this->assertEquals(2, $item->quantity);

        $summary = $this->onlineOrderService->getCartSummary($this->customer);
        $this->assertEquals(1, $summary['item_count']);
        $this->assertEquals(80.00, $summary['subtotal']);

        $this->expectException(InvalidArgumentException::class);
        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 0);
    }

    /** @test F, G, H. Price, Discount, GST Tampering Protection */
    public function test_f_g_h_server_authoritative_price_and_gst_calculation()
    {
        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 2);

        // Submit checkout data with fake tampered price
        $data = [
            'recipient_name' => 'John Doe',
            'phone' => '9829011111',
            'address_line' => '12 Park Street',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'HOME_DELIVERY',
            'payment_mode' => 'COD',
            'subtotal' => 1.00, // Tampered price
            'tax_amount' => 0.00,
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        // Verify server calculated correct subtotal (40.00 * 2 = 80.00) and tax (9.60)
        $this->assertEquals(80.00, $order->subtotal);
        $this->assertEquals(9.60, $order->tax_amount);
    }

    /** @test J & K. Stock Reservation and Release on Order Cancellation */
    public function test_j_and_k_stock_reservation_and_release_on_cancellation()
    {
        $locStock = LocationStock::where('batch_id', $this->batchA->id)->where('outlet_id', $this->outletA->id)->first();
        $this->assertEquals(0, $locStock->reserved_qty);

        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 5);

        $data = [
            'outlet_id' => $this->outletA->id,
            'recipient_name' => 'Alice Test',
            'phone' => '9829022222',
            'address_line' => 'Street 99',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'HOME_DELIVERY',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        // Assert soft reservation incremented reserved_qty
        $this->assertEquals(5, $locStock->fresh()->reserved_qty);

        // Cancel order
        $this->onlineOrderService->cancelOrder($order, 'Customer changed mind', $this->adminUser);

        // Assert soft reservation released
        $this->assertEquals(0, $locStock->fresh()->reserved_qty);
        $this->assertEquals(OnlineOrder::STATUS_CANCELLED, $order->fresh()->status);
    }

    /** @test R. Prescription-Required Medicine Protection */
    public function test_r_prescription_required_medicine_enters_pharmacist_review()
    {
        $this->onlineOrderService->addToCart($this->customer, $this->rxProduct, 1);

        $data = [
            'outlet_id' => $this->outletA->id,
            'recipient_name' => 'Patient Patient',
            'phone' => '9829033333',
            'address_line' => 'Hospital Road',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'HOME_DELIVERY',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        // Assert initial status is PHARMACIST_REVIEW
        $this->assertEquals(OnlineOrder::STATUS_PHARMACIST_REVIEW, $order->status);
        $this->assertNull($order->bill_id);
    }

    /** @test S, V, W, X. Order Confirmation, POS Bill Generation, Single Stock Movement */
    public function test_s_v_w_x_order_confirmation_pos_bill_generation_and_single_stock_movement()
    {
        $initialBatchStock = $this->batchA->stock_qty; // 100

        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 3);

        $data = [
            'outlet_id' => $this->outletA->id,
            'recipient_name' => 'Bob Verified',
            'phone' => '9829044444',
            'address_line' => 'Station Road',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'HOME_DELIVERY',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        // Pharmacist Approves Order & Generates POS Bill
        $bill = $this->onlineOrderService->approveAndCreatePOSBill($order, $this->pharmacistOutletA);

        $this->assertNotNull($bill);
        $this->assertEquals($order->id, $bill->fresh()->onlineOrder?->id);
        $this->assertEquals(OnlineOrder::STATUS_ORDER_CONFIRMED, $order->fresh()->status);

        // Assert single physical stock deduction (100 - 3 = 97)
        $this->assertEquals(97, $this->batchA->fresh()->stock_qty);

        // Assert DeliveryOrder was created
        $deliveryOrder = DeliveryOrder::where('bill_id', $bill->id)->first();
        $this->assertNotNull($deliveryOrder);
        $this->assertEquals('HOME_DELIVERY', $deliveryOrder->fulfillment_type);
    }

    /** @test O. Pickup Flow Integration */
    public function test_o_pickup_flow_integration()
    {
        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 1);

        $data = [
            'outlet_id' => $this->outletA->id,
            'recipient_name' => 'Charlie Pickup',
            'phone' => '9829055555',
            'address_line' => 'In-Store Pickup',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'PICKUP',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);
        $this->assertEquals('PICKUP', $order->fulfillment_type);

        $bill = $this->onlineOrderService->approveAndCreatePOSBill($order, $this->pharmacistOutletA);

        $deliveryOrder = DeliveryOrder::where('bill_id', $bill->id)->first();
        $this->assertEquals('PICKUP', $deliveryOrder->fulfillment_type);
        $this->assertEquals(DeliveryOrder::STATUS_READY_FOR_PICKUP, $deliveryOrder->status);
    }

    /** @test Y. Multi-Outlet Security Enforcement */
    public function test_y_multi_outlet_security_isolation()
    {
        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 1);

        $data = [
            'outlet_id' => $this->outletB->id, // Outlet B
            'recipient_name' => 'Dave Cross',
            'phone' => '9829066666',
            'address_line' => 'Territory B',
            'city' => 'Udaipur',
            'pincode' => '313002',
            'fulfillment_type' => 'HOME_DELIVERY',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        // Pharmacist from Outlet A attempting cross-outlet approval for Outlet B order
        $response = $this->actingAs($this->pharmacistOutletA, 'admin')
            ->postJson(route('admin.orders.approve', $order->id));

        $response->assertStatus(403);
    }

    /** @test AD, AE. API Authentication and Endpoints */
    public function test_ad_ae_customer_api_endpoints()
    {
        $response = $this->getJson('/api/v1/customer/catalogue');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $cartResponse = $this->getJson('/api/v1/customer/cart');
        $cartResponse->assertStatus(200);
        $cartResponse->assertJsonPath('success', true);
    }

    /** @test AH. Audit Logging */
    public function test_ah_audit_logging_for_online_order()
    {
        $this->onlineOrderService->addToCart($this->customer, $this->otcProduct, 1);

        $data = [
            'outlet_id' => $this->outletA->id,
            'recipient_name' => 'Audit Test',
            'phone' => '9829077777',
            'address_line' => 'Audit Line',
            'city' => 'Udaipur',
            'pincode' => '313001',
            'fulfillment_type' => 'HOME_DELIVERY',
        ];

        $order = $this->onlineOrderService->createOnlineOrder($this->customer, $data);

        $log = ActivityLog::where('module', 'Online Ordering')->where('action', 'CREATE_ONLINE_ORDER')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString($order->order_number, $log->description);
    }
}
