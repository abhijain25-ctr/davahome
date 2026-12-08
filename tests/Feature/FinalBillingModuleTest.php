<?php

namespace Tests\Feature;

use App\Http\Controllers\BillingController;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalBillingModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pharmacist;
    protected Product $dolo;
    protected Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'System Admin',
            'username' => 'admin',
            'email' => 'admin@davahome.com',
            'phone' => '9876543210',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->pharmacist = User::create([
            'name' => 'Lead Pharmacist',
            'username' => 'pharmacist',
            'email' => 'pharmacist@davahome.com',
            'phone' => '9876543211',
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
        ]);

        $this->dolo = Product::create([
            'name' => 'Dolo 650 Tablet',
            'composition' => 'Paracetamol 650mg',
            'unit' => 'Strip',
            'pack_size' => '1x15',
            'selling_unit' => 'Strip',
            'units_per_pack' => 15,
            'shortbook_threshold' => 10,
            'min_stock_level' => 10,
            'status' => 'active',
        ]);

        $this->doctor = Doctor::create([
            'name' => 'Dr. A. K. Sharma',
            'qualification' => 'MBBS, MD',
            'phone' => '9876598765',
            'status' => 'active',
        ]);
    }

    /** @test */
    public function test_1_and_4_invoice_number_visible_and_readonly_on_billing_page()
    {
        $this->actingAs($this->pharmacist);
        $response = $this->get('/billing');
        $response->assertStatus(200);
        $response->assertSee('name="bill_no"', false);
        $response->assertSee('readonly', false);
        $response->assertSee('INV-2026-');
    }

    /** @test */
    public function test_5_and_6_save_draft_retains_assigned_invoice_number()
    {
        $batch = Batch::create([
            'product_id' => $this->dolo->id,
            'batch_no' => 'B888',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 34,
            'selling_price' => 30,
            'stock_qty' => 100,
            'status' => 'active',
        ]);

        $this->actingAs($this->pharmacist);

        $nextNo = BillingController::generateNextBillNumber();

        $this->post('/billing', [
            'bill_no' => $nextNo,
            'customer_name' => 'Draft Patient',
            'customer_phone' => '9876543210',
            'doctor_name' => 'Dr. A. K. Sharma',
            'payment_mode' => 'Cash',
            'status' => 'Saved',
            'items' => [['batch_id' => $batch->id, 'quantity' => 15]],
        ]);

        $draftBill = Bill::where('customer_phone', '9876543210')->first();
        $this->assertEquals($nextNo, $draftBill->bill_no);

        // Reopening saved draft retains exact same invoice number
        $reopen = $this->get('/billing?load=' . $draftBill->id);
        $reopen->assertSee($nextNo);
    }

    /** @test */
    public function test_10_duplicate_completed_bill_generates_new_invoice_number()
    {
        $batch = Batch::create([
            'product_id' => $this->dolo->id,
            'batch_no' => 'B889',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 34,
            'selling_price' => 30,
            'stock_qty' => 100,
            'status' => 'active',
        ]);

        $this->actingAs($this->pharmacist);

        $this->post('/billing', [
            'bill_no' => 'INV-2026-000100',
            'customer_name' => 'Completed Patient',
            'customer_phone' => '9876543210',
            'doctor_name' => 'Dr. A. K. Sharma',
            'payment_mode' => 'Cash',
            'status' => 'Completed',
            'items' => [['batch_id' => $batch->id, 'quantity' => 15]],
        ]);

        $originalBill = Bill::first();
        $this->assertEquals('INV-2026-000100', $originalBill->bill_no);

        // Duplicating completed bill MUST generate a NEW invoice number
        $response = $this->get('/billing?duplicate=' . $originalBill->id);
        $response->assertStatus(200);
        $response->assertDontSee('value="INV-2026-000100"', false);
    }
}
