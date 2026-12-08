<?php

namespace Tests\Feature;

use App\Models\AdminReturn;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\BillReturn;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\OutletCashTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\TallyExportBatch;
use App\Models\TallyLedgerMapping;
use App\Models\User;
use App\Services\TallyExportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TallyXmlExportTest extends TestCase
{
    use DatabaseTransactions;

    protected Outlet $outletA;
    protected Outlet $outletB;
    protected User $adminUser;
    protected User $pharmacistUser;
    protected Customer $customer;
    protected Supplier $supplier;
    protected Product $product;
    protected TallyExportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\App\Http\Middleware\CheckInactivityTimeoutMiddleware::class);

        $uid = rand(1000, 9999);

        // Company
        Company::firstOrCreate(['id' => 1], [
            'name' => 'DavaHome Central Healthcare',
            'legal_name' => 'DavaHome Retail Pvt Ltd',
            'gstin' => '08AAACD1234E1Z5',
        ]);

        // Admin & Pharmacist
        $this->adminUser = User::create([
            'username' => "admin_tally_{$uid}",
            'name' => "Admin User {$uid}",
            'email' => "admin.tally.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->pharmacistUser = User::create([
            'username' => "pharmacist_tally_{$uid}",
            'name' => "Pharmacist User {$uid}",
            'email' => "pharmacist.tally.{$uid}@davahome.com",
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
        ]);

        // Outlets
        $this->outletA = Outlet::create([
            'store_name' => "DavaHome Store Alpha {$uid}",
            'store_code' => "OUT-TL-A-{$uid}",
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
            'store_code' => "OUT-TL-B-{$uid}",
            'address_line_1' => 'City Center',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'pincode' => '313001',
            'gstin' => "08AAACD{$uid}B1Z2",
            'mobile' => "98{$uid}5522",
            'status' => 'Active',
            'store_type' => 'Franchise-Owned',
        ]);

        // Customer & Supplier
        $this->customer = Customer::create([
            'name' => "Rajesh Sharma {$uid}",
            'phone' => "98{$uid}11223",
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
        ]);

        $this->supplier = Supplier::create([
            'name' => "Apex Pharma Distributors {$uid}",
            'phone' => "97{$uid}99887",
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'gstin' => "08SUPPL{$uid}Z1",
        ]);

        // Product
        $this->product = Product::create([
            'name' => "Paracetamol 650mg {$uid}",
            'product_code' => "PROD-TL-{$uid}",
            'hsn_code' => '30049099',
            'gst_percent' => 18,
            'mrp' => 100.00,
            'purchase_price' => 70.00,
            'status' => 'active',
        ]);

        $this->service = app(TallyExportService::class);
    }

    /** @test */
    public function test_A_sales_export_generates_valid_voucher_entries()
    {
        $bill = Bill::create([
            'bill_no' => 'INV-TEST-001',
            'invoice_number' => 'INV-TEST-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->adminUser->id,
            'total_amount' => 118.00,
            'taxable_amount' => 100.00,
            'cgst_amount' => 9.00,
            'sgst_amount' => 9.00,
            'igst_amount' => 0.00,
            'payment_mode' => 'Cash',
            'status' => 'Completed',
            'created_at' => now(),
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['sales']);
        $this->assertEquals('INV-TEST-001', $data['sales'][0]['reference_no']);
        $this->assertEquals(118.00, $data['sales'][0]['total_amount']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Sales" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>INV-TEST-001</VOUCHERNUMBER>', $xml);
        $this->assertStringContainsString('<AMOUNT>-118.00</AMOUNT>', $xml);
    }

    /** @test */
    public function test_B_sales_return_export_generates_credit_note_entries()
    {
        $bill = Bill::create([
            'bill_no' => 'INV-TEST-002',
            'invoice_number' => 'INV-TEST-002',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 118.00,
            'status' => 'Completed',
        ]);

        $return = BillReturn::create([
            'return_no' => 'SR-TEST-001',
            'bill_id' => $bill->id,
            'bill_no' => 'INV-TEST-002',
            'return_date' => date('Y-m-d H:i:s'),
            'refund_amount' => 118.00,
            'payment_mode' => 'Cash',
            'reason' => 'Defective',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['sales_returns']);
        $this->assertEquals('SR-TEST-001', $data['sales_returns'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Credit Note" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>SR-TEST-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_C_purchase_export_generates_purchase_voucher_entries()
    {
        $purchase = Purchase::create([
            'purchase_no' => 'PUR-NO-001',
            'invoice_no' => 'PUR-INV-001',
            'invoice_date' => date('Y-m-d'),
            'supplier_id' => $this->supplier->id,
            'receiving_location' => $this->outletA->id,
            'total_amount' => 1180.00,
            'taxable_amount' => 1000.00,
            'cgst_amount' => 90.00,
            'sgst_amount' => 90.00,
            'igst_amount' => 0.00,
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['purchases']);
        $this->assertEquals('PUR-INV-001', $data['purchases'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Purchase" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>PUR-INV-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_D_purchase_return_export_generates_debit_note_entries()
    {
        $pReturn = AdminReturn::create([
            'return_no' => 'PR-TEST-001',
            'return_type' => 'SUPPLIER_RETURN',
            'outlet_id' => $this->outletA->id,
            'supplier_id' => $this->supplier->id,
            'return_date' => date('Y-m-d'),
            'total_amount' => 236.00,
            'taxable_amount' => 200.00,
            'cgst_amount' => 18.00,
            'sgst_amount' => 18.00,
            'status' => 'APPROVED',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['purchase_returns']);
        $this->assertEquals('PR-TEST-001', $data['purchase_returns'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Debit Note" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>PR-TEST-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_E_customer_receipt_export_generates_receipt_voucher()
    {
        $receipt = CustomerLedger::create([
            'customer_id' => $this->customer->id,
            'outlet_id' => $this->outletA->id,
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'receipt',
            'reference_no' => 'RCP-TEST-001',
            'credit' => 500.00,
            'debit' => 0.00,
            'payment_mode' => 'Cash',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['customer_receipts']);
        $this->assertEquals('RCP-TEST-001', $data['customer_receipts'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Receipt" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>RCP-TEST-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_F_supplier_payment_export_generates_payment_voucher()
    {
        $payment = SupplierLedger::create([
            'supplier_id' => $this->supplier->id,
            'outlet_id' => $this->outletA->id,
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'payment',
            'reference_no' => 'PAY-TEST-001',
            'debit' => 1000.00,
            'credit' => 0.00,
            'payment_mode' => 'Bank Transfer',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['supplier_payments']);
        $this->assertEquals('PAY-TEST-001', $data['supplier_payments'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Payment" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>PAY-TEST-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_G_expense_export_generates_expense_payment_voucher()
    {
        $expense = OutletCashTransaction::create([
            'outlet_id' => $this->outletA->id,
            'transaction_type' => 'expense',
            'reference_no' => 'EXP-TEST-001',
            'expense_type' => 'Office Stationery',
            'amount' => 450.00,
            'cash_out' => 450.00,
            'status' => 'APPROVED',
            'transaction_date' => date('Y-m-d'),
            'submitted_by' => $this->adminUser->id,
            'description' => 'Printer Paper & Ink',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['expenses']);
        $this->assertEquals('EXP-TEST-001', $data['expenses'][0]['reference_no']);

        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Payment" ACTION="Create">', $xml);
        $this->assertStringContainsString('<VOUCHERNUMBER>EXP-TEST-001</VOUCHERNUMBER>', $xml);
    }

    /** @test */
    public function test_H_multi_outlet_gst_separation_preserves_outlet_identities()
    {
        Bill::create([
            'bill_no' => 'INV-OUT-A',
            'invoice_number' => 'INV-OUT-A',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 200.00,
            'status' => 'Completed',
        ]);

        Bill::create([
            'bill_no' => 'INV-OUT-B',
            'invoice_number' => 'INV-OUT-B',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletB->id,
            'total_amount' => 300.00,
            'status' => 'Completed',
        ]);

        // Filter Outlet A
        $dataA = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $dataA['sales']);
        $this->assertEquals('INV-OUT-A', $dataA['sales'][0]['reference_no']);

        // Filter Outlet B
        $dataB = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletB->id);
        $this->assertCount(1, $dataB['sales']);
        $this->assertEquals('INV-OUT-B', $dataB['sales'][0]['reference_no']);
    }

    /** @test */
    public function test_I_historical_gst_snapshot_usage_uses_transaction_gst_rates()
    {
        $bill = Bill::create([
            'bill_no' => 'INV-HIST-GST',
            'invoice_number' => 'INV-HIST-GST',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 500.00,
            'taxable_amount' => 446.43,
            'cgst_amount' => 26.78,
            'sgst_amount' => 26.79,
            'status' => 'Completed',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertEquals(446.43, $data['sales'][0]['taxable_amount']);
        $this->assertEquals(26.78, $data['sales'][0]['cgst_amount']);
        $this->assertEquals(26.79, $data['sales'][0]['sgst_amount']);
    }

    /** @test */
    public function test_J_ledger_mapping_validation_retains_custom_mappings()
    {
        $this->service->saveLedgerMappings([
            'sales_ledger' => 'Custom Local Sales Account',
            'cash_ledger' => 'Petty Cash Desk',
        ], $this->outletA->id);

        $mappings = $this->service->getLedgerMappings($this->outletA->id);
        $this->assertEquals('Custom Local Sales Account', $mappings['sales_ledger']);
        $this->assertEquals('Petty Cash Desk', $mappings['cash_ledger']);
    }

    /** @test */
    public function test_K_missing_mapping_failure_blocks_export_with_errors()
    {
        TallyLedgerMapping::create([
            'outlet_id' => $this->outletA->id,
            'mapping_key' => 'sales_ledger',
            'ledger_name' => '', // Empty mapping
        ]);

        $validation = $this->service->validateExport(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertFalse($validation['valid']);
        $this->assertNotEmpty($validation['errors']);
    }

    /** @test */
    public function test_L_debit_credit_balance_validation_verifies_zero_difference()
    {
        Bill::create([
            'bill_no' => 'INV-BAL-001',
            'invoice_number' => 'INV-BAL-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 118.00,
            'taxable_amount' => 100.00,
            'cgst_amount' => 9.00,
            'sgst_amount' => 9.00,
            'status' => 'Completed',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);

        // Check XML balancing (-118.00 + 100.00 + 9.00 + 9.00 = 0)
        $this->assertStringContainsString('<AMOUNT>-118.00</AMOUNT>', $xml);
        $this->assertStringContainsString('<AMOUNT>100.00</AMOUNT>', $xml);
        $this->assertStringContainsString('<AMOUNT>9.00</AMOUNT>', $xml);
    }

    /** @test */
    public function test_M_xml_validity_returns_parseable_xml_structure()
    {
        Bill::create([
            'bill_no' => 'INV-XML-VALID',
            'invoice_number' => 'INV-XML-VALID',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 100.00,
            'status' => 'Completed',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'DavaHome']);

        $xmlObj = simplexml_load_string($xml);
        $this->assertNotFalse($xmlObj, "Tally XML should be valid parseable XML");
        $this->assertEquals('Import Data', (string) $xmlObj->HEADER->TALLYREQUEST);
    }

    /** @test */
    public function test_N_xml_escaping_prevents_malformed_xml_tags()
    {
        $specialCustomer = Customer::create([
            'name' => "Special & Co <Pharm>",
            'phone' => "9988776655",
        ]);

        Bill::create([
            'bill_no' => 'INV-ESC-001',
            'invoice_number' => 'INV-ESC-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'customer_id' => $specialCustomer->id,
            'store_id' => $this->outletA->id,
            'total_amount' => 100.00,
            'status' => 'Completed',
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $xml = $this->service->buildTallyXml($data, $this->service->getDefaultMappings(), ['company_name' => 'Dava & Sons']);

        $this->assertStringContainsString('Special &amp; Co &lt;Pharm&gt;', $xml);
        $this->assertStringNotContainsString('Special & Co <Pharm>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    /** @test */
    public function test_O_date_range_filtering_excludes_out_of_bounds_records()
    {
        Bill::create([
            'bill_no' => 'INV-OLD',
            'invoice_number' => 'INV-OLD',
            'bill_date' => date('Y-m-d H:i:s', strtotime('-10 days')),
            'store_id' => $this->outletA->id,
            'total_amount' => 100.00,
            'status' => 'Completed',
            'created_at' => now()->subDays(10),
        ]);

        Bill::create([
            'bill_no' => 'INV-TODAY',
            'invoice_number' => 'INV-TODAY',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 200.00,
            'status' => 'Completed',
            'created_at' => now(),
        ]);

        $data = $this->service->getTransactionsData(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertCount(1, $data['sales']);
        $this->assertEquals('INV-TODAY', $data['sales'][0]['reference_no']);
    }

    /** @test */
    public function test_P_duplicate_export_prevention_warns_on_re_export()
    {
        Bill::create([
            'bill_no' => 'INV-DUP-001',
            'invoice_number' => 'INV-DUP-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 150.00,
            'status' => 'Completed',
        ]);

        // First export
        $batch = $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertNotNull($batch);

        // Validation for second export should detect duplicate warning
        $validation = $this->service->validateExport(date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertGreaterThan(0, $validation['summary']['duplicate_count']);
        $this->assertNotEmpty($validation['warnings']);
    }

    /** @test */
    public function test_Q_export_history_records_batch_audits()
    {
        Bill::create([
            'bill_no' => 'INV-AUD-001',
            'invoice_number' => 'INV-AUD-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 250.00,
            'status' => 'Completed',
        ]);

        $batch = $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);

        $this->assertDatabaseHas('tally_export_batches', [
            'id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'transaction_count' => 1,
            'total_value' => 250.00,
        ]);
    }

    /** @test */
    public function test_R_checksum_generation_calculates_sha256_hash()
    {
        Bill::create([
            'bill_no' => 'INV-HASH-001',
            'invoice_number' => 'INV-HASH-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 350.00,
            'status' => 'Completed',
        ]);

        $batch = $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);
        $this->assertEquals(64, strlen($batch->checksum)); // SHA-256 length is 64 hex characters
    }

    /** @test */
    public function test_S_download_existing_export_returns_file_response()
    {
        Bill::create([
            'bill_no' => 'INV-DL-001',
            'invoice_number' => 'INV-DL-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 450.00,
            'status' => 'Completed',
        ]);

        $batch = $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);

        $response = $this->actingAs($this->adminUser, 'admin')
            ->get("/admin/accounting/tally/download/{$batch->id}");

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/xml; charset=utf-8');
    }

    /** @test */
    public function test_T_financial_source_records_remain_unchanged()
    {
        $bill = Bill::create([
            'bill_no' => 'INV-IMMUTABLE-001',
            'invoice_number' => 'INV-IMMUTABLE-001',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 500.00,
            'status' => 'Completed',
        ]);

        $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);

        $freshBill = Bill::find($bill->id);
        $this->assertEquals('Completed', $freshBill->status);
        $this->assertEquals(500.00, $freshBill->total_amount);
    }

    /** @test */
    public function test_U_stock_remains_unchanged_during_export()
    {
        $stock = LocationStock::create([
            'outlet_id' => $this->outletA->id,
            'batch_id' => 1,
            'physical_qty' => 150,
            'reserved_qty' => 0,
        ]);

        Bill::create([
            'bill_no' => 'INV-STOCK-SAFE',
            'invoice_number' => 'INV-STOCK-SAFE',
            'bill_date' => date('Y-m-d H:i:s'),
            'store_id' => $this->outletA->id,
            'total_amount' => 100.00,
            'status' => 'Completed',
        ]);

        $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);

        $this->assertEquals(150, LocationStock::find($stock->id)->physical_qty);
    }

    /** @test */
    public function test_V_customer_and_supplier_ledgers_remain_unchanged()
    {
        $cLedger = CustomerLedger::create([
            'customer_id' => $this->customer->id,
            'outlet_id' => $this->outletA->id,
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'receipt',
            'reference_no' => 'RCP-SAFE-001',
            'credit' => 300.00,
        ]);

        $this->service->generateExportXml($this->adminUser->id, date('Y-m-d'), date('Y-m-d'), $this->outletA->id);

        $freshCLedger = CustomerLedger::find($cLedger->id);
        $this->assertEquals(300.00, $freshCLedger->credit);
    }

    /** @test */
    public function test_W_pharmacist_denied_access_to_tally_export_workspace()
    {
        $response = $this->actingAs($this->pharmacistUser, 'admin')->get('/admin/accounting/tally');
        $response->assertStatus(302);
    }
}
