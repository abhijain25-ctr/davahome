<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ShortbookHistory;
use App\Models\User;
use App\Services\ShortbookService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortbookTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@davahome.com',
            'phone' => '9876543210',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->product = Product::create([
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
    public function test_1_stock_above_threshold_is_not_shortbook()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 11,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);

        $active = ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->first();
        $this->assertNull($active);
    }

    /** @test */
    public function test_2_stock_equal_to_threshold_enters_shortbook()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 10,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);

        $active = ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->first();
        $this->assertNotNull($active);
        $this->assertEquals('LOW STOCK', $active->status);
    }

    /** @test */
    public function test_4_zero_stock_enters_shortbook_as_out_of_stock()
    {
        ShortbookService::recalculate($this->product->id);

        $active = ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->first();
        $this->assertNotNull($active);
        $this->assertEquals('OUT OF STOCK', $active->status);
    }

    /** @test */
    public function test_5_restock_above_threshold_auto_removes_from_shortbook()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 6,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);
        $this->assertEquals(1, ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->count());

        // Purchase +50
        $batch->increment('stock_qty', 50);
        ShortbookService::recalculate($this->product->id);

        $this->assertEquals(0, ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->count());
        $fulfilled = ShortbookHistory::where('product_id', $this->product->id)->whereNotNull('fulfilled_at')->first();
        $this->assertNotNull($fulfilled);
        $this->assertEquals(56, $fulfilled->stock_after_fulfillment);
    }

    /** @test */
    public function test_8_customized_threshold_evaluates_correctly()
    {
        $this->product->update(['shortbook_threshold' => 5]);

        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 6,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);
        $this->assertEquals(0, ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->count());
    }

    /** @test */
    public function test_10_no_duplicate_active_shortbook_records()
    {
        $batch = Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->addYear(),
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 8,
            'status' => 'active',
        ]);

        ShortbookService::recalculate($this->product->id);
        $batch->decrement('stock_qty', 1);
        ShortbookService::recalculate($this->product->id);
        $batch->decrement('stock_qty', 1);
        ShortbookService::recalculate($this->product->id);

        $this->assertEquals(1, ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->count());
    }

    /** @test */
    public function test_12_expired_stock_does_not_count_as_saleable()
    {
        Batch::create([
            'product_id' => $this->product->id,
            'batch_no' => 'B001',
            'expiry_date' => now()->subDay(), // Expired yesterday
            'purchase_rate' => 20,
            'mrp' => 30,
            'selling_price' => 27,
            'stock_qty' => 50,
            'status' => 'expired',
        ]);

        ShortbookService::recalculate($this->product->id);

        $active = ShortbookHistory::where('product_id', $this->product->id)->whereNull('fulfilled_at')->first();
        $this->assertNotNull($active);
        $this->assertEquals('OUT OF STOCK', $active->status);
    }
}
