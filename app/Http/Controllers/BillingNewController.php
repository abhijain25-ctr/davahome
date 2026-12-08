<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Bill;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingNewController extends Controller
{
    /**
     * Resolve current store owner account ID
     */
    private static function getAccountOwnerId($user)
    {
        if (!$user) return 1;
        if (property_exists($user, 'account_owner_id') && !empty($user->account_owner_id)) {
            return $user->account_owner_id;
        }
        if (property_exists($user, 'parent_id') && !empty($user->parent_id)) {
            return $user->parent_id;
        }
        return $user->id;
    }

    /**
     * Display New Clean-Room Billing POS Terminal
     */
    public function index()
    {
        $user = Auth::user();
        $ownerId = self::getAccountOwnerId($user);
        
        $dbConn = DB::connection()->getName();
        $dbPath = DB::connection()->getDatabaseName();
        $totalProducts = Product::count();
        $totalCustomers = Customer::count();

        // Calculate next invoice number & current date-time in Asia/Kolkata
        $lastBill = Bill::latest('id')->first();
        $nextBillId = $lastBill ? ($lastBill->id + 1) : 1;
        $invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad($nextBillId, 4, '0', STR_PAD_LEFT);
        $currentDateTime = \Carbon\Carbon::now('Asia/Kolkata')->format('d/m/Y h:i A');

        return view('modules.billing.sale_invoice', compact(
            'user',
            'ownerId',
            'dbConn',
            'dbPath',
            'totalProducts',
            'totalCustomers',
            'invoiceNumber',
            'currentDateTime'
        ));
    }

    public function cleanInvoice()
    {
        return $this->index();
    }

    public function autocompleteTest()
    {
        return view('modules.billing.autocomplete_test');
    }

    /**
     * Clean-Room Medicine Search Endpoint
     * Supports both JSON fetch and direct form POST/GET
     */
    public function searchMedicines(Request $request)
    {
        try {
            $user = Auth::user();
            
            $q = trim($request->input('q') ?? $request->json('q', ''));
            $mode = strtolower(trim($request->input('mode') ?? $request->json('mode', 'brand')));

            if (empty($q)) {
                if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json') {
                    return response()->json(['success' => true, 'count' => 0, 'results' => []]);
                }
                return view('modules.billing.new_med_results', ['results' => [], 'q' => $q]);
            }

            // Simple direct Eloquent product search (No restrictive batch/store/stock filters - Section 6)
            $query = Product::with(['company', 'batches']);

            $terms = array_filter(explode(' ', preg_replace('/[^\w\s]/', ' ', $q)));

            $query->where(function ($sub) use ($q, $mode, $terms) {
                if ($mode === 'brand') {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('composition', 'like', "%{$q}%");
                    foreach ($terms as $t) {
                        if (strlen($t) >= 2) {
                            $sub->orWhere('name', 'like', "%{$t}%");
                        }
                    }
                } elseif ($mode === 'generic') {
                    $sub->where('composition', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%");
                    foreach ($terms as $t) {
                        if (strlen($t) >= 2) {
                            $sub->orWhere('composition', 'like', "%{$t}%");
                        }
                    }
                } elseif ($mode === 'barcode') {
                    $sub->where('hsn_code', 'like', "%{$q}%")
                        ->orWhere('product_code', 'like', "%{$q}%");
                } elseif ($mode === 'product_code' || $mode === 'code') {
                    $sub->where('product_code', 'like', "%{$q}%")
                        ->orWhere('id', $q);
                } elseif ($mode === 'batch') {
                    $sub->whereHas('batches', function ($bq) use ($q) {
                        $bq->where('batch_no', 'like', "%{$q}%");
                    });
                } else {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('composition', 'like', "%{$q}%")
                        ->orWhere('product_code', 'like', "%{$q}%")
                        ->orWhere('hsn_code', 'like', "%{$q}%")
                        ->orWhere('id', $q);
                }
            });

            $products = $query->take(15)->get();
            $results = [];

            foreach ($products as $p) {
                $batchList = [];
                $availableBatches = $p->batches;
                if ($availableBatches->isEmpty()) {
                    $availableBatches = Batch::where('product_id', $p->id)->get();
                }

                foreach ($availableBatches as $b) {
                    $batchList[] = [
                        'batch_id' => $b->id,
                        'batch_no' => $b->batch_no,
                        'expiry' => $b->expiry_date ? \Carbon\Carbon::parse($b->expiry_date)->format('d-m-Y') : '31-12-2027',
                        'raw_expiry' => $b->expiry_date ?? '2027-12-31',
                        'mrp' => (float) ($b->mrp ?? $p->mrp),
                        'discount' => 0,
                        'gst' => (float) ($p->gst_percent ?? 12),
                        'price' => (float) ($b->selling_price ?? $p->mrp),
                        'stock_qty' => (int) $b->stock_qty,
                    ];
                }

                $results[] = [
                    'id' => $p->id,
                    'product_id' => $p->id,
                    'name' => $p->name,
                    'product_name' => $p->name,
                    'brand_name' => $p->name,
                    'composition' => $p->composition ?? 'Generic Salt',
                    'pack_size' => $p->pack_size ?? '1 x 10 Tablets',
                    'product_code' => $p->product_code,
                    'rack_number' => $p->rack_number ?? 'General',
                    'batches' => $batchList,
                ];
            }

            if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json' || $request->has('q')) {
                return response()->json([
                    'success' => true,
                    'count' => count($results),
                    'results' => $results,
                ]);
            }

            return view('modules.billing.new_med_results', ['results' => $results, 'q' => $q]);
        } catch (\Throwable $e) {
            Log::error('BillingNew searchMedicines error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => $e->getMessage(), 'results' => []], 500);
            }
            return view('modules.billing.new_med_results', ['results' => [], 'q' => $q, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Clean-Room Customer Search Endpoint
     * Supports both JSON fetch and direct form POST/GET
     */
    public function searchCustomers(Request $request)
    {
        try {
            $user = Auth::user();
            
            $q = trim($request->input('q') ?? $request->json('q', ''));

            if (empty($q)) {
                if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json') {
                    return response()->json(['success' => true, 'count' => 0, 'results' => []]);
                }
                return view('modules.billing.new_cust_results', ['results' => [], 'q' => $q]);
            }

            $cleanPhone = preg_replace('/[^\d]/', '', $q);

            $custQuery = Customer::query();
            $custQuery->where(function ($sub) use ($q, $cleanPhone) {
                $sub->where('name', 'like', "%{$q}%");
                if (!empty($cleanPhone)) {
                    $sub->orWhere('phone', 'like', "%{$cleanPhone}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                }
            });

            $customers = $custQuery->take(10)->get();

            $billQuery = Bill::whereNotNull('customer_name');
            $billQuery->where(function ($sub) use ($q, $cleanPhone) {
                $sub->where('customer_name', 'like', "%{$q}%");
                if (!empty($cleanPhone)) {
                    $sub->orWhere('customer_phone', 'like', "%{$cleanPhone}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                }
            });

            $billCustomers = $billQuery->latest('id')->take(10)->get();

            $resultsMap = [];

            foreach ($customers as $c) {
                $key = !empty($c->phone) ? preg_replace('/[^\d]/', '', $c->phone) : ('name_' . strtolower(trim($c->name)));
                $resultsMap[$key] = [
                    'id' => $c->id,
                    'customer_id' => $c->id,
                    'name' => $c->name,
                    'mobile' => $c->phone,
                    'phone' => $c->phone,
                ];
            }

            foreach ($billCustomers as $b) {
                $phone = $b->customer_phone ?? '';
                $cleanP = preg_replace('/[^\d]/', '', $phone);
                $key = !empty($cleanP) ? $cleanP : ('name_' . strtolower(trim($b->customer_name)));
                if (!isset($resultsMap[$key])) {
                    $resultsMap[$key] = [
                        'id' => null,
                        'customer_id' => null,
                        'name' => $b->customer_name,
                        'mobile' => $phone,
                        'phone' => $phone,
                    ];
                }
            }

            $results = array_values($resultsMap);

            if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json' || $request->has('q')) {
                return response()->json([
                    'success' => true,
                    'count' => count($results),
                    'results' => $results,
                ]);
            }

            return view('modules.billing.new_cust_results', ['results' => $results, 'q' => $q]);
        } catch (\Throwable $e) {
            Log::error('BillingNew searchCustomers error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            if ($request->wantsJson() || $request->ajax() || $request->isJson() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => $e->getMessage(), 'results' => []], 500);
            }
            return view('modules.billing.new_cust_results', ['results' => [], 'q' => $q, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Store Final Sale Bill
     */
    public function store(Request $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $user = Auth::user();
                $ownerId = self::getAccountOwnerId($user);

                $rawItems = $request->input('items', []);
                if (empty($rawItems)) {
                    return response()->json(['success' => false, 'message' => 'Please add at least one medicine item before saving.'], 422);
                }

                // Consolidate same-batch items
                $consolidated = [];
                foreach ($rawItems as $input) {
                    $bId = $input['batch_id'] ?? null;
                    if (!$bId) continue;
                    $qty = (int) ($input['qty'] ?? $input['quantity'] ?? 1);
                    if (isset($consolidated[$bId])) {
                        $consolidated[$bId]['qty'] += $qty;
                    } else {
                        $input['qty'] = $qty;
                        $consolidated[$bId] = $input;
                    }
                }
                $itemsData = array_values($consolidated);

                $netAmount = 0;
                $processedItems = [];

                foreach ($itemsData as $itemInput) {
                    $batch = Batch::with('product')->lockForUpdate()->find($itemInput['batch_id']);
                    if (!$batch) {
                        throw new \Exception("Selected batch (ID: {$itemInput['batch_id']}) is no longer available.");
                    }

                    $requestedQty = (int) $itemInput['qty'];
                    if ($request->input('status', 'Completed') === 'Completed' && $batch->stock_qty < $requestedQty) {
                        $prodName = $batch->product->name ?? 'Medicine';
                        throw new \Exception("Insufficient stock for '{$prodName}' (Batch: {$batch->batch_no}). Available: {$batch->stock_qty} | Requested: {$requestedQty}");
                    }

                    $mrp = (float) ($itemInput['mrp'] ?? $batch->mrp);
                    $price = (float) ($itemInput['price'] ?? $batch->price ?? $mrp);
                    $discPercent = (float) ($itemInput['discount'] ?? $itemInput['disc_percent'] ?? 0);
                    $lineTotal = ($price * $requestedQty) * (1 - ($discPercent / 100));

                    $netAmount += $lineTotal;

                    $processedItems[] = [
                        'product_id' => $batch->product_id,
                        'batch_id' => $batch->id,
                        'batch_no' => $batch->batch_no,
                        'expiry_date' => $batch->expiry_date ?? $batch->expiry,
                        'quantity' => $requestedQty,
                        'mrp' => $mrp,
                        'unit_price' => $price,
                        'discount_amount' => ($price * $requestedQty) - $lineTotal,
                        'gst_rate' => $batch->product->gst_rate ?? 12,
                        'gst_amount' => 0,
                        'total_amount' => $lineTotal,
                        'batch_model' => $batch,
                    ];
                }

                $lastBill = Bill::latest('id')->first();
                $nextBillId = $lastBill ? ($lastBill->id + 1) : 1;
                $billNo = 'INV-' . date('Ymd') . '-' . str_pad($nextBillId, 4, '0', STR_PAD_LEFT);

                $rawMode = $request->input('payment_method', $request->input('payment_mode', 'Cash'));
                $payMode = ucfirst(strtolower($rawMode));
                if (!in_array($payMode, ['Cash', 'Card', 'UPI', 'Credit'])) {
                    $payMode = 'Cash';
                }

                $status = $request->input('status', 'Completed') === 'Hold' ? 'Hold' : 'Completed';

                $bill = new Bill();
                $bill->bill_no = $billNo;
                $bill->bill_date = \Carbon\Carbon::now('Asia/Kolkata');
                $bill->customer_name = $request->input('customer_name', 'Walk-in Customer') ?: 'Walk-in Customer';
                $bill->customer_phone = $request->input('customer_phone');
                $bill->doctor_name = $request->input('doctor_name');
                $bill->total_amount = $netAmount;
                $bill->net_amount = $netAmount;
                $bill->paid_amount = $netAmount;
                $bill->payment_mode = $payMode;
                $bill->status = $status;
                $bill->created_by = $ownerId;
                $bill->save();

                foreach ($processedItems as $pItem) {
                    $bItem = new \App\Models\BillItem();
                    $bItem->bill_id = $bill->id;
                    $bItem->product_id = $pItem['product_id'];
                    $bItem->batch_id = $pItem['batch_id'];
                    $bItem->batch_no = $pItem['batch_no'];
                    $bItem->expiry_date = $pItem['expiry_date'] ?: '2027-12-31';
                    $bItem->quantity = $pItem['quantity'];
                    $bItem->mrp = $pItem['mrp'];
                    $bItem->unit_price = $pItem['unit_price'];
                    $bItem->total_amount = $pItem['total_amount'];
                    $bItem->save();

                    // Deduct stock if Completed
                    if ($status === 'Completed') {
                        $pItem['batch_model']->decrement('stock_qty', $pItem['quantity']);
                    }
                }

                return response()->json([
                    'success' => true,
                    'bill_id' => $bill->id,
                    'bill_number' => $bill->bill_no,
                    'bill_no' => $bill->bill_no,
                    'message' => "Bill {$bill->bill_no} saved successfully!"
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
