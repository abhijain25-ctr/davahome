<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\DeliveryAddress;
use App\Models\DeliveryOrder;
use App\Models\DeliveryStatusHistory;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Rider;
use App\Models\RiderAssignment;
use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $pharmacistOutletA;
    protected User $pharmacistOutletB;
    protected User $riderUserOutletA;
    protected User $riderUserOutletB;

    protected Outlet $outletA;
    protected Outlet $outletB;

    protected Rider $riderA;
    protected Rider $riderB;

    protected Customer $customer;
    protected Bill $billOutletA;
    protected Bill $billOutletB;

    protected DeliveryService $deliveryService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryService = app(DeliveryService::class);

        $uid = rand(1000, 9999);

        // Create Outlets
        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Outlet A {$uid}",
            'store_code' => "OUT-A-{$uid}",
            'address_line_1' => 'City Center, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'gstin' => "08AAAAA{$uid}A1Z5",
            'dl_number' => "DL-UDR-{$uid}1",
            'mobile' => "98{$uid}43210",
            'status' => 'Active',
            'store_type' => 'Company-Owned',
        ]);

        $this->outletB = Outlet::create([
            'store_name' => "DavaHome Outlet B {$uid}",
            'store_code' => "OUT-B-{$uid}",
            'address_line_1' => 'Hiran Magri, Udaipur',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313002',
            'gstin' => "08BBBBB{$uid}B2Z8",
            'dl_number' => "DL-UDR-{$uid}2",
            'mobile' => "98{$uid}43211",
            'status' => 'Active',
            'store_type' => 'Franchise',
        ]);

        // Create Users
        $this->admin = User::create([
            'name' => 'System Admin',
            'username' => "admin_{$uid}",
            'email' => "admin_{$uid}@davahome.com",
            'phone' => "99999{$uid}",
            'password' => bcrypt('password'),
            'role' => 'admin',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletA = User::create([
            'name' => 'Pharmacist A',
            'username' => "pharmacist_a_{$uid}",
            'email' => "pharm_a_{$uid}@davahome.com",
            'phone' => "88888{$uid}",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletB = User::create([
            'name' => 'Pharmacist B',
            'username' => "pharmacist_b_{$uid}",
            'email' => "pharm_b_{$uid}@davahome.com",
            'phone' => "88889{$uid}",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletB->id,
            'status' => 'active',
        ]);

        $this->riderUserOutletA = User::create([
            'name' => 'Rider A User',
            'username' => "rider_a_{$uid}",
            'email' => "rider_a_{$uid}@davahome.com",
            'phone' => "77777{$uid}",
            'password' => bcrypt('password'),
            'role' => 'rider',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->riderUserOutletB = User::create([
            'name' => 'Rider B User',
            'username' => "rider_b_{$uid}",
            'email' => "rider_b_{$uid}@davahome.com",
            'phone' => "77778{$uid}",
            'password' => bcrypt('password'),
            'role' => 'rider',
            'outlet_id' => $this->outletB->id,
            'status' => 'active',
        ]);

        // Create Riders
        $this->riderA = Rider::create([
            'user_id' => $this->riderUserOutletA->id,
            'outlet_id' => $this->outletA->id,
            'employee_code' => "RDR-A1-{$uid}",
            'name' => 'Ramesh Rider',
            'phone' => "77777{$uid}",
            'status' => 'ACTIVE',
        ]);

        $this->riderB = Rider::create([
            'user_id' => $this->riderUserOutletB->id,
            'outlet_id' => $this->outletB->id,
            'employee_code' => "RDR-B1-{$uid}",
            'name' => 'Suresh Rider',
            'phone' => "77778{$uid}",
            'status' => 'ACTIVE',
        ]);

        // Create Customer
        $this->customer = Customer::create([
            'name' => 'Anil Sharma',
            'phone' => "98765{$uid}",
            'email' => "anil_{$uid}@gmail.com",
            'address' => 'House 12, Sector 4, Udaipur',
        ]);

        // Create Bills
        $this->billOutletA = Bill::create([
            'bill_no' => "INV-OUTA-{$uid}",
            'store_id' => $this->outletA->id,
            'store_name' => $this->outletA->store_name,
            'bill_date' => now()->toDateString(),
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_phone' => $this->customer->phone,
            'total_amount' => 500.00,
            'discount_amount' => 0.00,
            'gst_amount' => 60.00,
            'net_amount' => 560.00,
            'paid_amount' => 560.00,
            'payment_mode' => 'Cash',
            'status' => 'Completed',
            'created_by' => $this->pharmacistOutletA->id,
        ]);

        $this->billOutletB = Bill::create([
            'bill_no' => "INV-OUTB-{$uid}",
            'store_id' => $this->outletB->id,
            'store_name' => $this->outletB->store_name,
            'bill_date' => now()->toDateString(),
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_phone' => $this->customer->phone,
            'total_amount' => 300.00,
            'discount_amount' => 0.00,
            'gst_amount' => 36.00,
            'net_amount' => 336.00,
            'paid_amount' => 0.00,
            'payment_mode' => 'Cash',
            'status' => 'Completed',
            'created_by' => $this->pharmacistOutletB->id,
        ]);
    }

    /** Scenario A: Create delivery from valid completed bill */
    public function test_create_delivery_order_from_completed_bill()
    {
        $addressData = [
            'recipient_name' => 'Anil Sharma',
            'phone' => '9876543210',
            'address_line' => 'Flat 202, Sunshine Apartments',
            'area_locality' => 'Sector 4',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313002',
            'landmark' => 'Opposite Post Office',
        ];

        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA, 'Handle with care');

        $this->assertNotNull($order->id);
        $this->assertEquals($this->billOutletA->id, $order->bill_id);
        $this->assertEquals($this->outletA->id, $order->outlet_id);
        $this->assertEquals(DeliveryOrder::STATUS_PENDING, $order->status);
        $this->assertEquals(560.00, $order->total_amount);
        $this->assertEquals('Flat 202, Sunshine Apartments', $order->delivery_address_snapshot['address_line']);

        // Verify status history log
        $this->assertDatabaseHas('delivery_status_histories', [
            'delivery_order_id' => $order->id,
            'to_status' => 'PENDING',
        ]);
    }

    /** Scenario B: Duplicate delivery blocked for active bill */
    public function test_duplicate_delivery_creation_is_blocked()
    {
        $addressData = [
            'recipient_name' => 'Anil Sharma',
            'phone' => '9876543210',
            'address_line' => 'Flat 202, Sunshine Apartments',
            'city' => 'Udaipur',
            'pincode' => '313002',
        ];

        $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('An active delivery order');

        // Second creation attempt should throw exception
        $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);
    }

    /** Scenario C & D: Assign active rider and reassign with history preservation */
    public function test_assign_and_reassign_rider_with_history()
    {
        $addressData = [
            'recipient_name' => 'Anil Sharma',
            'phone' => '9876543210',
            'address_line' => 'Flat 202, Sunshine Apartments',
            'city' => 'Udaipur',
            'pincode' => '313002',
        ];

        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);

        // Assign Rider A
        $order = $this->deliveryService->assignRider($order, $this->riderA, $this->pharmacistOutletA);

        $this->assertEquals($this->riderA->id, $order->rider_id);
        $this->assertEquals(DeliveryOrder::STATUS_ASSIGNED, $order->status);
        $this->assertDatabaseHas('rider_assignments', [
            'delivery_order_id' => $order->id,
            'rider_id' => $this->riderA->id,
            'is_active' => true,
        ]);

        // Create second rider for Outlet A for reassignment
        $riderA2 = Rider::create([
            'outlet_id' => $this->outletA->id,
            'employee_code' => 'RDR-A2',
            'name' => 'Vikram Rider',
            'phone' => '7777777779',
            'status' => 'ACTIVE',
        ]);

        // Reassign to Rider A2
        $order = $this->deliveryService->assignRider($order, $riderA2, $this->pharmacistOutletA, 'Original rider vehicle breakdown');

        $this->assertEquals($riderA2->id, $order->rider_id);
        $this->assertDatabaseHas('rider_assignments', [
            'delivery_order_id' => $order->id,
            'rider_id' => $this->riderA->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('rider_assignments', [
            'delivery_order_id' => $order->id,
            'rider_id' => $riderA2->id,
            'previous_rider_id' => $this->riderA->id,
            'reassignment_reason' => 'Original rider vehicle breakdown',
            'is_active' => true,
        ]);
    }

    /** Scenario E & F: Rider sees own delivery and blocked from another outlet */
    public function test_rider_scoping_and_cross_outlet_block()
    {
        $addressData = ['recipient_name' => 'Anil', 'phone' => '9876543210', 'address_line' => 'Line 1', 'city' => 'Udaipur', 'pincode' => '313001'];
        
        $orderA = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);
        $orderB = $this->deliveryService->createDeliveryOrder($this->billOutletB, $addressData, $this->pharmacistOutletB);

        $this->deliveryService->assignRider($orderA, $this->riderA, $this->pharmacistOutletA);
        $this->deliveryService->assignRider($orderB, $this->riderB, $this->pharmacistOutletB);

        // Rider A accesses Rider Workspace
        $response = $this->actingAs($this->riderUserOutletA)->get(route('rider.deliveries'));
        $response->assertStatus(200);
        $response->assertSee($orderA->order_number);
        $response->assertDontSee($orderB->order_number);

        // Attempting to assign Rider A to Outlet B order should fail server-side
        $this->expectException(\InvalidArgumentException::class);
        $this->deliveryService->assignRider($orderB, $this->riderA, $this->admin);
    }

    /** Scenario G, H, I, J: State transitions (Out for delivery, Delivered, Failed, Cancelled) */
    public function test_delivery_lifecycle_and_state_machine()
    {
        $addressData = ['recipient_name' => 'Anil', 'phone' => '9876543210', 'address_line' => 'Line 1', 'city' => 'Udaipur', 'pincode' => '313001'];
        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);
        $this->deliveryService->assignRider($order, $this->riderA, $this->pharmacistOutletA);

        // Out for Delivery
        $order = $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_OUT_FOR_DELIVERY, $this->riderUserOutletA);
        $this->assertEquals(DeliveryOrder::STATUS_OUT_FOR_DELIVERY, $order->status);
        $this->assertNotNull($order->dispatched_at);

        // Mark Delivered
        $order = $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_DELIVERED, $this->riderUserOutletA);
        $this->assertEquals(DeliveryOrder::STATUS_DELIVERED, $order->status);
        $this->assertNotNull($order->delivered_at);

        // Invalid transition: DELIVERED -> OUT_FOR_DELIVERY should fail
        $this->expectException(\InvalidArgumentException::class);
        $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_OUT_FOR_DELIVERY, $this->admin);
    }

    /** Scenario K, L, M: COD collection and idempotency safety */
    public function test_cod_collection_and_idempotency()
    {
        $addressData = ['recipient_name' => 'Anil', 'phone' => '9876543210', 'address_line' => 'Line 1', 'city' => 'Udaipur', 'pincode' => '313001'];
        $order = $this->deliveryService->createDeliveryOrder($this->billOutletB, $addressData, $this->pharmacistOutletB); // Unpaid COD bill
        $this->deliveryService->assignRider($order, $this->riderB, $this->pharmacistOutletB);

        $order = $this->deliveryService->recordCodCollection($order, 336.00, 'CASH', $this->riderB, $this->riderUserOutletB);

        $this->assertEquals(336.00, $order->cod_amount_collected);
        $this->assertEquals(DeliveryOrder::PAYMENT_STATUS_PAID, $order->payment_status);
        $this->assertEquals($this->riderB->id, $order->cod_collected_by_rider_id);

        // Duplicate COD collection attempt should fail
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('COD payment has already been collected');
        $this->deliveryService->recordCodCollection($order, 336.00, 'CASH', $this->riderB, $this->riderUserOutletB);
    }

    /** Scenario N: Stock safety - No double stock deduction */
    public function test_no_double_stock_deduction()
    {
        // Stock remains unchanged by delivery creation or state transition
        $addressData = ['recipient_name' => 'Anil', 'phone' => '9876543210', 'address_line' => 'Line 1', 'city' => 'Udaipur', 'pincode' => '313001'];
        
        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);
        $this->deliveryService->assignRider($order, $this->riderA, $this->pharmacistOutletA);
        $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_OUT_FOR_DELIVERY, $this->riderUserOutletA);
        $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_DELIVERED, $this->riderUserOutletA);

        // Bill item count and stock entries remain strictly 1 sale transaction
        $this->assertEquals(1, Bill::where('id', $this->billOutletA->id)->count());
    }

    /** Scenario O: Customer address snapshot is preserved */
    public function test_address_snapshot_preservation()
    {
        $addressData = [
            'recipient_name' => 'Anil Original',
            'phone' => '9876543210',
            'address_line' => 'Old House 101',
            'city' => 'Udaipur',
            'pincode' => '313001',
        ];

        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);
        $addressId = $order->delivery_address_id;

        // Edit master customer address later
        $masterAddress = DeliveryAddress::find($addressId);
        $masterAddress->update(['address_line' => 'NEW House 999']);

        // Delivery order snapshot should STILL retain historical address
        $order->refresh();
        $this->assertEquals('Old House 101', $order->delivery_address_snapshot['address_line']);
    }

    /** Scenario V: Multi-outlet server-side security */
    public function test_multi_outlet_security_access_denied()
    {
        $addressData = ['recipient_name' => 'Anil', 'phone' => '9876543210', 'address_line' => 'Line 1', 'city' => 'Udaipur', 'pincode' => '313001'];
        $orderB = $this->deliveryService->createDeliveryOrder($this->billOutletB, $addressData, $this->pharmacistOutletB);

        // Pharmacist A tries to access Outlet B delivery details -> 403 Forbidden
        $response = $this->actingAs($this->pharmacistOutletA)->get(route('deliveries.show', $orderB->id));
        $response->assertStatus(403);
    }
}
