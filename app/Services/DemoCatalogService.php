<?php

namespace App\Services;

use App\Models\User;
use App\Models\Company;
use App\Models\Product;
use App\Models\Batch;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class DemoCatalogService
{
    /**
     * Seeds 50 test medicines and 5 test patients for a given user account.
     * Prevents seeding if user already has created products.
     *
     * @param User $user
     * @return bool True if seeded, false if already seeded
     */
    public static function seedForUser(User $user): bool
    {
        // Check if this user already has products
        $existingCount = Product::where('created_by', $user->id)->count();
        if ($existingCount > 0) {
            return false;
        }

        DB::transaction(function () use ($user) {
            // Create Pharma Companies
            $c1 = Company::firstOrCreate(['name' => 'GlaxoSmithKline Pharmaceuticals'], ['code' => 'GSK', 'status' => 'active', 'created_by' => $user->id]);
            $c2 = Company::firstOrCreate(['name' => 'Micro Labs Ltd'], ['code' => 'MICRO', 'status' => 'active', 'created_by' => $user->id]);
            $c3 = Company::firstOrCreate(['name' => 'Cipla Ltd'], ['code' => 'CIPLA', 'status' => 'active', 'created_by' => $user->id]);
            $c4 = Company::firstOrCreate(['name' => 'Aristo Pharmaceuticals'], ['code' => 'ARISTO', 'status' => 'active', 'created_by' => $user->id]);
            $c5 = Company::firstOrCreate(['name' => 'Alkem Laboratories'], ['code' => 'ALKEM', 'status' => 'active', 'created_by' => $user->id]);
            $c6 = Company::firstOrCreate(['name' => 'Sun Pharmaceutical Industries'], ['code' => 'SUN', 'status' => 'active', 'created_by' => $user->id]);
            $c7 = Company::firstOrCreate(['name' => 'Mankind Pharma'], ['code' => 'MANKIND', 'status' => 'active', 'created_by' => $user->id]);
            $c8 = Company::firstOrCreate(['name' => 'Dr Reddys Laboratories'], ['code' => 'DRREDDY', 'status' => 'active', 'created_by' => $user->id]);
            $c9 = Company::firstOrCreate(['name' => 'Torrent Pharmaceuticals'], ['code' => 'TORRENT', 'status' => 'active', 'created_by' => $user->id]);
            $c10 = Company::firstOrCreate(['name' => 'Lupin Pharmaceuticals'], ['code' => 'LUPIN', 'status' => 'active', 'created_by' => $user->id]);

            // 50 Catalog Items Data
            $items = [
                // 10 Products with 3 Batches each
                [
                    'code' => 'DAV-TEST-0001', 'barcode' => '8900000000001',
                    'name' => 'Augmentin 625 Duo Tablet', 'composition' => 'Amoxicillin 500mg + Clavulanic Acid 125mg',
                    'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack A-1', 'comp_id' => $c1->id,
                    'batches' => [
                        ['no' => 'TEST-AUG-001', 'exp' => '2027-11-30', 'mrp' => 205.00, 'cost' => 160.00, 'price' => 190.00, 'stock' => 100],
                        ['no' => 'TEST-AUG-002', 'exp' => '2028-03-31', 'mrp' => 210.00, 'cost' => 165.00, 'price' => 195.00, 'stock' => 80],
                        ['no' => 'TEST-AUG-003', 'exp' => '2028-09-30', 'mrp' => 215.00, 'cost' => 170.00, 'price' => 200.00, 'stock' => 120],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0002', 'barcode' => '8900000000002',
                    'name' => 'Dolo 650 Tablet', 'composition' => 'Paracetamol 650 mg',
                    'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack A-2', 'comp_id' => $c2->id,
                    'batches' => [
                        ['no' => 'TEST-DOL-001', 'exp' => '2028-06-30', 'mrp' => 34.00, 'cost' => 25.00, 'price' => 30.00, 'stock' => 200],
                        ['no' => 'TEST-DOL-002', 'exp' => '2028-12-31', 'mrp' => 36.00, 'cost' => 26.00, 'price' => 32.00, 'stock' => 150],
                        ['no' => 'TEST-DOL-003', 'exp' => '2029-04-30', 'mrp' => 38.00, 'cost' => 28.00, 'price' => 34.00, 'stock' => 300],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0003', 'barcode' => '8900000000003',
                    'name' => 'Crocin 500 Tablet', 'composition' => 'Paracetamol 500 mg',
                    'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack A-3', 'comp_id' => $c1->id,
                    'batches' => [
                        ['no' => 'TEST-CRO-001', 'exp' => '2027-10-31', 'mrp' => 28.00, 'cost' => 20.00, 'price' => 25.00, 'stock' => 150],
                        ['no' => 'TEST-CRO-002', 'exp' => '2028-05-31', 'mrp' => 30.00, 'cost' => 22.00, 'price' => 27.00, 'stock' => 100],
                        ['no' => 'TEST-CRO-003', 'exp' => '2028-11-30', 'mrp' => 32.00, 'cost' => 24.00, 'price' => 29.00, 'stock' => 200],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0004', 'barcode' => '8900000000004',
                    'name' => 'Azithral 500 Tablet', 'composition' => 'Azithromycin 500 mg',
                    'pack' => '1x5 Tablets', 'gst' => 12.00, 'rack' => 'Rack A-4', 'comp_id' => $c5->id,
                    'batches' => [
                        ['no' => 'TEST-AZI-001', 'exp' => '2027-12-31', 'mrp' => 118.00, 'cost' => 90.00, 'price' => 110.00, 'stock' => 90],
                        ['no' => 'TEST-AZI-002', 'exp' => '2028-04-30', 'mrp' => 122.00, 'cost' => 95.00, 'price' => 115.00, 'stock' => 110],
                        ['no' => 'TEST-AZI-003', 'exp' => '2028-10-31', 'mrp' => 125.00, 'cost' => 98.00, 'price' => 118.00, 'stock' => 75],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0005', 'barcode' => '8900000000005',
                    'name' => 'Pantop 40 Tablet', 'composition' => 'Pantoprazole 40 mg',
                    'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack B-1', 'comp_id' => $c4->id,
                    'batches' => [
                        ['no' => 'TEST-PAN-001', 'exp' => '2028-01-31', 'mrp' => 155.00, 'cost' => 115.00, 'price' => 140.00, 'stock' => 250],
                        ['no' => 'TEST-PAN-002', 'exp' => '2028-07-31', 'mrp' => 160.00, 'cost' => 120.00, 'price' => 145.00, 'stock' => 180],
                        ['no' => 'TEST-PAN-003', 'exp' => '2029-01-31', 'mrp' => 165.00, 'cost' => 125.00, 'price' => 150.00, 'stock' => 220],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0006', 'barcode' => '8900000000006',
                    'name' => 'Zerodol-P Tablet', 'composition' => 'Aceclofenac 100 mg + Paracetamol 325 mg',
                    'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack B-2', 'comp_id' => $c10->id,
                    'batches' => [
                        ['no' => 'TEST-ZER-001', 'exp' => '2027-09-30', 'mrp' => 60.00, 'cost' => 42.00, 'price' => 54.00, 'stock' => 160],
                        ['no' => 'TEST-ZER-002', 'exp' => '2028-02-28', 'mrp' => 63.00, 'cost' => 45.00, 'price' => 57.00, 'stock' => 140],
                        ['no' => 'TEST-ZER-003', 'exp' => '2028-08-31', 'mrp' => 65.00, 'cost' => 48.00, 'price' => 60.00, 'stock' => 190],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0007', 'barcode' => '8900000000007',
                    'name' => 'Allegra 120 Tablet', 'composition' => 'Fexofenadine Hydrochloride 120 mg',
                    'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack B-3', 'comp_id' => $c6->id,
                    'batches' => [
                        ['no' => 'TEST-ALL-001', 'exp' => '2027-11-30', 'mrp' => 198.00, 'cost' => 150.00, 'price' => 180.00, 'stock' => 85],
                        ['no' => 'TEST-ALL-002', 'exp' => '2028-03-31', 'mrp' => 205.00, 'cost' => 155.00, 'price' => 185.00, 'stock' => 95],
                        ['no' => 'TEST-ALL-003', 'exp' => '2028-09-30', 'mrp' => 210.00, 'cost' => 160.00, 'price' => 190.00, 'stock' => 130],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0008', 'barcode' => '8900000000008',
                    'name' => 'Cetirizine 10 Tablet', 'composition' => 'Cetirizine 10 mg',
                    'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack B-4', 'comp_id' => $c3->id,
                    'batches' => [
                        ['no' => 'TEST-CET-001', 'exp' => '2028-05-31', 'mrp' => 18.00, 'cost' => 10.00, 'price' => 15.00, 'stock' => 300],
                        ['no' => 'TEST-CET-002', 'exp' => '2028-11-30', 'mrp' => 20.00, 'cost' => 12.00, 'price' => 17.00, 'stock' => 250],
                        ['no' => 'TEST-CET-003', 'exp' => '2029-03-31', 'mrp' => 22.00, 'cost' => 14.00, 'price' => 19.00, 'stock' => 400],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0009', 'barcode' => '8900000000009',
                    'name' => 'Ondem 4 Tablet', 'composition' => 'Ondansetron 4 mg',
                    'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack C-1', 'comp_id' => $c5->id,
                    'batches' => [
                        ['no' => 'TEST-OND-001', 'exp' => '2027-10-31', 'mrp' => 52.00, 'cost' => 38.00, 'price' => 46.00, 'stock' => 120],
                        ['no' => 'TEST-OND-002', 'exp' => '2028-04-30', 'mrp' => 55.00, 'cost' => 40.00, 'price' => 49.00, 'stock' => 140],
                        ['no' => 'TEST-OND-003', 'exp' => '2028-10-31', 'mrp' => 58.00, 'cost' => 42.00, 'price' => 52.00, 'stock' => 160],
                    ]
                ],
                [
                    'code' => 'DAV-TEST-0010', 'barcode' => '8900000000010',
                    'name' => 'Shelcal 500 Tablet', 'composition' => 'Calcium 500 mg + Vitamin D3 250 IU',
                    'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack C-2', 'comp_id' => $c9->id,
                    'batches' => [
                        ['no' => 'TEST-SHE-001', 'exp' => '2028-02-28', 'mrp' => 131.00, 'cost' => 95.00, 'price' => 118.00, 'stock' => 200],
                        ['no' => 'TEST-SHE-002', 'exp' => '2028-08-31', 'mrp' => 135.00, 'cost' => 98.00, 'price' => 122.00, 'stock' => 180],
                        ['no' => 'TEST-SHE-003', 'exp' => '2029-02-28', 'mrp' => 140.00, 'cost' => 102.00, 'price' => 126.00, 'stock' => 220],
                    ]
                ],

                // 40 Products with 1 Batch each
                ['code' => 'DAV-TEST-0011', 'barcode' => '8900000000011', 'name' => 'Neurobion Forte Tablet', 'composition' => 'Vitamin B12 + B Complex', 'pack' => '1x30 Tablets', 'gst' => 12.00, 'rack' => 'Rack C-3', 'comp_id' => $c8->id, 'batches' => [['no' => 'TEST-NEU-001', 'exp' => '2028-06-30', 'mrp' => 38.00, 'cost' => 28.00, 'price' => 34.00, 'stock' => 350]]],
                ['code' => 'DAV-TEST-0012', 'barcode' => '8900000000012', 'name' => 'ORS Powder Sachet', 'composition' => 'Oral Rehydration Salts Formulation', 'pack' => '1 Sachet', 'gst' => 5.00, 'rack' => 'Rack C-4', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-ORS-001', 'exp' => '2028-12-31', 'mrp' => 22.00, 'cost' => 15.00, 'price' => 20.00, 'stock' => 500]]],
                ['code' => 'DAV-TEST-0013', 'barcode' => '8900000000013', 'name' => 'Digene Chewable Tablet', 'composition' => 'Magnesium Hydroxide + Aluminium Hydroxide + Simethicone', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack D-1', 'comp_id' => $c7->id, 'batches' => [['no' => 'TEST-DIG-001', 'exp' => '2028-04-30', 'mrp' => 25.00, 'cost' => 18.00, 'price' => 22.00, 'stock' => 240]]],
                ['code' => 'DAV-TEST-0014', 'barcode' => '8900000000014', 'name' => 'Meftal-P Syrup', 'composition' => 'Mefenamic Acid 100 mg / 5ml', 'pack' => '1 Bottle (60ml)', 'gst' => 12.00, 'rack' => 'Rack D-2', 'comp_id' => $c5->id, 'batches' => [['no' => 'TEST-MEF-001', 'exp' => '2027-11-30', 'mrp' => 45.00, 'cost' => 32.00, 'price' => 40.00, 'stock' => 150]]],
                ['code' => 'DAV-TEST-0015', 'barcode' => '8900000000015', 'name' => 'Montair-LC Tablet', 'composition' => 'Montelukast 10 mg + Levocetirizine 5 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack D-3', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-MON-001', 'exp' => '2028-03-31', 'mrp' => 170.00, 'cost' => 130.00, 'price' => 155.00, 'stock' => 180]]],
                ['code' => 'DAV-TEST-0016', 'barcode' => '8900000000016', 'name' => 'Ecosprin 75 Tablet', 'composition' => 'Aspirin 75 mg', 'pack' => '1x14 Tablets', 'gst' => 12.00, 'rack' => 'Rack D-4', 'comp_id' => $c6->id, 'batches' => [['no' => 'TEST-ECO-001', 'exp' => '2028-10-31', 'mrp' => 6.00, 'cost' => 3.50, 'price' => 5.00, 'stock' => 400]]],
                ['code' => 'DAV-TEST-0017', 'barcode' => '8900000000017', 'name' => 'Telma 40 Tablet', 'composition' => 'Telmisartan 40 mg', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack E-1', 'comp_id' => $c9->id, 'batches' => [['no' => 'TEST-TEL-001', 'exp' => '2028-05-31', 'mrp' => 110.00, 'cost' => 82.00, 'price' => 98.00, 'stock' => 220]]],
                ['code' => 'DAV-TEST-0018', 'barcode' => '8900000000018', 'name' => 'Amlodipine 5 Tablet', 'composition' => 'Amlodipine 5 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack E-2', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-AML-001', 'exp' => '2028-09-30', 'mrp' => 15.00, 'cost' => 9.00, 'price' => 13.00, 'stock' => 300]]],
                ['code' => 'DAV-TEST-0019', 'barcode' => '8900000000019', 'name' => 'Metformin 500 Tablet', 'composition' => 'Metformin Hydrochloride 500 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack E-3', 'comp_id' => $c7->id, 'batches' => [['no' => 'TEST-MET-001', 'exp' => '2028-11-30', 'mrp' => 22.00, 'cost' => 14.00, 'price' => 19.00, 'stock' => 450]]],
                ['code' => 'DAV-TEST-0020', 'barcode' => '8900000000020', 'name' => 'Glimepiride 1 Tablet', 'composition' => 'Glimepiride 1 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack E-4', 'comp_id' => $c6->id, 'batches' => [['no' => 'TEST-GLI-001', 'exp' => '2028-01-31', 'mrp' => 35.00, 'cost' => 24.00, 'price' => 30.00, 'stock' => 200]]],
                ['code' => 'DAV-TEST-0021', 'barcode' => '8900000000021', 'name' => 'Losartan 50 Tablet', 'composition' => 'Losartan Potassium 50 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack F-1', 'comp_id' => $c10->id, 'batches' => [['no' => 'TEST-LOS-001', 'exp' => '2028-07-31', 'mrp' => 48.00, 'cost' => 33.00, 'price' => 42.00, 'stock' => 180]]],
                ['code' => 'DAV-TEST-0022', 'barcode' => '8900000000022', 'name' => 'Atorvastatin 10 Tablet', 'composition' => 'Atorvastatin 10 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack F-2', 'comp_id' => $c8->id, 'batches' => [['no' => 'TEST-ATO-001', 'exp' => '2028-08-31', 'mrp' => 65.00, 'cost' => 45.00, 'price' => 58.00, 'stock' => 250]]],
                ['code' => 'DAV-TEST-0023', 'barcode' => '8900000000023', 'name' => 'Levocetirizine 5 Tablet', 'composition' => 'Levocetirizine Dihydrochloride 5 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack F-3', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-LEV-001', 'exp' => '2028-12-31', 'mrp' => 32.00, 'cost' => 20.00, 'price' => 28.00, 'stock' => 320]]],
                ['code' => 'DAV-TEST-0024', 'barcode' => '8900000000024', 'name' => 'Omeprazole 20 Capsule', 'composition' => 'Omeprazole 20 mg', 'pack' => '1x15 Capsules', 'gst' => 12.00, 'rack' => 'Rack F-4', 'comp_id' => $c4->id, 'batches' => [['no' => 'TEST-OME-001', 'exp' => '2028-04-30', 'mrp' => 42.00, 'cost' => 28.00, 'price' => 36.00, 'stock' => 280]]],
                ['code' => 'DAV-TEST-0025', 'barcode' => '8900000000025', 'name' => 'Rabeprazole 20 Tablet', 'composition' => 'Rabeprazole Sodium 20 mg', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack G-1', 'comp_id' => $c9->id, 'batches' => [['no' => 'TEST-RAB-001', 'exp' => '2028-10-31', 'mrp' => 85.00, 'cost' => 60.00, 'price' => 75.00, 'stock' => 210]]],
                ['code' => 'DAV-TEST-0026', 'barcode' => '8900000000026', 'name' => 'Domperidone 10 Tablet', 'composition' => 'Domperidone 10 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack G-2', 'comp_id' => $c5->id, 'batches' => [['no' => 'TEST-DOM-001', 'exp' => '2028-06-30', 'mrp' => 26.00, 'cost' => 16.00, 'price' => 22.00, 'stock' => 190]]],
                ['code' => 'DAV-TEST-0027', 'barcode' => '8900000000027', 'name' => 'Azithromycin 500 Tablet', 'composition' => 'Azithromycin 500 mg', 'pack' => '1x3 Tablets', 'gst' => 12.00, 'rack' => 'Rack G-3', 'comp_id' => $c7->id, 'batches' => [['no' => 'TEST-AZI500-001', 'exp' => '2028-03-31', 'mrp' => 71.00, 'cost' => 50.00, 'price' => 63.00, 'stock' => 160]]],
                ['code' => 'DAV-TEST-0028', 'barcode' => '8900000000028', 'name' => 'Amoxicillin 500 Capsule', 'composition' => 'Amoxicillin 500 mg', 'pack' => '1x10 Capsules', 'gst' => 12.00, 'rack' => 'Rack G-4', 'comp_id' => $c2->id, 'batches' => [['no' => 'TEST-AMO-001', 'exp' => '2028-09-30', 'mrp' => 68.00, 'cost' => 48.00, 'price' => 60.00, 'stock' => 230]]],
                ['code' => 'DAV-TEST-0029', 'barcode' => '8900000000029', 'name' => 'Cefixime 200 Tablet', 'composition' => 'Cefixime 200 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack H-1', 'comp_id' => $c4->id, 'batches' => [['no' => 'TEST-CEF-001', 'exp' => '2028-02-28', 'mrp' => 105.00, 'cost' => 78.00, 'price' => 94.00, 'stock' => 170]]],
                ['code' => 'DAV-TEST-0030', 'barcode' => '8900000000030', 'name' => 'Paracetamol 650 Tablet', 'composition' => 'Paracetamol 650 mg', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack H-2', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-PCM-001', 'exp' => '2029-01-31', 'mrp' => 32.00, 'cost' => 22.00, 'price' => 28.00, 'stock' => 500]]],
                ['code' => 'DAV-TEST-0031', 'barcode' => '8900000000031', 'name' => 'Ibuprofen 400 Tablet', 'composition' => 'Ibuprofen 400 mg', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack H-3', 'comp_id' => $c6->id, 'batches' => [['no' => 'TEST-IBU-001', 'exp' => '2028-08-31', 'mrp' => 18.00, 'cost' => 11.00, 'price' => 15.00, 'stock' => 310]]],
                ['code' => 'DAV-TEST-0032', 'barcode' => '8900000000032', 'name' => 'Diclofenac 50 Tablet', 'composition' => 'Diclofenac Sodium 50 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack H-4', 'comp_id' => $c10->id, 'batches' => [['no' => 'TEST-DIC-001', 'exp' => '2028-05-31', 'mrp' => 24.00, 'cost' => 15.00, 'price' => 20.00, 'stock' => 260]]],
                ['code' => 'DAV-TEST-0033', 'barcode' => '8900000000033', 'name' => 'Aceclofenac 100 Tablet', 'composition' => 'Aceclofenac 100 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack I-1', 'comp_id' => $c8->id, 'batches' => [['no' => 'TEST-ACE-001', 'exp' => '2028-11-30', 'mrp' => 45.00, 'cost' => 30.00, 'price' => 39.00, 'stock' => 290]]],
                ['code' => 'DAV-TEST-0034', 'barcode' => '8900000000034', 'name' => 'Mupirocin Ointment 5g', 'composition' => 'Mupirocin 2% w/w', 'pack' => '1 Tube (5g)', 'gst' => 12.00, 'rack' => 'Rack I-2', 'comp_id' => $c1->id, 'batches' => [['no' => 'TEST-MUP-001', 'exp' => '2028-04-30', 'mrp' => 125.00, 'cost' => 90.00, 'price' => 110.00, 'stock' => 120]]],
                ['code' => 'DAV-TEST-0035', 'barcode' => '8900000000035', 'name' => 'Clotrimazole Cream 15g', 'composition' => 'Clotrimazole 1% w/w', 'pack' => '1 Tube (15g)', 'gst' => 12.00, 'rack' => 'Rack I-3', 'comp_id' => $c5->id, 'batches' => [['no' => 'TEST-CLO-001', 'exp' => '2028-07-31', 'mrp' => 75.00, 'cost' => 52.00, 'price' => 65.00, 'stock' => 140]]],
                ['code' => 'DAV-TEST-0036', 'barcode' => '8900000000036', 'name' => 'Ketoconazole Shampoo 100ml', 'composition' => 'Ketoconazole 2% w/v', 'pack' => '1 Bottle (100ml)', 'gst' => 18.00, 'rack' => 'Rack I-4', 'comp_id' => $c7->id, 'batches' => [['no' => 'TEST-KET-001', 'exp' => '2028-10-31', 'mrp' => 240.00, 'cost' => 175.00, 'price' => 210.00, 'stock' => 110]]],
                ['code' => 'DAV-TEST-0037', 'barcode' => '8900000000037', 'name' => 'Pantoprazole 40 Tablet', 'composition' => 'Pantoprazole Sodium 40 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack J-1', 'comp_id' => $c9->id, 'batches' => [['no' => 'TEST-PAN40-001', 'exp' => '2028-12-31', 'mrp' => 95.00, 'cost' => 68.00, 'price' => 84.00, 'stock' => 270]]],
                ['code' => 'DAV-TEST-0038', 'barcode' => '8900000000038', 'name' => 'Vitamin D3 Sachet 60K', 'composition' => 'Cholecalciferol 60000 IU', 'pack' => '1 Sachet (1g)', 'gst' => 12.00, 'rack' => 'Rack J-2', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-VITD3-001', 'exp' => '2029-03-31', 'mrp' => 42.00, 'cost' => 28.00, 'price' => 36.00, 'stock' => 350]]],
                ['code' => 'DAV-TEST-0039', 'barcode' => '8900000000039', 'name' => 'Calcium + Vitamin D3 Tablet', 'composition' => 'Calcium Carbonate 500 mg + Vitamin D3 250 IU', 'pack' => '1x15 Tablets', 'gst' => 12.00, 'rack' => 'Rack J-3', 'comp_id' => $c6->id, 'batches' => [['no' => 'TEST-CALD3-001', 'exp' => '2028-09-30', 'mrp' => 115.00, 'cost' => 80.00, 'price' => 100.00, 'stock' => 280]]],
                ['code' => 'DAV-TEST-0040', 'barcode' => '8900000000040', 'name' => 'Iron + Folic Acid Tablet', 'composition' => 'Ferrous Ascorbate 100 mg + Folic Acid 1.5 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack J-4', 'comp_id' => $c2->id, 'batches' => [['no' => 'TEST-FEFA-001', 'exp' => '2028-06-30', 'mrp' => 98.00, 'cost' => 70.00, 'price' => 85.00, 'stock' => 320]]],
                ['code' => 'DAV-TEST-0041', 'barcode' => '8900000000041', 'name' => 'Multivitamin Tablets', 'composition' => 'Multivitamins + Multiminerals Formulation', 'pack' => '1x15 Tablets', 'gst' => 18.00, 'rack' => 'Rack K-1', 'comp_id' => $c10->id, 'batches' => [['no' => 'TEST-MULTI-001', 'exp' => '2029-02-28', 'mrp' => 145.00, 'cost' => 100.00, 'price' => 125.00, 'stock' => 400]]],
                ['code' => 'DAV-TEST-0042', 'barcode' => '8900000000042', 'name' => 'Vitamin B12 Sublingual', 'composition' => 'Methylcobalamin 1500 mcg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack K-2', 'comp_id' => $c8->id, 'batches' => [['no' => 'TEST-VITB12-001', 'exp' => '2028-11-30', 'mrp' => 130.00, 'cost' => 92.00, 'price' => 112.00, 'stock' => 260]]],
                ['code' => 'DAV-TEST-0043', 'barcode' => '8900000000043', 'name' => 'Loratadine 10 Tablet', 'composition' => 'Loratadine 10 mg', 'pack' => '1x10 Tablets', 'gst' => 12.00, 'rack' => 'Rack K-3', 'comp_id' => $c4->id, 'batches' => [['no' => 'TEST-LOR-001', 'exp' => '2028-05-31', 'mrp' => 40.00, 'cost' => 26.00, 'price' => 34.00, 'stock' => 210]]],
                ['code' => 'DAV-TEST-0044', 'barcode' => '8900000000044', 'name' => 'Famotidine 20 Tablet', 'composition' => 'Famotidine 20 mg', 'pack' => '1x14 Tablets', 'gst' => 12.00, 'rack' => 'Rack K-4', 'comp_id' => $c1->id, 'batches' => [['no' => 'TEST-FAM-001', 'exp' => '2028-08-31', 'mrp' => 16.00, 'cost' => 10.00, 'price' => 14.00, 'stock' => 180]]],
                ['code' => 'DAV-TEST-0045', 'barcode' => '8900000000045', 'name' => 'ORS Lemon Drink', 'composition' => 'Electrolyte Rehydration Solution Lemon Flavor', 'pack' => '1 Pack (200ml)', 'gst' => 12.00, 'rack' => 'Rack L-1', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-ORSL-001', 'exp' => '2028-01-31', 'mrp' => 35.00, 'cost' => 24.00, 'price' => 30.00, 'stock' => 300]]],
                ['code' => 'DAV-TEST-0046', 'barcode' => '8900000000046', 'name' => 'Antacid Suspension', 'composition' => 'Aluminium Hydroxide + Magnesium Hydroxide + Simethicone', 'pack' => '1 Bottle (170ml)', 'gst' => 12.00, 'rack' => 'Rack L-2', 'comp_id' => $c5->id, 'batches' => [['no' => 'TEST-ANT-001', 'exp' => '2028-07-31', 'mrp' => 110.00, 'cost' => 78.00, 'price' => 95.00, 'stock' => 160]]],
                ['code' => 'DAV-TEST-0047', 'barcode' => '8900000000047', 'name' => 'Cough Syrup', 'composition' => 'Dextromethorphan HBr + Chlorpheniramine + Phenylephrine', 'pack' => '1 Bottle (100ml)', 'gst' => 12.00, 'rack' => 'Rack L-3', 'comp_id' => $c7->id, 'batches' => [['no' => 'TEST-COU-001', 'exp' => '2028-10-31', 'mrp' => 92.00, 'cost' => 64.00, 'price' => 80.00, 'stock' => 190]]],
                ['code' => 'DAV-TEST-0048', 'barcode' => '8900000000048', 'name' => 'Salbutamol Inhaler', 'composition' => 'Salbutamol 100 mcg per actuation', 'pack' => '1 Inhaler (200 MD)', 'gst' => 12.00, 'rack' => 'Rack L-4', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-SAL-001', 'exp' => '2028-04-30', 'mrp' => 150.00, 'cost' => 110.00, 'price' => 135.00, 'stock' => 100]]],
                ['code' => 'DAV-TEST-0049', 'barcode' => '8900000000049', 'name' => 'Budesonide Respules', 'composition' => 'Budesonide 0.5 mg / 2ml', 'pack' => '1x5 Respules', 'gst' => 12.00, 'rack' => 'Rack M-1', 'comp_id' => $c3->id, 'batches' => [['no' => 'TEST-BUD-001', 'exp' => '2028-09-30', 'mrp' => 135.00, 'cost' => 98.00, 'price' => 120.00, 'stock' => 130]]],
                ['code' => 'DAV-TEST-0050', 'barcode' => '8900000000050', 'name' => 'Ambroxol Syrup', 'composition' => 'Ambroxol Hydrochloride 30 mg / 5ml', 'pack' => '1 Bottle (100ml)', 'gst' => 12.00, 'rack' => 'Rack M-2', 'comp_id' => $c9->id, 'batches' => [['no' => 'TEST-AMB-001', 'exp' => '2028-11-30', 'mrp' => 80.00, 'cost' => 56.00, 'price' => 70.00, 'stock' => 170]]],
            ];

            foreach ($items as $item) {
                // Ensure unique product_code across multi-tenant accounts
                $baseCode = $item['code'];
                $pCode = Product::where('product_code', $baseCode)->exists() ? "{$baseCode}-U{$user->id}" : $baseCode;

                $product = Product::create([
                    'product_code' => $pCode,
                    'name' => $item['name'],
                    'composition' => $item['composition'],
                    'company_id' => $item['comp_id'],
                    'hsn_code' => $item['barcode'],
                    'schedule' => 'OTC',
                    'unit' => 'Strip',
                    'pack_size' => $item['pack'],
                    'selling_unit' => 'Strip',
                    'units_per_pack' => 10,
                    'gst_rate' => $item['gst'],
                    'min_stock_level' => 10,
                    'max_stock_level' => 500,
                    'rack_number' => $item['rack'],
                    'status' => 'active',
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);

                foreach ($item['batches'] as $b) {
                    Batch::create([
                        'product_id' => $product->id,
                        'batch_no' => $b['no'],
                        'mfg_date' => '2025-01-01',
                        'expiry_date' => $b['exp'],
                        'purchase_rate' => $b['cost'],
                        'mrp' => $b['mrp'],
                        'selling_price' => $b['price'],
                        'stock_qty' => $b['stock'],
                        'status' => 'active',
                        'created_by' => $user->id,
                        'updated_by' => $user->id,
                    ]);
                }
            }

            // Seed 5 Test Patients
            $patients = [
                ['name' => 'Jonty Test', 'phone' => '9000000001'],
                ['name' => 'Rahul Test', 'phone' => '9000000002'],
                ['name' => 'Amit Test', 'phone' => '9000000003'],
                ['name' => 'Priya Test', 'phone' => '9000000004'],
                ['name' => 'Neha Test', 'phone' => '9000000005'],
            ];

            foreach ($patients as $pat) {
                Customer::create([
                    'name' => $pat['name'],
                    'phone' => $pat['phone'],
                    'gender' => 'Male',
                    'age' => 30,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            }
        });

        return true;
    }
}
