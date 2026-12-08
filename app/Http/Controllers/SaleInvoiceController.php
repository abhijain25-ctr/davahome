<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Product;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\BillReturn;
use App\Models\BillReturnItem;
use App\Models\Prescription;
use App\Models\LocationStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SaleInvoiceController extends Controller
{
    /**
     * Get account owner ID helper
     */
    protected static function getAccountOwnerId($user)
    {
        if (!$user) return 1;
        if (isset($user->account_owner_id) && $user->account_owner_id) {
            return $user->account_owner_id;
        }
        return $user->id;
    }

    /**
     * Generate unique sequential invoice number
     */
    public static function generateNextInvoiceNumber()
    {
        $todayStr = Carbon::now('Asia/Kolkata')->format('Ymd');
        $prefix = 'INV-' . $todayStr . '-';

        $latestBillToday = Bill::where('bill_no', 'LIKE', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latestBillToday && preg_match('/-(\d{4})$/', $latestBillToday->bill_no, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $maxId = Bill::max('id') ?: 0;
            $seq = $maxId + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * GET /sale-invoice/api/next-number
     */
    public function getNextInvoiceNumberApi()
    {
        return response()->json([
            'success' => true,
            'invoice_number' => self::generateNextInvoiceNumber()
        ]);
    }

    /**
     * GET /sale-invoice & GET /billing
     */
    public function index()
    {
        $products = Product::where('status', 'active')
            ->select('id', 'name', 'product_name', 'product_code', 'salt_composition', 'composition', 'pack_size', 'mrp', 'price', 'gst_rate', 'location', 'drug_class', 'schedule')
            ->limit(100)
            ->get();

        $customers = Customer::select('id', 'name', 'mobile', 'phone')
            ->limit(50)
            ->get();

        $doctors = Doctor::select('id', 'name', 'qualification', 'registration_no', 'hospital_name', 'phone')
            ->limit(100)
            ->get();

        $invoiceNumber = self::generateNextInvoiceNumber();
        $currentDateTime = Carbon::now('Asia/Kolkata')->format('d/m/Y h:i:s A');

        return view('modules.billing.sale_invoice', compact('products', 'customers', 'doctors', 'invoiceNumber', 'currentDateTime'));
    }

    /**
    /**
     * GET /sale-invoice/search/medicines
     */
    public function searchMedicines(Request $request)
    {
        try {
            $query = trim($request->input('q', $request->input('query', '')));
            $mode = strtolower(trim($request->input('mode', 'smart'))); // smart, product, salt, generic, code, barcode, batch
            $user = Auth::user();
            $outletId = $user ? ($user->outlet_id ?: 1) : 1;

            $dbQuery = Product::query()->where('status', 'active');

            if (!empty($query)) {
                $like = "%{$query}%";
                if ($mode === 'salt' || $mode === 'generic') {
                    $dbQuery->where(function($q) use ($like) {
                        $q->where('composition', 'LIKE', $like)
                          ->orWhere('name', 'LIKE', $like)
                          ->orWhere('product_code', 'LIKE', $like);
                    });
                    $dbQuery->orderByRaw("CASE WHEN composition LIKE ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END", [$like, $like]);
                } elseif ($mode === 'code') {
                    $dbQuery->where(function($q) use ($query, $like) {
                        $q->where('product_code', '=', $query)
                          ->orWhere('product_code', 'LIKE', $like)
                          ->orWhere('hsn_code', 'LIKE', $like);
                    });
                } elseif ($mode === 'barcode') {
                    $dbQuery->where(function($q) use ($query, $like) {
                        $q->where('product_code', '=', $query)
                          ->orWhere('hsn_code', '=', $query)
                          ->orWhere('name', 'LIKE', $like);
                    });
                } elseif ($mode === 'batch') {
                    $dbQuery->whereHas('batches', function($bq) use ($query, $like) {
                        $bq->where('batch_no', '=', $query)
                          ->orWhere('batch_no', 'LIKE', $like);
                    });
                } else {
                    // SMART AUTO-DETECT MODE (DEFAULT)
                    $dbQuery->where(function($q) use ($query, $like) {
                        $q->where('product_code', '=', $query)
                          ->orWhere('hsn_code', '=', $query)
                          ->orWhere('name', 'LIKE', $like)
                          ->orWhere('composition', 'LIKE', $like)
                          ->orWhere('product_code', 'LIKE', $like)
                          ->orWhereHas('batches', fn($bq) => $bq->where('batch_no', 'LIKE', $like));
                    });
                    $dbQuery->orderByRaw("
                        CASE 
                            WHEN product_code = ? THEN 0
                            WHEN hsn_code = ? THEN 1
                            WHEN name LIKE ? THEN 2
                            WHEN composition LIKE ? THEN 3
                            ELSE 4
                        END
                    ", [$query, $query, $like, $like]);
                }
            }

            $products = $dbQuery->limit(30)->get()->map(function($p) use ($outletId) {
                // Location-scoped stock query
                $storeStock = LocationStock::whereIn('batch_id', function($bq) use ($p) {
                    $bq->select('id')->from('batches')
                       ->where('product_id', $p->id)
                       ->where('is_active', true)
                       ->whereDate('expiry_date', '>=', now()->startOfDay());
                })->where('outlet_id', $outletId)->sum('physical_qty');

                // Physical location for FEFO batch
                $lsRow = LocationStock::where('outlet_id', $outletId)
                    ->whereHas('batch', function($bq) use ($p) {
                        $bq->where('product_id', $p->id)
                           ->where('is_active', true)
                           ->whereDate('expiry_date', '>=', now()->startOfDay());
                    })
                    ->where('physical_qty', '>', 0)
                    ->with('batch')
                    ->first();

                $rack = null;
                $shelf = null;
                $bin = null;
                $isLocked = false;
                $locDisplay = "Location Not Assigned";

                if ($lsRow && (!empty($lsRow->rack) || !empty($lsRow->shelf))) {
                    $rack = $lsRow->rack;
                    $shelf = $lsRow->shelf;
                    $bin = $lsRow->bin;
                    $isLocked = (bool) $lsRow->is_location_locked;
                    $locDisplay = $lsRow->physical_location_display;
                }

                $schedule = strtoupper($p->schedule ?? $p->drug_class ?? 'OTC');

                return [
                    'id' => $p->id,
                    'name' => $p->product_name ?? $p->name,
                    'product_name' => $p->product_name ?? $p->name,
                    'product_code' => $p->product_code ?? ('PRD-' . $p->id),
                    'composition' => $p->salt_composition ?? $p->composition ?? '',
                    'pack_size' => $p->pack_size ?? '1x10 Tablets',
                    'units_per_pack' => $p->units_per_pack,
                    'mrp' => (float) ($p->mrp ?? 100),
                    'price' => (float) ($p->price ?? $p->mrp ?? 100),
                    'gst_rate' => (float) ($p->gst_rate ?? 12),
                    'rack' => $rack ?: 'Location Not Assigned',
                    'shelf' => $shelf ?: 'Location Not Assigned',
                    'bin' => $bin,
                    'is_location_locked' => $isLocked,
                    'location_display' => $locDisplay,
                    'location' => $locDisplay !== "Location Not Assigned" ? $locDisplay : ($p->location ?? 'Location Not Assigned'),
                    'drug_class' => $schedule,
                    'schedule' => $schedule,
                    'is_prescription_required' => (bool) ($p->is_prescription_required || in_array($schedule, ['H', 'H1', 'X', 'RX'])),
                    'store_stock' => (int) $storeStock,
                ];
            });

            return response()->json(['success' => true, 'medicines' => $products, 'products' => $products]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController searchMedicines error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'medicines' => []], 500);
        }
    }

    /**
     * HANDS-FREE BARCODE AUTO-ADD & FEFO LOOKUP API
     * GET /sale-invoice/search/barcode-scan
     */
    public function barcodeScan(Request $request)
    {
        try {
            $rawQuery = trim($request->input('barcode', $request->input('q', $request->input('query', ''))));
            // Strip scanner noise whitespace
            $query = preg_replace('/[^\w\-\.\/]/', '', $rawQuery);

            if (empty($query)) {
                return response()->json([
                    'success' => false,
                    'reason' => 'EMPTY',
                    'message' => 'Please scan or type a valid barcode.'
                ], 400);
            }

            $user = Auth::user();
            $outletId = $user ? ($user->outlet_id ?: 1) : 1;
            $now = Carbon::now()->startOfDay();

            // 1. Check Product by exact barcode / product_code / hsn_code
            $product = Product::where('status', 'active')
                ->where(function($q) use ($query) {
                    $q->where('product_code', '=', $query)
                      ->orWhere('hsn_code', '=', $query)
                      ->orWhere('name', '=', $query);
                })->first();

            // 2. Check if query matches a Batch batch_no
            $batchMatch = null;
            if (!$product) {
                $batchMatch = Batch::where('batch_no', '=', $query)
                    ->where('is_active', true)
                    ->first();
                if ($batchMatch) {
                    $product = Product::where('id', $batchMatch->product_id)->where('status', 'active')->first();
                }
            }

            // 3. Fallback partial code search
            if (!$product) {
                $product = Product::where('status', 'active')
                    ->where(function($q) use ($query) {
                        $q->where('product_code', 'LIKE', "%{$query}%")
                          ->orWhere('hsn_code', 'LIKE', "%{$query}%");
                    })->first();
            }

            if (!$product) {
                // Check if product exists but is inactive
                $inactiveProduct = Product::where(function($q) use ($query) {
                    $q->where('product_code', '=', $query)
                      ->orWhere('hsn_code', '=', $query)
                      ->orWhere('name', '=', $query);
                })->where('status', '!=', 'active')->first();

                if ($inactiveProduct) {
                    return response()->json([
                        'success' => false,
                        'reason' => 'INACTIVE',
                        'message' => "Product '{$inactiveProduct->name}' is currently inactive and cannot be billed."
                    ], 422);
                }

                return response()->json([
                    'success' => false,
                    'reason' => 'NOT_FOUND',
                    'message' => "Barcode '{$query}' not found in medicine catalog."
                ], 404);
            }

            // 4. Fetch FEFO sellable batches for this product & outlet
            $batchModels = Batch::where('product_id', $product->id)
                ->where('is_active', true)
                ->whereDate('expiry_date', '>=', $now)
                ->orderBy('expiry_date', 'asc')
                ->get();

            $sellableBatches = [];
            foreach ($batchModels as $b) {
                $physicalStock = $b->getStockForOutlet($outletId);
                $availableStock = $b->getAvailableForOutlet($outletId);
                if ($physicalStock > 0 && $availableStock > 0) {
                    $mrpVal = (float) $b->mrp;
                    $priceVal = (float) ($b->selling_price ?? $b->mrp);
                    $discPct = ($mrpVal > 0 && $priceVal < $mrpVal) ? round((($mrpVal - $priceVal) / $mrpVal) * 100, 2) : (float) ($b->discount_percent ?? 0);

                    $ls = LocationStock::where('batch_id', $b->id)->where('outlet_id', $outletId)->first();
                    $rackVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->rack : null;
                    $shelfVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->shelf : null;
                    $binVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->bin : null;
                    $isLocked = $ls ? (bool) $ls->is_location_locked : false;
                    $locDisplay = (!empty($rackVal) || !empty($shelfVal)) 
                        ? "Rack: " . ($rackVal ?: 'Unassigned') . " | Shelf: " . ($shelfVal ?: 'Unassigned')
                        : "Location Not Assigned";

                    $sellableBatches[] = [
                        'id' => $b->id,
                        'batch_no' => $b->batch_no,
                        'expiry' => $b->expiry_date ? Carbon::parse($b->expiry_date)->format('Y-m-d') : '2028-12-31',
                        'mrp' => $mrpVal,
                        'price' => $priceVal,
                        'discount_percent' => $discPct,
                        'stock_qty' => (int) $physicalStock,
                        'available_qty' => (int) $availableStock,
                        'rack' => $rackVal ?: 'Location Not Assigned',
                        'shelf' => $shelfVal ?: 'Location Not Assigned',
                        'bin' => $binVal,
                        'is_location_locked' => $isLocked,
                        'location_display' => $locDisplay,
                    ];
                }
            }

            if (empty($sellableBatches)) {
                return response()->json([
                    'success' => false,
                    'reason' => 'OUT_OF_STOCK',
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'product_code' => $product->product_code,
                    ],
                    'message' => "No sellable stock (expired or 0 stock) available for '{$product->name}'."
                ], 422);
            }

            $schedule = strtoupper($product->schedule ?? $product->drug_class ?? 'OTC');
            $requiresRx = (bool) ($product->is_prescription_required || in_array($schedule, ['H', 'H1', 'X', 'RX']));

            $productData = [
                'id' => $product->id,
                'name' => $product->product_name ?? $product->name,
                'product_name' => $product->product_name ?? $product->name,
                'product_code' => $product->product_code ?? ('PRD-' . $product->id),
                'composition' => $product->salt_composition ?? $product->composition ?? '',
                'pack_size' => $product->pack_size ?? '1x10 Tablets',
                'units_per_pack' => $product->units_per_pack,
                'mrp' => (float) ($product->mrp ?? 100),
                'price' => (float) ($product->price ?? $product->mrp ?? 100),
                'gst_rate' => (float) ($product->gst_rate ?? 12),
                'location' => $sellableBatches[0]['location_display'] ?? "Location Not Assigned",
                'drug_class' => $schedule,
                'schedule' => $schedule,
                'is_prescription_required' => $requiresRx,
                'requires_prescription' => $requiresRx,
            ];

            // If a specific batch was matched directly by batch_no:
            if ($batchMatch) {
                $matchedBatchData = null;
                foreach ($sellableBatches as $sb) {
                    if ($sb['id'] === $batchMatch->id) {
                        $matchedBatchData = $sb;
                        break;
                    }
                }
                if ($matchedBatchData) {
                    return response()->json([
                        'success' => true,
                        'auto_add' => true,
                        'product' => $productData,
                        'batch' => $matchedBatchData,
                        'requires_prescription' => $requiresRx,
                        'message' => "Scanned batch '{$batchMatch->batch_no}' of '{$product->name}' auto-added.",
                    ]);
                }
            }

            // If multiple sellable batches exist with DIFFERENT prices, require manual batch selection for pricing safety
            $uniquePrices = array_unique(array_column($sellableBatches, 'price'));
            if (count($sellableBatches) > 1 && count($uniquePrices) > 1) {
                return response()->json([
                    'success' => true,
                    'auto_add' => false,
                    'requires_batch_selection' => true,
                    'product' => $productData,
                    'batches' => $sellableBatches,
                    'requires_prescription' => $requiresRx,
                    'message' => "Multiple batches with different prices found for '{$product->name}'. Please select batch.",
                ]);
            }

            // Auto-select FEFO batch (first element in sorted array)
            $fefoBatch = $sellableBatches[0];

            return response()->json([
                'success' => true,
                'auto_add' => true,
                'product' => $productData,
                'batch' => $fefoBatch,
                'requires_prescription' => $requiresRx,
                'message' => "'{$product->name}' (Batch: {$fefoBatch['batch_no']}) auto-added.",
            ]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController barcodeScan error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /sale-invoice/search/customers
     */
    public function searchCustomers(Request $request)
    {
        try {
            $q = trim($request->input('q', $request->input('query', '')));
            $cleanPhone = preg_replace('/\D/', '', $q);

            $query = Customer::query()->with(['group', 'tags']);
            if (!empty($q)) {
                $query->where(function ($sub) use ($q, $cleanPhone) {
                    $sub->where('name', 'LIKE', "%{$q}%");
                    if (!empty($cleanPhone)) {
                        $sub->orWhere('phone', 'LIKE', "%{$cleanPhone}%");
                    }
                    $sub->orWhere('phone', 'LIKE', "%{$q}%");
                });
            }

            $customers = $query->limit(20)->get()->map(function ($c) {
                $groupName = $c->group ? $c->group->name : null;
                $tagNames = $c->tags->pluck('name')->toArray();
                $segments = array_filter(array_merge($groupName ? [$groupName] : [], $tagNames));

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'mobile' => $c->phone,
                    'doctor_id' => $c->doctor_id,
                    'group_id' => $c->group_id,
                    'group_name' => $groupName,
                    'tags' => $tagNames,
                    'segmentation_summary' => !empty($segments) ? implode(' • ', $segments) : null,
                ];
            });

            return response()->json(['success' => true, 'customers' => $customers]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController searchCustomers error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'customers' => []], 500);
        }
    }

    /**
     * GET /sale-invoice/search/doctors
     */
    public function searchDoctors(Request $request)
    {
        try {
            $q = trim($request->input('q', $request->input('query', '')));

            $query = Doctor::where('status', 'active');
            if (!empty($q)) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'LIKE', "%{$q}%")
                        ->orWhere('qualification', 'LIKE', "%{$q}%")
                        ->orWhere('hospital_name', 'LIKE', "%{$q}%");
                });
            }

            $doctors = $query->limit(30)->get()->map(function ($d) {
                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'registration_no' => $d->registration_no ?? '',
                    'qualification' => $d->qualification ?? '',
                    'hospital_name' => $d->hospital_name ?? '',
                    'phone' => $d->phone ?? '',
                ];
            });

            return response()->json(['success' => true, 'doctors' => $doctors]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController searchDoctors error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'doctors' => []], 500);
        }
    }

    /**
     * FEFO BATCH SELECTION API (First Expire, First Out)
     * GET /sale-invoice/search/batches/{productId}
     */
    public function getBatches($productId)
    {
        try {
            $product = Product::find($productId);
            if (!$product) {
                return response()->json(['success' => false, 'message' => 'Product not found', 'batches' => []], 404);
            }

            $user = Auth::user();
            $outletId = $user ? ($user->outlet_id ?: 1) : 1;
            $now = Carbon::now()->startOfDay();

            // FEFO ORDERING: Sort non-expired, active batches by expiry_date ASC
            $batchModels = Batch::where('product_id', $productId)
                ->where('is_active', true)
                ->whereDate('expiry_date', '>=', $now)
                ->orderBy('expiry_date', 'asc')
                ->get();

            $batches = [];
            if ($batchModels->count() > 0) {
                foreach ($batchModels as $b) {
                    $mrpVal = (float) $b->mrp;
                    $priceVal = (float) ($b->selling_price ?? $b->mrp);
                    $discPct = ($mrpVal > 0 && $priceVal < $mrpVal) ? round((($mrpVal - $priceVal) / $mrpVal) * 100, 2) : (float) ($b->discount_percent ?? 0);

                    // LOCATION-SCOPED STOCK RESOLUTION
                    $storePhysical = $b->getStockForOutlet($outletId);
                    $storeAvailable = $b->getAvailableForOutlet($outletId);

                    $ls = LocationStock::where('batch_id', $b->id)->where('outlet_id', $outletId)->first();
                    $rackVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->rack : null;
                    $shelfVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->shelf : null;
                    $binVal = ($ls && (!empty($ls->rack) || !empty($ls->shelf))) ? $ls->bin : null;
                    $isLocked = $ls ? (bool) $ls->is_location_locked : false;
                    $locDisplay = (!empty($rackVal) || !empty($shelfVal)) 
                        ? "Rack: " . ($rackVal ?: 'Unassigned') . " | Shelf: " . ($shelfVal ?: 'Unassigned')
                        : "Location Not Assigned";

                    $batches[] = [
                        'id' => $b->id,
                        'batch_no' => $b->batch_no,
                        'expiry' => $b->expiry_date ? Carbon::parse($b->expiry_date)->format('Y-m-d') : '2028-12-31',
                        'mrp' => $mrpVal,
                        'price' => $priceVal,
                        'discount_percent' => $discPct,
                        'stock_qty' => (int) $storePhysical,
                        'available_qty' => (int) $storeAvailable,
                        'rack' => $rackVal ?: 'Location Not Assigned',
                        'shelf' => $shelfVal ?: 'Location Not Assigned',
                        'bin' => $binVal,
                        'is_location_locked' => $isLocked,
                        'location_display' => $locDisplay,
                    ];
                }
            } else {
                // Ensure a REAL valid Batch record in the database for foreign key integrity
                $mrp = $product->mrp ?? 100;
                $price = $product->price ?? $product->mrp ?? 100;
                $purRate = $product->purchase_rate ?? ($mrp * 0.7);

                $defaultBatch = Batch::firstOrCreate(
                    ['product_id' => $product->id, 'batch_no' => 'DEFAULT'],
                    [
                        'expiry_date' => '2028-12-31',
                        'purchase_rate' => $purRate,
                        'mrp' => $mrp,
                        'selling_price' => $price,
                        'stock_qty' => 100,
                        'status' => 'active',
                        'is_active' => true,
                    ]
                );

                $defaultBatch->incrementLocationStock($outletId, 100);

                $batches[] = [
                    'id' => $defaultBatch->id,
                    'batch_no' => $defaultBatch->batch_no,
                    'expiry' => '2028-12-31',
                    'mrp' => (float) $mrp,
                    'price' => (float) $price,
                    'stock_qty' => 100,
                    'available_qty' => 100,
                ];
            }

            return response()->json([
                'success' => true,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'schedule' => $product->schedule ?? 'OTC',
                'units_per_pack' => $product->units_per_pack,
                'batches' => $batches,
            ]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController getBatches error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'batches' => []], 500);
        }
    }

    /**
     * GENERIC SALT SUBSTITUTION ENGINE
     * GET /sale-invoice/substitutes/{productId}
     */
    public function getSubstitutesApi($productId)
    {
        try {
            $product = Product::findOrFail($productId);
            $composition = trim((string) ($product->composition ?? $product->salt_composition ?? ''));

            if (empty($composition)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No salt composition recorded for this product.',
                    'substitutes' => [],
                ]);
            }

            $user = Auth::user();
            $outletId = $user ? ($user->outlet_id ?: 1) : 1;

            // Find alternative active products sharing identical or matching salt composition
            $candidates = Product::where('id', '!=', $product->id)
                ->where('status', 'active')
                ->where(function ($q) use ($composition) {
                    $q->where('composition', 'LIKE', "%{$composition}%")
                      ->orWhere('salt_composition', 'LIKE', "%{$composition}%");
                })
                ->limit(10)
                ->get();

            $substitutes = [];
            foreach ($candidates as $cand) {
                $latestBatch = Batch::where('product_id', $cand->id)
                    ->where('is_active', true)
                    ->whereDate('expiry_date', '>=', now())
                    ->orderBy('expiry_date', 'asc')
                    ->first();

                $mrp = (float) ($latestBatch->mrp ?? $cand->mrp ?? 100);
                $sellingPrice = (float) ($latestBatch->selling_price ?? $cand->price ?? $mrp);
                $purRate = (float) ($latestBatch->purchase_rate ?? ($mrp * 0.7));

                $marginPct = ($sellingPrice > 0) ? round((($sellingPrice - $purRate) / $sellingPrice) * 100, 1) : 0;

                $storeStock = LocationStock::whereIn('batch_id', function($bq) use ($cand) {
                    $bq->select('id')->from('batches')->where('product_id', $cand->id)->where('is_active', true);
                })->where('outlet_id', $outletId)->sum('physical_qty');

                $substitutes[] = [
                    'id' => $cand->id,
                    'product_code' => $cand->product_code ?? "DAV-{$cand->id}",
                    'name' => $cand->name,
                    'company' => $cand->company ? $cand->company->name : 'Generic',
                    'composition' => $cand->composition,
                    'pack_size' => $cand->pack_size ?? '1x10 Tablets',
                    'mrp' => $mrp,
                    'selling_price' => $sellingPrice,
                    'stock_qty' => (int) $storeStock,
                    'margin_percent' => $marginPct,
                    'best_batch_id' => $latestBatch ? $latestBatch->id : null,
                ];
            }

            return response()->json([
                'success' => true,
                'target_product' => $product->name,
                'target_composition' => $composition,
                'substitutes' => $substitutes,
            ]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController getSubstitutesApi error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'substitutes' => []], 500);
        }
    }

    /**
     * STORE FINAL BILL ACTION: POST /sale-invoice/store
     */
    public function store(Request $request)
    {
        try {
            $status = $request->input('status', 'Completed') === 'Hold' ? 'Hold' : 'Completed';

            // Mandatory backend field validation for completed sales
            if ($status === 'Completed') {
                $custName = trim((string) $request->input('customer_name', ''));
                $custPhone = trim((string) $request->input('customer_phone', ''));
                $docName = trim((string) $request->input('doctor_name', ''));

                if (empty($custName)) {
                    return response()->json(['success' => false, 'message' => 'Customer name is required.'], 422);
                }
                if (empty($custPhone) || !preg_match('/^\d{10}$/', $custPhone)) {
                    return response()->json(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'], 422);
                }
            }

            $rawItems = $request->input('items', []);
            if (empty($rawItems)) {
                return response()->json(['success' => false, 'message' => 'Please add at least one medicine item before completing payment.'], 422);
            }

            // SCHEDULE H & H1 REGULATORY VALIDATION
            $hasRestrictedDrugs = false;
            foreach ($rawItems as $input) {
                $pId = (int) ($input['product_id'] ?? 0);
                if ($pId > 0) {
                    $prod = Product::find($pId);
                    if ($prod && in_array(strtoupper((string)$prod->schedule), ['H', 'H1', 'X'])) {
                        $hasRestrictedDrugs = true;
                        break;
                    }
                }
            }

            if ($status === 'Completed' && $hasRestrictedDrugs) {
                $docName = trim((string) $request->input('doctor_name', ''));
                if (empty($docName)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'STATUTORY COMPLIANCE: Prescribing Doctor Name is mandatory when dispensing Schedule H/H1 restricted drugs.'
                    ], 422);
                }
            }

            // Pre-transaction validation of products and batches
            foreach ($rawItems as $input) {
                $pId = (int) ($input['product_id'] ?? 0);
                if ($pId <= 0) {
                    return response()->json(['success' => false, 'message' => 'Invalid product selected.'], 422);
                }

                $product = Product::find($pId);
                if (!$product) {
                    return response()->json(['success' => false, 'message' => 'Selected product no longer exists.'], 422);
                }

                $bId = (int) ($input['batch_id'] ?? 0);
                if ($bId <= 0) {
                    return response()->json(['success' => false, 'message' => 'Invalid batch selected.'], 422);
                }

                $batch = Batch::find($bId);
                if (!$batch) {
                    return response()->json(['success' => false, 'message' => 'Selected batch no longer exists.'], 422);
                }

                if ((int) $batch->product_id !== (int) $product->id) {
                    return response()->json([
                        'success' => false,
                        'message' => "Selected batch does not belong to this product."
                    ], 422);
                }
            }

            return DB::transaction(function () use ($request, $status, $rawItems) {
                $user = Auth::user();
                $ownerId = self::getAccountOwnerId($user);
                $userOutletId = (int) ($user ? ($user->outlet_id ?: 1) : 1);

                $outlet = \App\Models\Outlet::find($userOutletId);
                if ($outlet && in_array(strtolower((string)$outlet->status), ['inactive', 'disabled', 'closed'])) {
                    throw new \Exception("POS billing is prohibited because outlet '{$outlet->store_name}' is inactive.");
                }

                // SAME BATCH MERGE RULE: Consolidate cart items by (product_id + batch_id)
                $consolidated = [];
                foreach ($rawItems as $input) {
                    $pId = (int) ($input['product_id'] ?? 0);
                    $bId = (int) ($input['batch_id'] ?? 0);
                    
                    $key = $pId . '_' . $bId;
                    $qty = max(1, (int) ($input['qty'] ?? $input['quantity'] ?? 1));

                    if (isset($consolidated[$key])) {
                        $consolidated[$key]['qty'] += $qty;
                    } else {
                        $input['product_id'] = $pId;
                        $input['batch_id'] = $bId;
                        $input['qty'] = $qty;
                        $consolidated[$key] = $input;
                    }
                }
                $itemsData = array_values($consolidated);

                $netAmount = 0;
                $processedItems = [];

                foreach ($itemsData as $itemInput) {
                    $batch = Batch::with('product')
                        ->where('id', $itemInput['batch_id'])
                        ->where('product_id', $itemInput['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$batch) {
                        throw new \Exception("Selected batch (ID: {$itemInput['batch_id']}) no longer exists.");
                    }

                    $requestedQty = (int) $itemInput['qty'];

                    // Strict Location-Scoped Stock Validation
                    $availableLocationStock = $batch->getAvailableForOutlet($userOutletId);
                    if ($status === 'Completed' && $availableLocationStock < $requestedQty) {
                        $prodName = $batch->product->name ?? $itemInput['name'] ?? 'Medicine';
                        throw new \Exception("Insufficient outlet stock for '{$prodName}' (Batch: {$batch->batch_no}). Available at Store: {$availableLocationStock} | Requested: {$requestedQty}");
                    }

                    $packUnits = max(1, (int) ($itemInput['units_per_pack'] ?? $batch->product->units_per_pack ?? $batch->product->default_qty ?? 1));
                    $packMrp = (float) ($itemInput['mrp'] ?? $batch->mrp ?? 100);
                    $packPrice = (float) ($itemInput['price'] ?? $batch->selling_price ?? $packMrp);

                    $unitMrp = $packMrp / $packUnits;
                    $unitPrice = $packPrice / $packUnits;

                    $discPercent = (float) ($itemInput['discount'] ?? $itemInput['disc_percent'] ?? 0);
                    $discountedUnitPrice = $unitPrice * (1 - ($discPercent / 100));
                    $lineTotal = $discountedUnitPrice * $requestedQty;

                    $gstRate = (float) ($batch->product->gst_rate ?? 12);
                    $lineTaxable = $lineTotal / (1 + ($gstRate / 100));
                    $lineGst = $lineTotal - $lineTaxable;

                    $netAmount += $lineTotal;

                    $processedItems[] = [
                        'product_id' => $batch->product_id,
                        'batch_id' => $batch->id,
                        'batch_no' => $batch->batch_no,
                        'expiry_date' => $batch->expiry_date ?? $itemInput['expiry'] ?? '2028-12-31',
                        'quantity' => $requestedQty,
                        'mrp' => $unitMrp,
                        'unit_price' => $discountedUnitPrice,
                        'discount_amount' => ($unitMrp * $requestedQty) - $lineTotal,
                        'gst_rate' => $gstRate,
                        'gst_amount' => $lineGst,
                        'total_amount' => $lineTotal,
                        'batch_model' => $batch,
                    ];
                }

                $rawMode = $request->input('payment_method', $request->input('payment_mode', 'Cash'));
                $rawBreakup = $request->input('payment_details', $request->input('split_payments', []));

                $payMode = ucfirst(strtolower($rawMode));
                if (in_array(strtolower($rawMode), ['split', 'split payment', 'multiple'])) {
                    $payMode = 'Split';
                } elseif (in_array(strtolower($rawMode), ['card', 'credit card', 'debit card'])) {
                    $payMode = 'Card';
                } elseif (in_array(strtolower($rawMode), ['upi', 'qr'])) {
                    $payMode = 'UPI';
                } elseif (in_array(strtolower($rawMode), ['credit', 'due'])) {
                    $payMode = 'Credit';
                } else {
                    $payMode = 'Cash';
                }

                $paidAmount = $netAmount;
                $paymentDetailsArray = null;

                if ($payMode === 'Split' && !empty($rawBreakup) && is_array($rawBreakup)) {
                    $totalPaidCalc = 0;
                    $mergedBreakup = [];
                    foreach ($rawBreakup as $row) {
                        $m = ucfirst(strtolower($row['mode'] ?? $row['payment_mode'] ?? 'Cash'));
                        $amt = (float) ($row['amount'] ?? 0);
                        if ($amt <= 0) continue;

                        if (isset($mergedBreakup[$m])) {
                            $mergedBreakup[$m] += $amt;
                        } else {
                            $mergedBreakup[$m] = $amt;
                        }
                        $totalPaidCalc += $amt;
                    }

                    if ($status === 'Completed' && $totalPaidCalc < ($netAmount - 0.05)) {
                        $shortage = number_format($netAmount - $totalPaidCalc, 2);
                        throw new \Exception("Underpayment error. Total Paid: ₹" . number_format($totalPaidCalc, 2) . ", Net Payable: ₹" . number_format($netAmount, 2) . ". Balance Due: ₹{$shortage}");
                    }

                    $paidAmount = max($totalPaidCalc, $netAmount);
                    $paymentDetailsArray = [];
                    foreach ($mergedBreakup as $mName => $mAmt) {
                        $paymentDetailsArray[] = [
                            'mode' => $mName,
                            'amount' => $mAmt,
                        ];
                    }
                }

                $custName = trim($request->input('customer_name', 'Walk-in Customer')) ?: 'Walk-in Customer';
                $custPhone = trim($request->input('customer_phone', ''));
                $cleanPhone = preg_replace('/\D/', '', $custPhone);

                // Atomic Customer Master Auto-Creation & Linking
                $customer = null;
                if ($request->filled('customer_id')) {
                    $customer = Customer::find($request->input('customer_id'));
                }
                if (!$customer && !empty($cleanPhone)) {
                    $customer = Customer::where('phone', $cleanPhone)->orWhere('phone', $custPhone)->first();
                }

                if (!$customer && $custName !== 'Walk-in Customer' && !empty($custName)) {
                    $customer = Customer::where('name', $custName)->first();
                }

                if (!$customer && ($custName !== 'Walk-in Customer' || !empty($cleanPhone))) {
                    $customer = Customer::create([
                        'name' => $custName,
                        'phone' => !empty($cleanPhone) ? $cleanPhone : $custPhone,
                        'created_by' => $ownerId,
                    ]);
                } elseif ($customer) {
                    $customer->update([
                        'name' => ($custName !== 'Walk-in Customer') ? $custName : $customer->name,
                        'phone' => !empty($cleanPhone) ? $cleanPhone : $customer->phone,
                        'updated_by' => $ownerId,
                    ]);
                }

                $lastBill = Bill::latest('id')->first();
                $nextBillId = $lastBill ? ($lastBill->id + 1) : 1;
                $billNo = 'INV-' . date('Ymd') . '-' . str_pad($nextBillId, 4, '0', STR_PAD_LEFT);

                $outletObj = $user ? ($user->outlet ?: \App\Models\Outlet::find($userOutletId)) : null;

                $totalGstSum = array_sum(array_column($processedItems, 'gst_amount'));
                $outletState = trim($outletObj->state ?? \App\Models\Setting::get('store_state', 'Rajasthan'));
                $custState = trim($request->input('customer_state', $request->input('state', $customer->state ?? $outletState)));
                $isInterState = (!empty($custState) && strcasecmp($outletState, $custState) !== 0);

                $bill = new Bill();
                $bill->bill_no = $billNo;
                $bill->bill_date = Carbon::now('Asia/Kolkata');
                $bill->store_id = $outletObj ? $outletObj->id : $userOutletId;
                $bill->store_name = $outletObj ? $outletObj->store_name : 'Davahome Udaipur';
                $bill->state = $outletState;
                $bill->gstin = $outletObj ? $outletObj->gstin : null;
                $bill->customer_id = $customer ? $customer->id : null;
                $bill->customer_name = $custName;
                $bill->customer_phone = $custPhone;
                $bill->doctor_name = $request->input('doctor_name');
                $bill->prescription_id = $request->input('prescription_id');
                $bill->hold_reason = $request->input('remarks');
                $bill->total_amount = $netAmount;
                $bill->gst_amount = $totalGstSum;
                if ($isInterState) {
                    $bill->igst_amount = $totalGstSum;
                    $bill->cgst_amount = 0;
                    $bill->sgst_amount = 0;
                } else {
                    $bill->cgst_amount = $totalGstSum / 2;
                    $bill->sgst_amount = $totalGstSum / 2;
                    $bill->igst_amount = 0;
                }
                $bill->net_amount = $netAmount;
                $bill->paid_amount = $paidAmount;
                $bill->payment_mode = $payMode;
                $bill->payment_details = $paymentDetailsArray;
                $bill->status = $status;
                $bill->created_by = $ownerId;
                $bill->save();

                foreach ($processedItems as $pItem) {
                    $bItem = new BillItem();
                    $bItem->bill_id = $bill->id;
                    $bItem->product_id = $pItem['product_id'];
                    $bItem->batch_id = $pItem['batch_id'];
                    $bItem->batch_no = $pItem['batch_no'];
                    $bItem->expiry_date = $pItem['expiry_date'];
                    $bItem->quantity = $pItem['quantity'];
                    $bItem->mrp = $pItem['mrp'];
                    $bItem->unit_price = $pItem['unit_price'];
                    $bItem->discount_amount = $pItem['discount_amount'];
                    $bItem->gst_rate = $pItem['gst_rate'];
                    $bItem->gst_amount = $pItem['gst_amount'];
                    $bItem->total_amount = $pItem['total_amount'];
                    $bItem->save();

                    // DECREMENT LOCATION-SCOPED STOCK AT OUTLET
                    if ($status === 'Completed' && $pItem['batch_model']) {
                        $pItem['batch_model']->decrementLocationStock($userOutletId, $pItem['quantity']);
                    }
                }

                // SYNC OUTLET CASH & OFFER PROMOTIONAL STOCK UPON COMPLETED SALE
                if ($status === 'Completed') {
                    \App\Services\OutletCashService::syncSaleBill($bill);

                    if ($request->filled('applied_offer_id')) {
                        $offer = \App\Models\Offer::find($request->input('applied_offer_id'));
                        if ($offer) {
                            $freeProdId = $request->input('free_product_id');
                            $freeQty = (int) $request->input('free_quantity', 1);
                            $benefitAmt = (float) $request->input('promotional_discount', 0);
                            \App\Services\OfferService::processFinalizedSaleOffer($bill, $offer, $freeProdId, $freeQty, $benefitAmt);
                        }
                    }

                    // LOYALTY POINTS EARNING & REDEMPTION (STEP 85)
                    $loyaltyService = app(\App\Services\LoyaltyService::class);
                    $redeemPoints = (float) $request->input('redeem_points', $request->input('points_redeemed', 0));
                    if ($redeemPoints > 0) {
                        $loyaltyService->processSaleRedeem($bill, $redeemPoints);
                    }
                    $loyaltyService->processSaleEarn($bill);
                }

                // SAVE SMART CUSTOMER FOLLOW-UP REMINDER (IF ENABLED & BILL COMPLETED)
                $setReminder = $request->boolean('set_reminder', false);
                $rawDays = $request->input('reminder_days');

                if ($status === 'Completed' && $setReminder) {
                    $reminderDays = (int) $rawDays;
                    if (empty($rawDays) || !is_numeric($rawDays) || $reminderDays < 1 || $reminderDays > 365) {
                        throw new \Exception("Please enter reminder days (1–365).");
                    }

                    $reminderDate = Carbon::now('Asia/Kolkata')->addDays($reminderDays)->format('Y-m-d');
                    
                    $storeName = \App\Models\Setting::get('store_name', 'DavaHome – The Generic Pharmacy');
                    $lastBillDateFormatted = indian_date($bill->bill_date, false);

                    $reminderMessage = "Hello {$bill->customer_name} 😊\n\nThis is a friendly reminder from {$storeName}.\n\nIt has been around {$reminderDays} days since your last medicine purchase on {$lastBillDateFormatted}. If you need a refill or have been advised to continue your medication, please feel free to contact us or visit {$storeName}.\n\nWe’ll be happy to help you with your next refill.\n\nThank you for choosing {$storeName} 💚";

                    // Unique reminder per bill protection
                    \App\Models\CustomerReminder::updateOrCreate(
                        ['bill_id' => $bill->id],
                        [
                            'customer_id' => $request->input('customer_id'),
                            'customer_name' => $bill->customer_name,
                            'customer_mobile' => $bill->customer_phone,
                            'reminder_days' => $reminderDays,
                            'reminder_date' => $reminderDate,
                            'status' => 'pending',
                            'message' => $reminderMessage,
                            'created_by' => $ownerId,
                        ]
                    );
                }

                session()->forget(['sale_cart', 'sale_customer', 'sale_selected_product', 'sale_available_batches', 'sale_selected_batch']);

                return response()->json([
                    'success' => true,
                    'bill_id' => $bill->id,
                    'bill_number' => $bill->bill_no,
                    'bill_no' => $bill->bill_no,
                    'customer_name' => $bill->customer_name,
                    'customer_phone' => $bill->customer_phone,
                    'net_amount' => (float) $bill->net_amount,
                    'total_amount' => (float) $bill->total_amount,
                    'print_url' => route('billing.print', $bill->id),
                    'message' => "Bill {$bill->bill_no} saved successfully!"
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController store error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function hold(Request $request)
    {
        $request->merge(['status' => 'Hold']);
        return $this->store($request);
    }

    /**
     * GET /sale-invoice/customer-history
     */
    public function getCustomerHistory(Request $request)
    {
        try {
            $customerId = $request->input('customer_id');
            $customerPhone = trim((string) ($request->input('phone') ?? $request->input('mobile') ?? $request->input('customer_phone') ?? ''));
            $customerName = trim((string) ($request->input('name') ?? $request->input('customer_name') ?? ''));
            $cleanPhone = preg_replace('/\D/', '', $customerPhone);

            // If customer_id not passed but phone passed, look up Customer model ID
            if (empty($customerId) && !empty($cleanPhone)) {
                $cModel = Customer::where('phone', $cleanPhone)->orWhere('phone', $customerPhone)->first();
                if ($cModel) {
                    $customerId = $cModel->id;
                }
            }

            $user = Auth::user();
            $query = Bill::with(['items.product', 'items.batch'])
                ->whereIn('status', ['Completed', 'Partially Returned', 'Returned'])
                ->latest('bill_date');

            // Outlet security for non-admin users
            if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
                $userOutletId = (int) ($user->outlet_id ?? 1);
                $query->where(function($oq) use ($userOutletId) {
                    $oq->where('store_id', $userOutletId)->orWhereNull('store_id');
                });
            }

            if (!empty($customerId) || !empty($cleanPhone) || (!empty($customerName) && $customerName !== 'Walk-in Customer')) {
                $query->where(function($q) use ($customerId, $customerPhone, $cleanPhone, $customerName) {
                    if (!empty($customerId)) {
                        $q->where('customer_id', $customerId);
                    }
                    if (!empty($cleanPhone)) {
                        $q->orWhere('customer_phone', $customerPhone)
                          ->orWhere('customer_phone', 'LIKE', "%{$cleanPhone}%");
                    }
                    if (!empty($customerName) && $customerName !== 'Walk-in Customer') {
                        $q->orWhere('customer_name', 'LIKE', "%{$customerName}%");
                    }
                });
            } else {
                return response()->json(['success' => true, 'history' => []]);
            }

            $bills = $query->limit(15)->get();

            $history = [];
            foreach ($bills as $b) {
                foreach ($b->items as $item) {
                    $alreadyReturned = (int) BillReturnItem::where('bill_item_id', $item->id)->sum('quantity');
                    $netQty = max(0, (int) $item->quantity - $alreadyReturned);

                    $history[] = [
                        'bill_id' => $b->id,
                        'bill_no' => $b->bill_no,
                        'bill_date' => Carbon::parse($b->bill_date)->format('d/m/Y'),
                        'store_name' => $b->store_name ?? 'Pharmacy Outlet',
                        'product_name' => $item->product->name ?? $item->product->product_name ?? 'Medicine',
                        'composition' => $item->product->salt_composition ?? $item->product->composition ?? '',
                        'pack_size' => $item->product->pack_size ?? '1x10 Tablets',
                        'batch_no' => $item->batch_no,
                        'qty' => $item->quantity,
                        'returned_qty' => $alreadyReturned,
                        'net_qty' => $netQty,
                        'bill_status' => $b->status,
                        'price' => (float) $item->unit_price,
                        'amount' => (float) $item->total_amount,
                    ];
                }
            }

            return response()->json(['success' => true, 'history' => array_slice($history, 0, 20)]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController getCustomerHistory error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'history' => []], 500);
        }
    }

    /**
     * API to Evaluate & Return Promotional Free Product Rewards for POS Billing
     */
    public function checkOffersApi(Request $request)
    {
        try {
            $user = Auth::user();
            $outletId = (int) $request->input('outlet_id', $user ? ($user->outlet_id ?: 1) : 1);
            $cartSubtotal = (float) $request->input('subtotal', $request->input('cart_subtotal', 0));

            $rewards = \App\Services\OfferService::evaluatePromotionalOffers($outletId, $cartSubtotal);

            return response()->json([
                'success' => true,
                'rewards' => $rewards,
                'count' => count($rewards),
            ]);
        } catch (\Throwable $e) {
            Log::error('SaleInvoiceController checkOffersApi error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'rewards' => []], 500);
        }
    }

    /**
     * GET /sale-invoice/customer-medication-history
     * GET /billing/api/patient-medication-history
     */
    public function getCustomerMedicationHistory(Request $request)
    {
        try {
            $customerId = $request->input('customer_id', $request->input('id'));
            $phone = $request->input('phone');

            if (!$customerId && $phone) {
                $c = Customer::where('phone', $phone)->orWhere('mobile', $phone)->first();
                if ($c) {
                    $customerId = $c->id;
                }
            }

            if (!$customerId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer ID or phone required.',
                    'history' => [],
                    'medicines' => []
                ], 400);
            }

            $customer = Customer::find($customerId);
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found.',
                    'history' => [],
                    'medicines' => []
                ], 404);
            }

            // Fetch completed bills only
            $completedBills = Bill::where('customer_id', $customerId)
                ->where('status', 'Completed')
                ->with(['items', 'items.product'])
                ->orderBy('bill_date', 'desc')
                ->limit(10)
                ->get();

            $history = [];
            $seenProducts = [];

            foreach ($completedBills as $bill) {
                foreach ($bill->items as $item) {
                    $prodId = $item->product_id;
                    $prodName = $item->product ? ($item->product->name ?? $item->product->product_name) : ($item->product_name ?: 'Medicine Item');
                    $composition = $item->product ? ($item->product->composition ?? $item->product->salt_composition ?? '') : '';

                    if (!isset($seenProducts[$prodId])) {
                        $seenProducts[$prodId] = true;
                        $billDateStr = $bill->bill_date ? (is_string($bill->bill_date) ? date('d M Y', strtotime($bill->bill_date)) : $bill->bill_date->format('d M Y')) : date('d M Y');

                        $history[] = [
                            'product_id' => $prodId,
                            'product_name' => $prodName,
                            'composition' => $composition,
                            'last_date' => $billDateStr,
                            'quantity' => (int) ($item->quantity ?? 1),
                            'bill_no' => $bill->bill_no ?: $bill->invoice_number,
                        ];

                        if (count($history) >= 5) {
                            break 2;
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'history' => $history,
                'medicines' => $history,
            ]);
        } catch (\Throwable $e) {
            Log::error('getCustomerMedicationHistory error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'history' => [], 'medicines' => []], 500);
        }
    }
}
