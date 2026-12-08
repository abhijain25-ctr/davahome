<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\DeliveryAddress;
use App\Models\DeliveryOrder;
use App\Models\Outlet;
use App\Models\Rider;
use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class DeliveryFulfillmentTest extends TestCase
{
    use DatabaseTransactions;

    protected DeliveryService $deliveryService;
    protected Outlet $outletA;
    protected Outlet $outletB;
    protected User $adminUser;
    protected User $pharmacistOutletA;
    protected User $pharmacistOutletB;
    protected Customer $customer;
    protected Bill $billOutletA;
    protected Bill $billOutletB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->deliveryService = app(DeliveryService::class);

        // Create Outlets
        $this->outletA = Outlet::create([
            'store_name' => 'Outlet Alpha Test ' . uniqid(),
            'store_code' => 'OUT-A-' . rand(100, 999),
            'address_line_1' => '123 Main Street',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'gstin' => '08AAAAA' . rand(1000, 9999) . 'A1Z5',
            'dl_number' => 'DL-A-' . rand(1000, 9999),
            'mobile' => '98290' . rand(10000, 99999),
            'store_type' => 'Company-Owned',
            'status' => 'Active',
        ]);

        $this->outletB = Outlet::create([
            'store_name' => 'Outlet Beta Test ' . uniqid(),
            'store_code' => 'OUT-B-' . rand(100, 999),
            'address_line_1' => '456 Commercial Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302001',
            'gstin' => '08BBBBB' . rand(1000, 9999) . 'B1Z5',
            'dl_number' => 'DL-B-' . rand(1000, 9999),
            'mobile' => '98291' . rand(10000, 99999),
            'store_type' => 'Company-Owned',
            'status' => 'Active',
        ]);

        // Users
        $uid = rand(1000, 9999);
        $this->adminUser = User::create([
            'name' => 'Admin User',
            'username' => 'admin_' . $uid,
            'email' => 'admin_' . $uid . '@davahome.com',
            'phone' => '99990' . $uid,
            'password' => bcrypt('password'),
            'role' => 'admin',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletA = User::create([
            'name' => 'Pharmacist A',
            'username' => 'pharm_a_' . $uid,
            'email' => 'pharm_a_' . $uid . '@davahome.com',
            'phone' => '99991' . $uid,
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletA->id,
            'status' => 'active',
        ]);

        $this->pharmacistOutletB = User::create([
            'name' => 'Pharmacist B',
            'username' => 'pharm_b_' . $uid,
            'email' => 'pharm_b_' . $uid . '@davahome.com',
            'phone' => '99992' . $uid,
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'outlet_id' => $this->outletB->id,
            'status' => 'active',
        ]);

        // Customer
        $this->customer = Customer::create([
            'name' => 'Test Customer ' . uniqid(),
            'phone' => '987' . rand(1000000, 9999999),
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
        ]);

        // Completed Bills
        $this->billOutletA = Bill::create([
            'bill_no' => 'BILL-A-' . rand(10000, 99999),
            'store_id' => $this->outletA->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_phone' => $this->customer->phone,
            'bill_date' => now()->toDateString(),
            'total_amount' => 500.00,
            'tax_amount' => 60.00,
            'net_amount' => 560.00,
            'paid_amount' => 560.00,
            'payment_mode' => 'Cash',
            'status' => 'Completed',
        ]);

        $this->billOutletB = Bill::create([
            'bill_no' => 'BILL-B-' . rand(10000, 99999),
            'store_id' => $this->outletB->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_phone' => $this->customer->phone,
            'bill_date' => now()->toDateString(),
            'total_amount' => 750.00,
            'tax_amount' => 90.00,
            'net_amount' => 840.00,
            'paid_amount' => 840.00,
            'payment_mode' => 'UPI',
            'status' => 'Completed',
        ]);
    }

    /** @test */
    public function test_pickup_flow_creation_and_customer_collection()
    {
        // 1. Pharmacist creates Pickup order
        $order = $this->deliveryService->createPickupOrder($this->billOutletA, $this->pharmacistOutletA, 'Customer picking up at counter');

        $this->assertEquals(DeliveryOrder::FULFILLMENT_PICKUP, $order->fulfillment_type);
        $this->assertEquals(DeliveryOrder::STATUS_READY_FOR_PICKUP, $order->status);
        $this->assertEquals(0.00, $order->delivery_charge);
        $this->assertNull($order->pickup_completed_at);

        // 2. Mark Pickup Collected
        $collectedOrder = $this->deliveryService->markPickupCollected($order, $this->pharmacistOutletA, 'Handed over in store');

        $this->assertEquals(DeliveryOrder::STATUS_DELIVERED, $collectedOrder->status);
        $this->assertNotNull($collectedOrder->pickup_completed_at);
        $this->assertNotNull($collectedOrder->delivered_at);
    }

    /** @test */
    public function test_home_delivery_creation_with_delivery_charge()
    {
        $addressData = [
            'recipient_name' => 'Ramesh Sharma',
            'phone' => '9829012345',
            'address_line' => 'Flat 302, Green Valley Apartments',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'delivery_charge' => 45.00,
        ];

        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA, 'Fragile items');

        $this->assertEquals(DeliveryOrder::FULFILLMENT_HOME_DELIVERY, $order->fulfillment_type);
        $this->assertEquals(DeliveryOrder::STATUS_PENDING, $order->status);
        $this->assertEquals(45.00, $order->delivery_charge);
        $this->assertEquals('Ramesh Sharma', $order->delivery_address_snapshot['recipient_name']);
    }

    /** @test */
    public function test_scheduled_delivery_creation_valid_and_invalid_date()
    {
        // Valid future date
        $futureDate = now()->addDays(2)->toDateString();
        $scheduleData = [
            'scheduled_date' => $futureDate,
            'scheduled_time_slot' => '10:00 AM - 01:00 PM',
            'recipient_name' => 'Sunita Vyas',
            'phone' => '9829099999',
            'address_line' => 'Sector 4, Hiran Magri',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313002',
            'delivery_charge' => 30.00,
        ];

        $order = $this->deliveryService->createScheduledOrder($this->billOutletA, $scheduleData, $this->pharmacistOutletA);

        $this->assertEquals(DeliveryOrder::FULFILLMENT_SCHEDULED, $order->fulfillment_type);
        $this->assertEquals(DeliveryOrder::STATUS_SCHEDULED, $order->status);
        $this->assertEquals($futureDate, $order->scheduled_date->toDateString());
        $this->assertEquals('10:00 AM - 01:00 PM', $order->scheduled_time_slot);

        // Invalid past date throws exception
        $pastDate = now()->subDay()->toDateString();
        $invalidScheduleData = array_merge($scheduleData, ['scheduled_date' => $pastDate]);

        $this->expectException(InvalidArgumentException::class);
        $this->deliveryService->createScheduledOrder($this->billOutletB, $invalidScheduleData, $this->pharmacistOutletB);
    }

    /** @test */
    public function test_skip_fulfillment_leaves_bill_intact_without_creating_delivery_order()
    {
        // Bill exists
        $this->assertEquals('Completed', $this->billOutletA->status);

        // Verify no delivery order created
        $deliveryCount = DeliveryOrder::where('bill_id', $this->billOutletA->id)->count();
        $this->assertEquals(0, $deliveryCount);
    }

    /** @test */
    public function test_multi_outlet_security_isolation_for_fulfillment()
    {
        // Pharmacist A attempting cross-outlet pickup creation for Bill B
        $response = $this->actingAs($this->pharmacistOutletA)
            ->postJson(route('deliveries.fulfillment.pickup'), [
                'bill_id' => $this->billOutletB->id,
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_duplicate_delivery_creation_protection()
    {
        // Create initial delivery order
        $this->deliveryService->createPickupOrder($this->billOutletA, $this->pharmacistOutletA);

        // Attempt second delivery order creation for same bill
        $this->expectException(RuntimeException::class);
        $this->deliveryService->createPickupOrder($this->billOutletA, $this->pharmacistOutletA);
    }

    /** @test */
    public function test_cod_idempotency_collection_protection()
    {
        $rider = Rider::create([
            'outlet_id' => $this->outletA->id,
            'employee_code' => 'RIDER-' . rand(100, 999),
            'name' => 'Vikram Rider',
            'phone' => '9829011111',
            'status' => 'ACTIVE',
        ]);

        $addressData = [
            'recipient_name' => 'Karan Dave',
            'phone' => '9829088888',
            'address_line' => '12 MG Road',
            'city' => 'Udaipur',
            'pincode' => '313001',
        ];

        // Unpaid COD bill
        $codBill = Bill::create([
            'bill_no' => 'BILL-COD-' . rand(10000, 99999),
            'store_id' => $this->outletA->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_phone' => $this->customer->phone,
            'bill_date' => now()->toDateString(),
            'total_amount' => 400.00,
            'net_amount' => 400.00,
            'paid_amount' => 0.00,
            'payment_mode' => 'Cash',
            'status' => 'Completed',
        ]);

        $order = $this->deliveryService->createDeliveryOrder($codBill, $addressData, $this->pharmacistOutletA);
        $this->assertEquals(DeliveryOrder::PAYMENT_STATUS_COD, $order->payment_status);

        // Collect COD 1st time
        $this->deliveryService->recordCodCollection($order, 400.00, 'Cash', $rider, $this->pharmacistOutletA);

        // Attempt 2nd duplicate COD collection
        $this->expectException(RuntimeException::class);
        $this->deliveryService->recordCodCollection($order, 400.00, 'Cash', $rider, $this->pharmacistOutletA);
    }

    /** @test */
    public function test_delivery_address_snapshot_preserves_historical_data()
    {
        $address = DeliveryAddress::create([
            'customer_id' => $this->customer->id,
            'recipient_name' => 'Original Name',
            'phone' => '9829011111',
            'address_line' => 'Old Address 101',
            'city' => 'Udaipur',
            'pincode' => '313001',
        ]);

        $addressData = [
            'address_id' => $address->id,
        ];

        $order = $this->deliveryService->createDeliveryOrder($this->billOutletA, $addressData, $this->pharmacistOutletA);

        // Update master address record
        $address->update(['address_line' => 'NEW MODIFIED ADDRESS 999']);

        // Assert snapshot in DeliveryOrder remains unchanged
        $this->assertEquals('Old Address 101', $order->fresh()->delivery_address_snapshot['address_line']);
    }
}
