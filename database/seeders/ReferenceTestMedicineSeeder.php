<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Batch;

class ReferenceTestMedicineSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            // 1. SAFELY CLEAN OLD TEST PRODUCTS AND BATCHES
            $oldTestProducts = Product::where('product_code', 'LIKE', 'DAV-TEST-%')
                ->orWhere('product_code', 'LIKE', 'REF-TEST-%')
                ->get();

            $deletedProductsCount = 0;
            $inactivatedProductsCount = 0;
            $deletedBatchesCount = 0;

            foreach ($oldTestProducts as $p) {
                // Check foreign key references in completed bills or transactions
                $hasBillItems = DB::table('bill_items')->where('product_id', $p->id)->exists();
                $hasPurchaseItems = DB::table('purchase_items')->where('product_id', $p->id)->exists();
                $hasStockAdjustments = DB::table('stock_adjustments')->where('product_id', $p->id)->exists();

                if ($hasBillItems || $hasPurchaseItems || $hasStockAdjustments) {
                    // Preserve historical integrity: Mark inactive instead of hard deleting
                    $p->update(['status' => 'inactive']);
                    $inactivatedProductsCount++;
                } else {
                    // Safe to hard delete test batches & product
                    $deletedBatchesCount += Batch::where('product_id', $p->id)->delete();
                    $p->delete();
                    $deletedProductsCount++;
                }
            }

            // 2. REFERENCE MEDICINE TEST DATASET (FROM SUPPLIED REFERENCE LIST)
            $referenceItems = [
                [
                    'code' => 'REF-TEST-0001',
                    'name' => 'Amlosky AT 5/25 Tablet',
                    'composition' => 'Amlodipine 5mg + Atenolol 25mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 5.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-AMLAT-01',
                            'expiry_date' => '2028-12-31',
                            'mrp' => 7.50,
                            'selling_price' => 7.125, // 5% disc from 7.50
                            'stock_qty' => 200,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0002',
                    'name' => 'Ark a dex Tablet',
                    'composition' => 'Dexamethasone 0.5mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 10.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ARK-01',
                            'expiry_date' => '2028-04-30',
                            'mrp' => 2.50,
                            'selling_price' => 2.25, // 10% disc
                            'stock_qty' => 150,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0003',
                    'name' => 'Atosky 10 Tablet',
                    'composition' => 'Atorvastatin 10mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 15.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ATO10-01',
                            'expiry_date' => '2028-06-30',
                            'mrp' => 6.50,
                            'selling_price' => 5.525, // 15% disc
                            'stock_qty' => 300,
                        ],
                        [
                            'batch_no' => 'B-ATO10-02',
                            'expiry_date' => '2029-03-31',
                            'mrp' => 6.80,
                            'selling_price' => 5.78, // 15% disc
                            'stock_qty' => 150,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0004',
                    'name' => 'Atosky 20 Tablet',
                    'composition' => 'Atorvastatin 20mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 20.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ATO20-01',
                            'expiry_date' => '2028-08-31',
                            'mrp' => 12.00,
                            'selling_price' => 9.60, // 20% disc
                            'stock_qty' => 250,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0005',
                    'name' => 'Atosky 40 Tablet',
                    'composition' => 'Atorvastatin 40mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 25.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ATO40-01',
                            'expiry_date' => '2028-10-31',
                            'mrp' => 21.00,
                            'selling_price' => 15.75, // 25% disc
                            'stock_qty' => 180,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0006',
                    'name' => 'Atosky A 75 Capsule',
                    'composition' => 'Atorvastatin 10mg + Aspirin 75mg',
                    'pack_size' => '1x10 Capsules',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 30.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ATOA75-01',
                            'expiry_date' => '2028-05-31',
                            'mrp' => 8.50,
                            'selling_price' => 5.95, // 30% disc
                            'stock_qty' => 220,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0007',
                    'name' => 'Atosky Gold 10 Capsule',
                    'composition' => 'Atorvastatin 10mg + Clopidogrel 75mg + Aspirin 75mg',
                    'pack_size' => '1x10 Capsules',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H1',
                    'discount_pct' => 35.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-ATOG10-01',
                            'expiry_date' => '2028-11-30',
                            'mrp' => 14.50,
                            'selling_price' => 9.425, // 35% disc
                            'stock_qty' => 190,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0008',
                    'name' => 'Bisoday 2.5 Tablet',
                    'composition' => 'Bisoprolol Fumarate 2.5mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 40.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-BIS25-01',
                            'expiry_date' => '2028-03-31',
                            'mrp' => 4.20,
                            'selling_price' => 2.52, // 40% disc
                            'stock_qty' => 260,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0009',
                    'name' => 'Bisoday 5 Tablet',
                    'composition' => 'Bisoprolol Fumarate 5mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 45.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-BIS5-01',
                            'expiry_date' => '2028-07-31',
                            'mrp' => 7.80,
                            'selling_price' => 4.29, // 45% disc
                            'stock_qty' => 210,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0010',
                    'name' => 'Bisoday T5/40 Tablet',
                    'composition' => 'Bisoprolol 5mg + Telmisartan 40mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 50.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-BIST540-01',
                            'expiry_date' => '2028-09-30',
                            'mrp' => 11.50,
                            'selling_price' => 5.75, // 50% disc
                            'stock_qty' => 170,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0011',
                    'name' => 'Cilidax 20/12.5 Tablet',
                    'composition' => 'Cilnidipine 20mg + Chlorthalidone 12.5mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 5.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-CIL20-01',
                            'expiry_date' => '2028-12-31',
                            'mrp' => 9.80,
                            'selling_price' => 9.31, // 5% disc
                            'stock_qty' => 240,
                        ]
                    ]
                ],
                [
                    'code' => 'REF-TEST-0012',
                    'name' => 'Cilidax T 40 Tablet',
                    'composition' => 'Cilnidipine 10mg + Telmisartan 40mg',
                    'pack_size' => '1x10 Tablets',
                    'units_per_pack' => 10,
                    'gst_rate' => 12.0,
                    'drug_class' => 'H',
                    'discount_pct' => 10.0,
                    'batches' => [
                        [
                            'batch_no' => 'B-CILT40-01',
                            'expiry_date' => '2029-01-31',
                            'mrp' => 10.50,
                            'selling_price' => 9.45, // 10% disc
                            'stock_qty' => 280,
                        ]
                    ]
                ],
            ];

            $insertedProductsCount = 0;
            $insertedBatchesCount = 0;

            foreach ($referenceItems as $itemData) {
                // Upsert Product with Duplicate Protection
                $product = Product::updateOrCreate(
                    ['product_code' => $itemData['code']],
                    [
                        'name' => $itemData['name'],
                        'composition' => $itemData['composition'],
                        'pack_size' => $itemData['pack_size'],
                        'units_per_pack' => $itemData['units_per_pack'],
                        'gst_rate' => $itemData['gst_rate'],
                        'rack_number' => 'Rack-1',
                        'status' => 'active',
                        'drug_class' => $itemData['drug_class'],
                    ]
                );
                $insertedProductsCount++;

                foreach ($itemData['batches'] as $bData) {
                    Batch::updateOrCreate(
                        ['product_id' => $product->id, 'batch_no' => $bData['batch_no']],
                        [
                            'expiry_date' => $bData['expiry_date'],
                            'mrp' => $bData['mrp'],
                            'selling_price' => $bData['selling_price'],
                            'purchase_rate' => round($bData['mrp'] * 0.7, 2),
                            'stock_qty' => $bData['stock_qty'],
                            'status' => 'active',
                        ]
                    );
                    $insertedBatchesCount++;
                }
            }

            $this->command->info("Seeding completed successfully!");
            $this->command->info("Deleted Old Test Products: {$deletedProductsCount}");
            $this->command->info("Inactivated Old Referenced Products: {$inactivatedProductsCount}");
            $this->command->info("Deleted Old Batches: {$deletedBatchesCount}");
            $this->command->info("Seeded Reference Products: {$insertedProductsCount}");
            $this->command->info("Seeded Reference Batches: {$insertedBatchesCount}");
        });
    }
}
