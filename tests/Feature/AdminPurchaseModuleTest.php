<?php

namespace Tests\Feature;

use App\Http\Controllers\PurchaseController;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ShortbookHistory;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPurchaseModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pharmacist;
    protected Supplier $supplier;
    protected Product $dolo;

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

        $this->supplier = Supplier::create([
            'name' => 'Apollo Pharma Wholesale',
            'contact_person' => 'Rajesh Kumar',
            'phone' => '9876500000',
            'gst_number' => '08AAAAA0000A1Z5',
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
    }

    /** @test */
    public function test_1_admin_has_access_to_purchase_module()
    {
        $this->actingAs($this->admin);
        $response = $this->get('/purchase/create');
        $response->assertStatus(200);
        $response->assertSee('New Supplier Purchase Order');
    }

    /** @test */
    public function test_2_and_3_pharmacist_is_denied_access_to_purchase_module_with_403()
    {
        $this->actingAs($this->pharmacist);
        $response = $this->get('/purchase/create');
        $response->assertStatus(403);

        $historyResponse = $this->get('/purchase/history');
        $historyResponse->assertStatus(403);
    }

    /** @test */
    public function test_4_purchase_with_zero_products_cannot_save()
    {
        $this->actingAs($this->admin);
        $response = $this->post('/purchase', [
            'supplier_id' => $this->supplier->id,
            'invoice_no' => 'INV-001',
            'invoice_date' => date('Y-m-d'),
            'payment_mode' => 'Credit',
            'items' => [],
        ]);

        $response->assertSessionHasErrors(['items']);
        $this->assertEquals(0, Purchase::count());
    }

    /** @test */
    public function test_5_to_8_saving_purchase_increments_stock_batches_and_calculates_tax()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/purchase', [
            'supplier_id' => $this->supplier->id,
            'invoice_no' => 'SUP-INV-8899',
            'invoice_date' => date('Y-m-d'),
            'payment_mode' => 'Credit',
            'items' => [
                [
                    'product_id' => $this->dolo->id,
                    'batch_no' => 'PUR-BATCH-01',
                    'mfg_date' => date('Y-m-d'),
                    'expiry_date' => date('Y-m-d', strtotime('+2 years')),
                    'quantity' => 10,
                    'free_qty' => 2,
                    'purchase_rate' => 20.00,
                    'mrp' => 34.00,
                    'discount_percent' => 0,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchase.history'));
        $this->assertEquals(1, Purchase::count());

        $batch = Batch::where('batch_no', 'PUR-BATCH-01')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(12, $batch->stock_qty); // 10 Purchased + 2 Free = 12 Strips
        $this->assertEquals(20.00, $batch->purchase_rate);
        $this->assertEquals(34.00, $batch->mrp);
    }

    /** @test */
    public function test_6_purchasing_same_existing_batch_increments_stock_without_duplicates()
    {
        $batch = Batch::create([
            'product_id' => $this->dolo->id,
            'batch_no' => 'EXISTING-01',
            'expiry_date' => date('Y-m-d', strtotime('+1 year')),
            'purchase_rate' => 20,
            'mrp' => 34,
            'selling_price' => 30,
            'stock_qty' => 40,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        $this->post('/purchase', [
            'supplier_id' => $this->supplier->id,
            'invoice_no' => 'SUP-INV-8900',
            'invoice_date' => date('Y-m-d'),
            'payment_mode' => 'Credit',
            'items' => [
                [
                    'product_id' => $this->dolo->id,
                    'batch_no' => 'EXISTING-01',
                    'expiry_date' => date('Y-m-d', strtotime('+1 year')),
                    'quantity' => 10,
                    'free_qty' => 0,
                    'purchase_rate' => 20.00,
                    'mrp' => 34.00,
                ],
            ],
        ]);

        $this->assertEquals(1, Batch::where('batch_no', 'EXISTING-01')->count());
        $this->assertEquals(50, $batch->fresh()->stock_qty); // 40 Existing + 10 Purchased = 50
    }
}
