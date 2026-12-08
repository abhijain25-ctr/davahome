<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class IndianPharmacySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();
        $pharmacist = User::where('username', 'pharmacist')->first();
        $adminId = $admin ? $admin->id : 1;

        // 1. Companies
        $cipla = Company::create(['name' => 'Cipla Healthcare', 'code' => 'CIPLA', 'contact_person' => 'Rajeev Kumar', 'phone' => '+91 98100 12345', 'email' => 'contact@cipla.com', 'created_by' => $adminId]);
        $sun = Company::create(['name' => 'Sun Pharmaceutical Industries', 'code' => 'SUN', 'contact_person' => 'Vikram Shah', 'phone' => '+91 98200 54321', 'email' => 'sales@sunpharma.com', 'created_by' => $adminId]);
        $mankind = Company::create(['name' => 'Mankind Pharma Ltd', 'code' => 'MANKIND', 'contact_person' => 'Sanjay Mehta', 'phone' => '+91 98300 99887', 'email' => 'info@mankind.com', 'created_by' => $adminId]);
        $micro = Company::create(['name' => 'Micro Labs Ltd (Dolo)', 'code' => 'MICRO', 'contact_person' => 'Rohan Joshi', 'phone' => '+91 98400 11223', 'email' => 'orders@microlabs.com', 'created_by' => $adminId]);

        // 2. Suppliers (Wholesalers)
        $delhiMedicos = Supplier::create([
            'name' => 'New Delhi Wholesale Medicos',
            'company_name' => 'New Delhi Medicos Pvt Ltd',
            'gstin' => '07AAAAA0000A1Z5',
            'dl_number' => 'DL-20B-10924/20A-10925',
            'phone' => '+91 11 2386 1122',
            'email' => 'orders@delhimedicos.in',
            'address' => '1423, Bhagirath Palace, Chandni Chowk',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'pincode' => '110006',
            'opening_balance' => 45000.00,
            'created_by' => $adminId,
        ]);

        $apexDist = Supplier::create([
            'name' => 'Apex Healthcare Distributors',
            'company_name' => 'Apex Pharma Ltd',
            'gstin' => '07BBBBB1111B2Z8',
            'dl_number' => 'DL-20B-99882/20A-99883',
            'phone' => '+91 11 4152 7788',
            'email' => 'sales@apexdist.in',
            'address' => 'G-12, DDA Commercial Complex, Laxmi Nagar',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'pincode' => '110092',
            'opening_balance' => 12500.00,
            'created_by' => $adminId,
        ]);

        // 3. Doctors
        $doc1 = Doctor::create([
            'name' => 'Dr. Rajesh Sharma',
            'qualification' => 'MD (Internal Medicine)',
            'registration_no' => 'DMC/R/14298',
            'hospital_name' => 'Max Super Speciality Hospital',
            'phone' => '+91 98111 22334',
            'email' => 'dr.rajesh@maxhealth.in',
            'address' => 'Saket, New Delhi',
            'created_by' => $adminId,
        ]);

        $doc2 = Doctor::create([
            'name' => 'Dr. Priya Nair',
            'qualification' => 'MBBS, DCH (Pediatrics)',
            'registration_no' => 'DMC/R/88214',
            'hospital_name' => 'Apollo Children Clinic',
            'phone' => '+91 98222 33445',
            'email' => 'dr.priya@apolloclinic.in',
            'address' => 'Green Park, New Delhi',
            'created_by' => $adminId,
        ]);

        // 4. Customers
        $cust1 = Customer::create([
            'name' => 'Ramesh Kumar',
            'phone' => '+91 98765 43210',
            'email' => 'ramesh.k@gmail.com',
            'address' => 'H.No. 45, Sector 14, Rohini',
            'doctor_id' => $doc1->id,
            'gender' => 'Male',
            'age' => 42,
            'created_by' => $adminId,
        ]);

        $cust2 = Customer::create([
            'name' => 'Sunita Devi',
            'phone' => '+91 98123 45678',
            'email' => 'sunita.d@yahoo.com',
            'address' => 'Flat 202, Sunshine Apartments, Dwarka',
            'doctor_id' => $doc2->id,
            'gender' => 'Female',
            'age' => 35,
            'created_by' => $adminId,
        ]);

        // 5. Products (With HSN & Indian Drug Schedules OTC/H/H1/X)
        $p1 = Product::create([
            'name' => 'Dolo 650mg Tablet',
            'composition' => 'Paracetamol 650 mg',
            'company_id' => $micro->id,
            'hsn_code' => '30049060',
            'schedule' => 'OTC',
            'unit' => 'Strip',
            'pack_size' => 15,
            'gst_rate' => 12.00,
            'min_stock_level' => 20,
            'max_stock_level' => 500,
            'rack_number' => 'Rack A-01',
            'created_by' => $adminId,
        ]);

        $p2 = Product::create([
            'name' => 'Augmentin 625 Duo Tablet',
            'composition' => 'Amoxicillin (500mg) + Clavulanic Acid (125mg)',
            'company_id' => $sun->id,
            'hsn_code' => '30041010',
            'schedule' => 'H1',
            'unit' => 'Strip',
            'pack_size' => 10,
            'gst_rate' => 12.00,
            'min_stock_level' => 10,
            'max_stock_level' => 200,
            'rack_number' => 'Rack B-04',
            'created_by' => $adminId,
        ]);

        $p3 = Product::create([
            'name' => 'Pantocid 40mg Tablet',
            'composition' => 'Pantoprazole 40 mg',
            'company_id' => $sun->id,
            'hsn_code' => '30049099',
            'schedule' => 'H',
            'unit' => 'Strip',
            'pack_size' => 15,
            'gst_rate' => 12.00,
            'min_stock_level' => 15,
            'max_stock_level' => 300,
            'rack_number' => 'Rack A-08',
            'created_by' => $adminId,
        ]);

        $p4 = Product::create([
            'name' => 'Benadryl Cough Syrup 100ml',
            'composition' => 'Diphenhydramine HCl + Ammonium Chloride',
            'company_id' => $cipla->id,
            'hsn_code' => '30049099',
            'schedule' => 'OTC',
            'unit' => 'Bottle',
            'pack_size' => 1,
            'gst_rate' => 12.00,
            'min_stock_level' => 5,
            'max_stock_level' => 100,
            'rack_number' => 'Rack C-02',
            'created_by' => $adminId,
        ]);

        $p5 = Product::create([
            'name' => 'Alprax 0.5mg Tablet',
            'composition' => 'Alprazolam 0.5 mg',
            'company_id' => $mankind->id,
            'hsn_code' => '30049099',
            'schedule' => 'X',
            'unit' => 'Strip',
            'pack_size' => 15,
            'gst_rate' => 12.00,
            'min_stock_level' => 10,
            'max_stock_level' => 100,
            'rack_number' => 'Vault X-01',
            'created_by' => $adminId,
        ]);

        // 6. Batches (Inventory Stock)
        $b1 = Batch::create([
            'product_id' => $p1->id,
            'batch_no' => 'DL2026A',
            'mfg_date' => '2025-01-10',
            'expiry_date' => '2027-12-31',
            'purchase_rate' => 22.50,
            'mrp' => 34.00,
            'selling_price' => 30.00,
            'stock_qty' => 180,
            'status' => 'active',
            'created_by' => $adminId,
        ]);

        $b2 = Batch::create([
            'product_id' => $p2->id,
            'batch_no' => 'AUG9982',
            'mfg_date' => '2025-03-01',
            'expiry_date' => '2026-11-30',
            'purchase_rate' => 140.00,
            'mrp' => 205.00,
            'selling_price' => 190.00,
            'stock_qty' => 45,
            'status' => 'active',
            'created_by' => $adminId,
        ]);

        $b3 = Batch::create([
            'product_id' => $p3->id,
            'batch_no' => 'PAN4410',
            'mfg_date' => '2025-02-15',
            'expiry_date' => '2026-08-30', // Expiring Soon Alert
            'purchase_rate' => 95.00,
            'mrp' => 155.00,
            'selling_price' => 140.00,
            'stock_qty' => 8, // Low Stock Warning
            'status' => 'active',
            'created_by' => $adminId,
        ]);

        $b4 = Batch::create([
            'product_id' => $p4->id,
            'batch_no' => 'BND8812',
            'mfg_date' => '2024-11-01',
            'expiry_date' => '2026-10-15',
            'purchase_rate' => 70.00,
            'mrp' => 110.00,
            'selling_price' => 100.00,
            'stock_qty' => 25,
            'status' => 'active',
            'created_by' => $adminId,
        ]);

        // 7. Purchase Order Entry
        $po = Purchase::create([
            'purchase_no' => 'PO-2026-0001',
            'invoice_no' => 'NDM/INV/8812',
            'invoice_date' => '2026-08-01',
            'supplier_id' => $delhiMedicos->id,
            'total_amount' => 10350.00,
            'discount_amount' => 350.00,
            'gst_amount' => 1200.00,
            'net_amount' => 11200.00,
            'payment_status' => 'Paid',
            'created_by' => $adminId,
        ]);

        PurchaseItem::create([
            'purchase_id' => $po->id,
            'product_id' => $p1->id,
            'batch_no' => 'DL2026A',
            'mfg_date' => '2025-01-10',
            'expiry_date' => '2027-12-31',
            'quantity' => 200,
            'free_qty' => 10,
            'purchase_rate' => 22.50,
            'mrp' => 34.00,
            'gst_rate' => 12.00,
            'gst_amount' => 540.00,
            'total_amount' => 5040.00,
        ]);

        // 8. Sample POS Counter Bills
        $bill1 = Bill::create([
            'bill_no' => 'INV-2026-0001',
            'bill_date' => now(),
            'customer_id' => $cust1->id,
            'customer_name' => $cust1->name,
            'customer_phone' => $cust1->phone,
            'doctor_id' => $doc1->id,
            'doctor_name' => $doc1->name,
            'total_amount' => 370.00,
            'discount_percent' => 5.00,
            'discount_amount' => 18.50,
            'gst_amount' => 37.66,
            'round_off' => -0.50,
            'net_amount' => 389.00,
            'paid_amount' => 400.00,
            'payment_mode' => 'UPI',
            'status' => 'Completed',
            'created_by' => $adminId,
        ]);

        BillItem::create([
            'bill_id' => $bill1->id,
            'product_id' => $p1->id,
            'batch_id' => $b1->id,
            'batch_no' => $b1->batch_no,
            'expiry_date' => $b1->expiry_date,
            'quantity' => 2,
            'mrp' => $b1->mrp,
            'unit_price' => $b1->selling_price,
            'discount_amount' => 3.00,
            'gst_rate' => 12.00,
            'gst_amount' => 6.42,
            'total_amount' => 60.00,
        ]);

        BillItem::create([
            'bill_id' => $bill1->id,
            'product_id' => $p2->id,
            'batch_id' => $b2->id,
            'batch_no' => $b2->batch_no,
            'expiry_date' => $b2->expiry_date,
            'quantity' => 1,
            'mrp' => $b2->mrp,
            'unit_price' => $b2->selling_price,
            'discount_amount' => 9.50,
            'gst_rate' => 12.00,
            'gst_amount' => 20.35,
            'total_amount' => 190.00,
        ]);

        // Hold Bill Demo
        Bill::create([
            'bill_no' => 'HOLD-2026-0002',
            'bill_date' => now(),
            'customer_id' => $cust2->id,
            'customer_name' => $cust2->name,
            'customer_phone' => $cust2->phone,
            'doctor_id' => $doc2->id,
            'doctor_name' => $doc2->name,
            'total_amount' => 140.00,
            'discount_percent' => 0.00,
            'discount_amount' => 0.00,
            'gst_amount' => 15.00,
            'round_off' => 0.00,
            'net_amount' => 140.00,
            'paid_amount' => 0.00,
            'payment_mode' => 'Cash',
            'status' => 'Hold',
            'hold_reason' => 'Customer went to get prescription from doctor',
            'created_by' => $adminId,
        ]);

        // Log Initial Seeding Activity
        log_activity('System', 'Database Seed', 'Seeded initial Indian pharmacy master data, Indian GST HSN codes, and demo transactions.');
    }
}
