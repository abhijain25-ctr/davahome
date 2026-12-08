<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\DemoCatalogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    /**
     * Generate transaction-safe sequential bill number for current year.
     * Format: INV-YYYY-XXXXXX (e.g. INV-2026-000001)
     */
    public static function generateNextBillNumber(): string
    {
        $year = date('Y');
        $prefix = "INV-{$year}-";

        // Query all bill_no values from database
        $allBillNos = Bill::pluck('bill_no');

        $maxSeq = 0;
        foreach ($allBillNos as $no) {
            if (empty($no)) continue;
            
            // Extract trailing sequence digits from any bill_no format (e.g., INV-2026-000001, INV-2026-0001, HOLD-2026-0002)
            if (preg_match('/(\d+)$/', $no, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextNum = $maxSeq + 1;

        return $prefix . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Display Pharmacist POS Billing Screen (Clean, Keyboard-First, Dynamic Store Name).
     */
    public function index(Request $request)
    {
        $storeName = Setting::get('store_name', 'DAVAHOME Udaipur');
        $customers = collect();
        $doctors = collect();
        $batches = collect();

        $editBill = null;
        $loadId = $request->input('load') ?? $request->input('edit') ?? $request->input('duplicate');
        if ($loadId) {
            $editBill = Bill::with(['items.product', 'items.batch'])->find($loadId);
            // If completed bill and user tried to edit, forbid edit and redirect to read-only show view!
            if ($editBill && $editBill->status === 'Completed' && ($request->filled('edit') || $request->filled('load'))) {
                return redirect()->route('billing.show', $editBill->id)->with('error', 'Completed bills are permanently locked and cannot be edited.');
            }
        }

        if ($editBill && !$request->filled('duplicate')) {
            $currentBillNo = $editBill->bill_no;
            $nextBillNo = $editBill->bill_no;
        } else {
            $currentBillNo = self::generateNextBillNumber();
            $nextBillNo = $currentBillNo;
        }

        $defaultDoctorName = '';
        $defaultDoctorId = null;

        return view('modules.billing.index', compact('storeName', 'customers', 'doctors', 'batches', 'editBill', 'currentBillNo', 'nextBillNo', 'defaultDoctorName', 'defaultDoctorId'));
    }

    /**
     * GET /billing/api/patient-medication-history
     */
    public function getPatientMedicationHistory(Request $request)
    {
        return app(SaleInvoiceController::class)->getCustomerMedicationHistory($request);
    }

    /**
     * Display Read-Only Locked View for Completed/Returned Bills.
     */
    public function show($id)
    {
        $bill = Bill::with(['outlet', 'items.product', 'items.batch', 'customer', 'doctor', 'creator'])->findOrFail($id);
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            $userOutletId = (int) ($user->outlet_id ?? 1);
            if ($bill->store_id && (int) $bill->store_id !== $userOutletId) {
                abort(403, 'Unauthorized access: Invoice belongs to a different outlet.');
            }
        }
        return view('modules.billing.show', compact('bill'));
    }

    /**
     * Display Dedicated Sales History Panel/Page.
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        $query = Bill::with(['customer', 'creator', 'doctor', 'deliveryOrder'])->latest();

        // Enforce Outlet Isolation for non-admin users
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            $userOutletId = (int) ($user->outlet_id ?? 1);
            $query->where(function ($oq) use ($userOutletId) {
                $oq->where('store_id', $userOutletId)->orWhereNull('store_id');
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('bill_no', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('doctor_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('bill_no')) {
            $query->where('bill_no', 'like', '%' . trim($request->input('bill_no')) . '%');
        }

        if ($request->filled('customer_search')) {
            $cSearch = trim($request->input('customer_search'));
            $query->where(function ($q) use ($cSearch) {
                $q->where('customer_name', 'like', "%{$cSearch}%")
                  ->orWhere('customer_phone', 'like', "%{$cSearch}%");
            });
        }

        if ($request->filled('payment_mode') && $request->input('payment_mode') !== 'All') {
            $query->where('payment_mode', $request->input('payment_mode'));
        }

        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('store') && $request->input('store') !== 'ALL STORES') {
            $query->where('store_name', $request->input('store'));
        }

        if ($request->filled('gstin')) {
            $query->where('gstin', 'like', '%' . trim($request->input('gstin')) . '%');
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        if ($request->filled('filter')) {
            $filter = $request->input('filter');
            if ($filter === 'today') {
                $query->whereDate('bill_date', Carbon::today());
            } elseif ($filter === 'yesterday') {
                $query->whereDate('bill_date', Carbon::yesterday());
            } elseif ($filter === 'this_week') {
                $query->whereBetween('bill_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            } elseif ($filter === 'this_month') {
                $query->whereMonth('bill_date', Carbon::now()->month)->whereYear('bill_date', Carbon::now()->year);
            }
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('bill_date', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $sales = $query->paginate(20);

        $dbStores = Bill::select('store_name')->distinct()->whereNotNull('store_name')->pluck('store_name')->toArray();
        $defaultStores = ['DAVAHOME Udaipur', 'DAVAHOME Jaipur', 'DAVAHOME Banswara', 'DAVAHOME Ahmedabad', 'Central Warehouse'];
        $storesList = array_values(array_unique(array_merge($defaultStores, $dbStores)));
        $cashiersList = User::select('id', 'name')->get();

        return view('modules.billing.history', compact('sales', 'storesList', 'cashiersList'));
    }

    /**
     * Store POS Counter Bill.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|min:10|max:15',
            'doctor_name' => 'required|string|max:255',
            'payment_mode' => 'required|in:Cash,Card,UPI,Credit,Wallet,Multiple',
            'items' => 'required|array|min:1',
            'items.*.batch_id' => 'required|exists:batches,id',
            'items.*.quantity' => 'required|integer|min:1',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'extra_charges' => 'nullable|numeric|min:0',
            'status' => 'required|in:Saved,Hold,Completed',
            'hold_reason' => 'nullable|string|max:255',
            'refill_reminder_days' => 'nullable|integer|min:1',
        ], [
            'customer_name.required' => 'Customer Name is required.',
            'customer_phone.required' => 'Valid 10-digit Mobile Number is required.',
            'customer_phone.min' => 'Valid 10-digit Mobile Number is required.',
            'doctor_name.required' => 'Doctor Name is required.',
            'items.required' => 'Please add at least one medicine before saving the bill.',
            'items.min' => 'Please add at least one medicine before saving the bill.',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $user = Auth::user();
                $rawItems = $request->input('items', []);

                // Consolidate items with the exact same batch_id
                $consolidated = [];
                foreach ($rawItems as $input) {
                    $bId = $input['batch_id'] ?? null;
                    if (!$bId) continue;
                    if (isset($consolidated[$bId])) {
                        $consolidated[$bId]['quantity'] = (int) $consolidated[$bId]['quantity'] + (int) ($input['quantity'] ?? 1);
                    } else {
                        $input['quantity'] = (int) ($input['quantity'] ?? 1);
                        $consolidated[$bId] = $input;
                    }
                }
                $itemsData = array_values($consolidated);
                $discountPercent = (float) $request->input('discount_percent', 0);
                $extraCharges = (float) $request->input('extra_charges', 0);
                
                $subtotal = 0;
                $totalGst = 0;

                $processedItems = [];
                foreach ($itemsData as $itemInput) {
                    // Lock batch record for current transaction & fetch fresh DB stock
                    $batch = Batch::with('product')->lockForUpdate()->find($itemInput['batch_id']);

                    if (!$batch) {
                        throw new \Exception("Selected batch (ID: {$itemInput['batch_id']}) is no longer available.");
                    }

                    $requestedQty = (int) $itemInput['quantity'];

                    if ($request->input('status') === 'Completed' && $batch->stock_qty < $requestedQty) {
                        $prodName = $batch->product->name ?? 'Medicine';
                        throw new \Exception("Insufficient stock for '{$prodName}' (Batch: {$batch->batch_no}). Available: {$batch->stock_qty} | Requested: {$requestedQty}");
                    }

                    $qty = $requestedQty;
                    
                    // Parse units in pack from product pack_size (e.g. 1x10 -> 10, 1x15 -> 15, 1x6 -> 6)
                    $packStr = $batch->product->pack_size ?? '1x10';
                    preg_match('/1x(\d+)/i', $packStr, $matches);
                    $unitsInPack = isset($matches[1]) && (int)$matches[1] > 0 ? (int)$matches[1] : (int)($batch->product->units_per_pack ?? 1);
                    if ($unitsInPack < 1) $unitsInPack = 1;

                    $unitPrice = (float) ($batch->mrp / $unitsInPack); // Derived Per Unit MRP
                    $discPercent = (float) ($itemInput['disc_percent'] ?? 0);
                    $lineBase = $qty * $unitPrice;
                    $discAmt = ($lineBase * $discPercent) / 100;
                    $lineTotal = $lineBase - $discAmt; // Final Customer Selling Price (GST Inclusive)
                    
                    $gstRate = (float) $batch->product->gst_rate;
                    // Retail Pharmacy MRP GST-Inclusive Extraction Formula: Taxable = Net / (1 + GST Rate / 100)
                    $lineTaxable = $lineTotal / (1 + ($gstRate / 100));
                    $lineGst = $lineTotal - $lineTaxable;

                    $subtotal += $lineTotal;
                    $totalGst += $lineGst;

                    $processedItems[] = [
                        'product_id' => $batch->product_id,
                        'batch_id' => $batch->id,
                        'batch_no' => $batch->batch_no,
                        'expiry_date' => $batch->expiry_date,
                        'quantity' => $qty,
                        'mrp' => $batch->mrp,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $discAmt,
                        'gst_rate' => $gstRate,
                        'gst_amount' => $lineGst,
                        'total_amount' => $lineTotal,
                        'batch_model' => $batch,
                    ];
                }

                $discountAmount = ($subtotal * $discountPercent) / 100;
                $rawNet = $subtotal - $discountAmount + $extraCharges;
                $netAmount = round($rawNet);
                $roundOff = $netAmount - $rawNet;

                $paymentDetails = null;
                if ($request->input('payment_mode') === 'Multiple') {
                    $paymentDetails = [
                        'Cash' => (float) $request->input('multi_cash', 0),
                        'UPI' => (float) $request->input('multi_upi', 0),
                        'Card' => (float) $request->input('multi_card', 0),
                    ];
                    $multiSum = array_sum($paymentDetails);
                    if ($request->input('status') === 'Completed' && abs($multiSum - $netAmount) > 1.0) {
                        throw new \Exception("Multiple payment split sum (₹ {$multiSum}) must match Net Payable (₹ {$netAmount}).");
                    }
                }

                $refillDays = $request->input('refill_reminder_days');
                $refillDate = $refillDays ? Carbon::now()->addDays((int) $refillDays) : null;

                $rawName = trim($request->input('customer_name', ''));
                $rawPhone = trim($request->input('customer_phone', ''));

                if (empty($rawName)) {
                    throw new \Exception('Customer / Patient Name is required.');
                }

                $cleanPhone = preg_replace('/\D/', '', $rawPhone);
                $phoneToStore = !empty($cleanPhone) ? $cleanPhone : $rawPhone;

                // Atomic customer update/create by phone or name
                $customer = null;
                if (!empty($cleanPhone)) {
                    $customer = Customer::where('phone', $cleanPhone)->orWhere('phone', $rawPhone)->first();
                }

                if (!$customer && !empty($rawName)) {
                    $customer = Customer::where('name', $rawName)->first();
                }

                if (!$customer) {
                    $customer = Customer::create([
                        'name' => $rawName,
                        'phone' => $phoneToStore,
                        'age' => $request->input('customer_age'),
                        'gender' => $request->input('customer_gender'),
                        'address' => $request->input('customer_address'),
                        'doctor_id' => $request->input('doctor_id'),
                        'created_by' => $user->id,
                    ]);
                } else {
                    $customer->update([
                        'name' => $rawName,
                        'phone' => $phoneToStore ?: $customer->phone,
                        'age' => $request->input('customer_age') ?: $customer->age,
                        'gender' => $request->input('customer_gender') ?: $customer->gender,
                        'address' => $request->input('customer_address') ?: $customer->address,
                        'doctor_id' => $request->input('doctor_id') ?: $customer->doctor_id,
                        'updated_by' => $user->id,
                    ]);
                }

                $docNameInput = trim($request->input('doctor_name', ''));
                $docIdInput = $request->input('doctor_id');

                $finalDoctorId = null;
                $finalDoctorName = $docNameInput ?: 'Dr. Self / Consultation';

                if ($docIdInput) {
                    $doctorObj = Doctor::find($docIdInput);
                    if ($doctorObj) {
                        $finalDoctorId = $doctorObj->id;
                        $finalDoctorName = $doctorObj->name;
                    }
                }

                if (!$finalDoctorId && !empty($docNameInput)) {
                    $matchedDoc = Doctor::where('name', $docNameInput)->first();
                    if ($matchedDoc) {
                        $finalDoctorId = $matchedDoc->id;
                        $finalDoctorName = $matchedDoc->name;
                    }
                }

                // Check if editing existing Draft/Hold bill
                $bill = null;
                if ($request->filled('bill_id') && !$request->filled('duplicate')) {
                    $existingBill = Bill::find($request->input('bill_id'));
                    if ($existingBill && $existingBill->status === 'Completed') {
                        throw new \Exception('Completed bills are permanently locked and cannot be edited.');
                    }
                    if ($existingBill) {
                        $bill = $existingBill;
                        $bill->update([
                            'bill_date' => now(),
                            'customer_id' => $customer->id,
                            'customer_name' => $customer->name,
                            'customer_phone' => $customer->phone,
                            'doctor_id' => $finalDoctorId,
                            'doctor_name' => $finalDoctorName,
                            'total_amount' => $subtotal,
                            'discount_percent' => $discountPercent,
                            'discount_amount' => $discountAmount,
                            'gst_amount' => $totalGst,
                            'round_off' => $roundOff,
                            'net_amount' => $netAmount,
                            'paid_amount' => $request->input('status') === 'Completed' ? $netAmount : 0,
                            'payment_mode' => $request->input('payment_mode'),
                            'payment_details' => $paymentDetails ? json_encode($paymentDetails) : null,
                            'status' => $request->input('status'),
                            'hold_reason' => $request->input('hold_reason'),
                            'refill_reminder_days' => $refillDays,
                            'refill_date' => $refillDate,
                            'updated_by' => $user->id,
                        ]);
                        $bill->items()->delete();
                    }
                }

                if (!$bill) {
                    // Read posted bill_no or generate new transaction-safe invoice number
                    $billNo = trim($request->input('bill_no', ''));
                    if (empty($billNo) || Bill::where('bill_no', $billNo)->exists()) {
                        $billNo = self::generateNextBillNumber();
                    }

                    // Collision prevention loop: guarantee absolute uniqueness before insert!
                    while (Bill::where('bill_no', $billNo)->exists()) {
                        preg_match('/(\d+)$/', $billNo, $m);
                        $seq = isset($m[1]) ? ((int)$m[1] + 1) : 1;
                        $billNo = "INV-" . date('Y') . "-" . str_pad($seq, 6, '0', STR_PAD_LEFT);
                    }

                    $bill = Bill::create([
                        'bill_no' => $billNo,
                        'bill_date' => now(),
                        'user_id' => $user->id,
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'customer_phone' => $customer->phone,
                        'doctor_id' => $finalDoctorId,
                        'doctor_name' => $finalDoctorName,
                        'total_amount' => $subtotal,
                        'discount_percent' => $discountPercent,
                        'discount_amount' => $discountAmount,
                        'gst_amount' => $totalGst,
                        'round_off' => $roundOff,
                        'net_amount' => $netAmount,
                        'paid_amount' => $request->input('status') === 'Completed' ? $netAmount : 0,
                        'payment_mode' => $request->input('payment_mode'),
                        'payment_details' => $paymentDetails ? json_encode($paymentDetails) : null,
                        'status' => $request->input('status'),
                        'hold_reason' => $request->input('hold_reason'),
                        'refill_reminder_days' => $refillDays,
                        'refill_date' => $refillDate,
                        'created_by' => $user->id,
                    ]);
                }

                foreach ($processedItems as $item) {
                    BillItem::create([
                        'bill_id' => $bill->id,
                        'product_id' => $item['product_id'],
                        'batch_id' => $item['batch_id'],
                        'batch_no' => $item['batch_no'],
                        'expiry_date' => $item['expiry_date'],
                        'quantity' => $item['quantity'],
                        'mrp' => $item['mrp'],
                        'unit_price' => $item['unit_price'],
                        'discount_amount' => $item['discount_amount'],
                        'gst_rate' => $item['gst_rate'],
                        'gst_amount' => $item['gst_amount'],
                        'total_amount' => $item['total_amount'],
                    ]);

                    // Deduct stock ONLY when bill status is Completed!
                    if ($request->input('status') === 'Completed') {
                        $item['batch_model']->decrement('stock_qty', $item['quantity']);
                        \App\Services\ShortbookService::recalculate($item['product_id'], 'Sale');
                    }
                }

                log_activity('POS Billing', 'Create Bill', "Generated Counter Bill {$bill->bill_no} for Patient {$bill->customer_name} ({$bill->customer_phone}) Amount: inr_format({$bill->net_amount}) Status: {$bill->status}");

                $nextBillNo = self::generateNextBillNumber();

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Invoice {$bill->bill_no} saved successfully!",
                        'bill_id' => $bill->id,
                        'bill_no' => $bill->bill_no,
                        'next_bill_no' => $nextBillNo,
                        'print_url' => route('billing.print', $bill->id),
                        'status' => $bill->status,
                    ]);
                }

                if ($request->input('status') === 'Saved') {
                    return redirect()->route('billing.saved')->with('success', "Draft Bill {$bill->bill_no} saved successfully!");
                }

                if ($request->input('status') === 'Hold') {
                    return redirect()->route('billing.saved')->with('info', "Bill {$bill->bill_no} placed on hold.");
                }

                if ($request->input('should_print') == '1') {
                    return redirect()->route('billing.print', $bill->id)->with('success', "Invoice {$bill->bill_no} completed!");
                }

                return redirect()->route('billing.index')->with('success', "Completed Invoice {$bill->bill_no} saved successfully!");
            });
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public static function getAccountOwnerId(?User $user = null): ?int
    {
        if (!$user) {
            $user = Auth::user();
        }
        if (!$user) {
            return null;
        }

        if ($user->isAdmin() || $user->role === 'admin') {
            return $user->id;
        }

        return $user->created_by ?: 1;
    }

    public function searchCustomers(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 1) return response()->json([]);

        $cleanQ = preg_replace('/\D/', '', $q);

        // 1. Fetch matching customers from Customer model (broad match)
        $dbCustomers = Customer::where(function ($sub) use ($q, $cleanQ) {
            $sub->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%");
            if (!empty($cleanQ)) {
                $sub->orWhere('phone', 'like', "%{$cleanQ}%");
            }
        })->get();

        if ($dbCustomers->isEmpty()) {
            $dbCustomers = Customer::where(function ($sub) use ($q, $cleanQ) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
                if (!empty($cleanQ)) {
                    $sub->orWhere('phone', 'like', "%{$cleanQ}%");
                }
            })->limit(20)->get();
        }

        // 2. Fetch from saved Bills table (sales history)
        $billCustomers = Bill::whereNotNull('customer_name')
            ->where('customer_name', '!=', '')
            ->where(function ($bq) use ($q, $cleanQ) {
                $bq->where('customer_name', 'like', "%{$q}%")
                   ->orWhere('customer_phone', 'like', "%{$q}%");
                if (!empty($cleanQ)) {
                    $bq->orWhere('customer_phone', 'like', "%{$cleanQ}%");
                }
            })
            ->latest('id')
            ->get(['customer_id', 'customer_name as name', 'customer_phone as phone', 'doctor_id']);

        $map = [];

        foreach ($dbCustomers as $c) {
            $cleanPhone = preg_replace('/\D/', '', $c->phone);
            $key = !empty($cleanPhone) ? $cleanPhone : ('name_' . strtolower(trim($c->name)));
            if (!$key) continue;

            $lastBillDoctor = Bill::where(function ($bq) use ($c, $cleanPhone) {
                if ($cleanPhone) $bq->where('customer_phone', 'like', "%{$cleanPhone}%");
                $bq->orWhere('customer_id', $c->id);
            })
            ->where('status', 'Completed')
            ->whereNotNull('doctor_name')
            ->where('doctor_name', '!=', '')
            ->latest('id')
            ->value('doctor_name');

            $map[$key] = [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone ?: '',
                'clean_phone' => $cleanPhone,
                'age' => $c->age,
                'gender' => $c->gender,
                'address' => $c->address,
                'doctor_id' => $c->doctor_id,
                'last_doctor_name' => $lastBillDoctor ?: null,
            ];
        }

        foreach ($billCustomers as $bc) {
            $cleanPhone = preg_replace('/\D/', '', $bc->phone);
            $key = !empty($cleanPhone) ? $cleanPhone : ('name_' . strtolower(trim($bc->name)));
            if (!$key) continue;

            if (!isset($map[$key])) {
                $custRecord = null;
                if (!empty($bc->phone)) {
                    $custRecord = Customer::firstOrCreate(
                        ['phone' => $bc->phone],
                        ['name' => $bc->name, 'doctor_id' => $bc->doctor_id]
                    );
                } else {
                    $custRecord = Customer::firstOrCreate(
                        ['name' => $bc->name],
                        ['doctor_id' => $bc->doctor_id]
                    );
                }

                $map[$key] = [
                    'id' => $custRecord->id,
                    'name' => $bc->name,
                    'phone' => $bc->phone ?: '',
                    'clean_phone' => $cleanPhone,
                    'age' => $custRecord->age,
                    'gender' => $custRecord->gender,
                    'address' => $custRecord->address,
                    'doctor_id' => $bc->doctor_id,
                    'last_doctor_name' => null,
                ];
            }
        }

        $result = array_values($map);

        // Sorting: Prefix matches first!
        usort($result, function ($a, $b) use ($q, $cleanQ) {
            $aNameMatch = str_starts_with(strtolower($a['name']), strtolower($q)) ? 1 : 0;
            $bNameMatch = str_starts_with(strtolower($b['name']), strtolower($q)) ? 1 : 0;
            if ($aNameMatch !== $bNameMatch) return $bNameMatch <=> $aNameMatch;

            if (!empty($cleanQ)) {
                $aPhoneMatch = (str_starts_with($a['clean_phone'], $cleanQ) || str_starts_with(preg_replace('/\D/', '', $a['phone']), $cleanQ)) ? 1 : 0;
                $bPhoneMatch = (str_starts_with($b['clean_phone'], $cleanQ) || str_starts_with(preg_replace('/\D/', '', $b['phone']), $cleanQ)) ? 1 : 0;
                if ($aPhoneMatch !== $bPhoneMatch) return $bPhoneMatch <=> $aPhoneMatch;
            }

            return strcmp($a['name'], $b['name']);
        });

        return response()->json(array_slice($result, 0, 15));
    }

    public function getPatientHistory(Request $request)
    {
        $phone = trim($request->input('phone', ''));
        $name = trim($request->input('name', ''));

        if (empty($phone) && empty($name)) {
            return response()->json(['success' => false, 'message' => 'Customer phone or name is required.', 'bills' => []]);
        }

        $cleanPhone = preg_replace('/\D/', '', $phone);

        $query = Bill::with(['items.product', 'doctor'])
                     ->where('status', 'Completed');

        if (!empty($cleanPhone)) {
            $query->where(function ($sub) use ($cleanPhone, $phone, $name) {
                $sub->where('customer_phone', 'like', "%{$cleanPhone}%")
                    ->orWhere('customer_phone', 'like', "%{$phone}%");
                if (!empty($name)) {
                    $sub->orWhere('customer_name', 'like', "%{$name}%");
                }
            });
        } else {
            $query->where('customer_name', 'like', "%{$name}%");
        }

        $bills = $query->latest('id')->get();

        $historyData = $bills->map(function ($b) {
            return [
                'id' => $b->id,
                'bill_no' => $b->bill_no,
                'date' => indian_date($b->bill_date),
                'doctor_name' => $b->doctor_name ?: ($b->doctor ? $b->doctor->name : 'N/A'),
                'net_amount' => (float) $b->net_amount,
                'payment_mode' => $b->payment_mode,
                'items' => $b->items->map(function ($item) {
                    return [
                        'product_name' => $item->product ? $item->product->name : 'Medicine Item',
                        'composition' => $item->product ? ($item->product->composition ?: '-') : '-',
                        'batch_no' => $item->batch_no ?: '-',
                        'quantity' => (int) $item->quantity,
                        'mrp' => (float) $item->mrp,
                        'total_amount' => (float) $item->total_amount,
                    ];
                }),
            ];
        });

        return response()->json([
            'success' => true,
            'customer_name' => $name,
            'customer_phone' => $phone,
            'total_bills' => $bills->count(),
            'total_spent' => (float) $bills->sum('net_amount'),
            'bills' => $historyData,
        ]);
    }

    public function searchDoctors(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 1) return response()->json([]);

        $doctors = \App\Models\Doctor::where('name', 'like', "%{$q}%")
                                     ->orWhere('qualification', 'like', "%{$q}%")
                                     ->orWhere('registration_no', 'like', "%{$q}%")
                                     ->orWhere('phone', 'like', "%{$q}%")
                                     ->orderByRaw("
                                         CASE 
                                             WHEN name LIKE '{$q}%' THEN 1 
                                             WHEN registration_no LIKE '{$q}%' THEN 2 
                                             ELSE 3 
                                         END
                                     ")
                                     ->take(15)
                                     ->get(['id', 'name', 'qualification', 'registration_no', 'phone', 'hospital_name']);

        return response()->json($doctors);
    }

    /**
     * Detailed Medicine Search Result API for POS Terminal.
     */
    public function searchMedicines(Request $request)
    {
        $q = trim($request->input('q', ''));
        $mode = strtolower(trim($request->input('mode', 'brand')));

        if (strlen($q) < 1) return response()->json([]);

        $user = Auth::user();
        $ownerId = self::getAccountOwnerId($user);

        if ($ownerId && Product::where('created_by', $ownerId)->count() === 0) {
            $ownerUser = User::find($ownerId) ?? $user;
            if ($ownerUser) {
                DemoCatalogService::seedForUser($ownerUser);
            }
        }

        $now = \Carbon\Carbon::now()->startOfDay();

        // Direct product search with batches eager loaded
        $query = Product::with(['company', 'batches' => function ($bq) use ($now) {
            $bq->whereDate('expiry_date', '>=', $now)->orderBy('expiry_date', 'asc');
        }]);

        if ($ownerId) {
            $query->where(function ($aq) use ($ownerId) {
                $aq->where('created_by', $ownerId)
                   ->orWhere('created_by', 1)
                   ->orWhereNull('created_by');
            });
        }

        $products = $query->where(function ($sub) use ($q, $mode) {
            if ($mode === 'code') {
                $sub->where('product_code', 'like', "%{$q}%")
                    ->orWhere('id', $q);
            } elseif ($mode === 'barcode') {
                $sub->where('hsn_code', 'like', "%{$q}%")
                    ->orWhere('product_code', 'like', "%{$q}%");
            } elseif ($mode === 'batch') {
                $sub->whereHas('batches', function ($bq) use ($q) {
                    $bq->where('batch_no', 'like', "%{$q}%");
                });
            } else {
                // Smart search: Match Brand Name, Generic Composition, Product Code, Barcode, or Batch
                $terms = array_filter(explode(' ', preg_replace('/[^\w\s]/', ' ', $q)));
                $sub->where(function ($gq) use ($q, $terms) {
                    $gq->where('name', 'like', "%{$q}%")
                       ->orWhere('composition', 'like', "%{$q}%")
                       ->orWhere('product_code', 'like', "%{$q}%")
                       ->orWhere('hsn_code', 'like', "%{$q}%")
                       ->orWhere('id', $q);
                    foreach ($terms as $t) {
                        if (strlen($t) >= 2) {
                            $gq->orWhere('name', 'like', "%{$t}%")
                               ->orWhere('composition', 'like', "%{$t}%");
                        }
                    }
                });
            }
        })
        ->take(30)
        ->get();

        $result = [];

        foreach ($products as $product) {
            $comp = $product->composition ?? 'Generic Salt';
            preg_match('/\d+\s*(mg|ml|gm|mcg|i\.u\.)/i', $product->name . ' ' . $comp, $match);
            $strength = isset($match[0]) ? strtoupper($match[0]) : '';
            $rawPack = $product->pack_size ?? '10';
            $packSizeStr = str_starts_with(strtolower((string)$rawPack), '1x') ? (string)$rawPack : ('1x' . $rawPack);
            preg_match('/1x(\d+)/i', $packSizeStr, $matches);
            $unitsInPack = isset($matches[1]) && (int)$matches[1] > 0 ? (int)$matches[1] : (int)($product->units_per_pack ?? $product->pack_size ?? 10);

            $validBatches = $product->batches->filter(function($b) use ($now) {
                return $b->stock_qty > 0 && $b->expiry_date >= $now->toDateString();
            })->values();

            $displayBatches = $validBatches->count() > 0 ? $validBatches : $product->batches;

            $productBatches = $displayBatches->map(function ($pb, $index) {
                return [
                    'id' => $pb->id,
                    'batch_no' => $pb->batch_no,
                    'expiry_date' => indian_date($pb->expiry_date),
                    'raw_expiry' => $pb->expiry_date,
                    'mrp' => (float) $pb->mrp,
                    'ptr' => (float) ($pb->purchase_rate ?? 0),
                    'price' => (float) $pb->selling_price,
                    'stock_qty' => (int) $pb->stock_qty,
                    'is_fefo' => ($index === 0),
                ];
            })->values()->toArray();

            $totalProductStock = $product->batches->sum('stock_qty');
            $prodCode = $product->product_code ?? ('DAV-PRD-' . str_pad($product->id, 6, '0', STR_PAD_LEFT));

            $firstBatch = count($productBatches) > 0 ? $productBatches[0] : null;

            $result[] = [
                'product_id' => $product->id,
                'product_code' => $prodCode,
                'batch_id' => $firstBatch ? $firstBatch['id'] : null,
                'brand_name' => $product->name,
                'composition' => $comp,
                'strength' => $strength,
                'pack_size' => $packSizeStr,
                'selling_unit' => $product->selling_unit ?? 'Strip',
                'units_per_pack' => $unitsInPack,
                'default_qty' => $unitsInPack,
                'company_name' => $product->company->name ?? 'Pharma',
                'mrp' => $firstBatch ? (float)$firstBatch['mrp'] : (float)($product->mrp ?? 0),
                'ptr' => $firstBatch ? (float)$firstBatch['ptr'] : (float)($product->purchase_rate ?? 0),
                'price' => $firstBatch ? (float)$firstBatch['price'] : (float)($product->mrp ?? 0),
                'stock_qty' => (int) $totalProductStock,
                'batch_no' => $firstBatch ? $firstBatch['batch_no'] : 'DEFAULT',
                'mfg_date' => 'N/A',
                'expiry_date' => $firstBatch ? $firstBatch['expiry_date'] : '--',
                'raw_expiry' => $firstBatch ? $firstBatch['raw_expiry'] : null,
                'gst' => (float) ($product->gst_rate ?? 12),
                'schedule' => $product->schedule ?? 'OTC',
                'rack_number' => $product->rack_number ?? 'General',
                'batches' => $productBatches,
            ];
        }

        return response()->json($result);
    }

    public function printBill($id)
    {
        $bill = Bill::with(['outlet', 'items.product', 'customer', 'doctor', 'creator'])->findOrFail($id);
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            $userOutletId = (int) ($user->outlet_id ?? 1);
            if ($bill->store_id && (int) $bill->store_id !== $userOutletId) {
                abort(403, 'Unauthorized access: Cannot print invoice from another outlet.');
            }
        }
        return view('modules.billing.print', compact('bill'));
    }

    public function salesReturn(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'reason' => 'required|string|max:255',
        ]);

        return DB::transaction(function () use ($request) {
            $bill = Bill::with('items.batch')->findOrFail($request->input('bill_id'));

            if ($bill->status === 'Returned') {
                return back()->with('error', 'This bill has already been returned.');
            }

            $returnsData = $request->input('returns', []);
            $totalRefundAmount = 0;
            $itemsReturnedCount = 0;

            if (!empty($returnsData)) {
                // Item-Level Specific Return
                foreach ($bill->items as $item) {
                    if (isset($returnsData[$item->id]) && !empty($returnsData[$item->id]['selected'])) {
                        $qtyToReturn = min((int)($returnsData[$item->id]['qty'] ?? $item->quantity), $item->quantity);
                        if ($qtyToReturn > 0) {
                            if ($item->batch) {
                                $item->batch->increment('stock_qty', $qtyToReturn);
                                \App\Services\ShortbookService::recalculate($item->product_id, 'Return');
                            }
                            $itemUnitPrice = ($item->quantity > 0) ? ($item->total_amount / $item->quantity) : $item->unit_price;
                            $itemRefund = $itemUnitPrice * $qtyToReturn;
                            $totalRefundAmount += $itemRefund;
                            $itemsReturnedCount++;
                        }
                    }
                }
                if ($itemsReturnedCount === 0) {
                    return back()->with('error', 'Please select at least one medicine item to return.');
                }
            } else {
                // Entire Bill Return
                foreach ($bill->items as $item) {
                    if ($item->batch) {
                        $item->batch->increment('stock_qty', $item->quantity);
                        \App\Services\ShortbookService::recalculate($item->product_id, 'Return');
                    }
                }
                $totalRefundAmount = $bill->net_amount;
            }

            $returnNo = 'RET-' . date('Ymd') . '-' . str_pad(DB::table('bill_returns')->count() + 1, 4, '0', STR_PAD_LEFT);

            DB::table('bill_returns')->insert([
                'return_no' => $returnNo,
                'bill_id' => $bill->id,
                'bill_no' => $bill->bill_no,
                'return_date' => now(),
                'refund_amount' => round($totalRefundAmount, 2),
                'payment_mode' => $bill->payment_mode,
                'reason' => $request->input('reason'),
                'created_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $bill->update([
                'status' => 'Returned',
                'hold_reason' => 'Returned: ' . $request->input('reason'),
                'updated_by' => Auth::id(),
            ]);

            log_activity('POS Billing', 'Sales Return', "Processed Return {$returnNo} for Bill {$bill->bill_no}. Restored inventory items. Refund: ₹" . number_format($totalRefundAmount, 2));

            return redirect()->route('billing.show', $bill->id)->with('success', "Sales Return {$returnNo} processed successfully! Refund Amount: ₹" . number_format($totalRefundAmount, 2));
        });
    }

    /**
     * Display Active Bills / Saved Drafts Page.
     */
    public function saved(Request $request)
    {
        $this->updateInactiveBillsStatus();

        $savedBills = Bill::with(['customer', 'items.product', 'items.batch', 'creator'])
            ->whereIn('status', ['Hold', 'Saved', 'Draft', 'Inactive'])
            ->latest('updated_at')
            ->paginate(15);

        $holdBills = $savedBills;

        return view('modules.billing.saved', compact('savedBills', 'holdBills'));
    }

    /**
     * API: Get Count of Active/Unfinalized Bills for Header Badge.
     */
    public function activeBillsCountApi()
    {
        $count = Bill::whereIn('status', ['Hold', 'Saved', 'Draft', 'Inactive'])->count();
        return response()->json(['count' => $count]);
    }

    /**
     * API: Get List of Active/Unfinalized Bills with Items & 24h Inactive Notice.
     */
    public function activeBillsApi()
    {
        $this->updateInactiveBillsStatus();

        $bills = Bill::with(['customer', 'items.product', 'items.batch'])
            ->whereIn('status', ['Hold', 'Saved', 'Draft', 'Inactive'])
            ->latest('updated_at')
            ->get();

        $result = $bills->map(function ($b) {
            $isInactive = $b->status === 'Inactive' || Carbon::parse($b->updated_at)->lt(Carbon::now()->subHours(24));
            return [
                'id' => $b->id,
                'bill_no' => $b->bill_no,
                'customer_name' => $b->customer_name,
                'customer_phone' => $b->customer_phone,
                'doctor_name' => $b->doctor_name,
                'payment_mode' => $b->payment_mode,
                'net_amount' => (float) $b->net_amount,
                'items_count' => $b->items->count(),
                'status' => $b->status,
                'is_inactive' => $isInactive,
                'inactive_notice' => $isInactive ? 'This bill has been inactive for 24 hours.' : null,
                'updated_at_formatted' => Carbon::parse($b->updated_at)->format('d-m-Y h:i A'),
                'created_at_formatted' => Carbon::parse($b->created_at)->format('d-m-Y h:i A'),
            ];
        });

        return response()->json([
            'count' => $result->count(),
            'bills' => $result,
        ]);
    }

    /**
     * Get WhatsApp Web Share Data & Validate Cross-Outlet Security (Step 84A).
     */
    public function getWhatsAppShareData(Request $request, $id)
    {
        $user = Auth::user();
        $bill = Bill::with(['customer', 'outlet'])->findOrFail($id);

        // Cross-outlet authorization check (Requirement 11)
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            if ($user->outlet_id && $bill->store_id != $user->outlet_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'UNAUTHORIZED ACCESS: You cannot access invoices from another outlet.'
                ], 403);
            }
        }

        $normPhone = Bill::normalizeWhatsAppPhone($bill->customer_phone);

        return response()->json([
            'success' => true,
            'bill_id' => $bill->id,
            'bill_no' => $bill->bill_no,
            'customer_name' => $bill->customer_name ?: 'Valued Customer',
            'customer_phone' => $bill->customer_phone,
            'normalized_phone' => $normPhone,
            'has_valid_mobile' => !empty($normPhone),
            'net_amount' => (float) $bill->net_amount,
            'message_text' => $bill->getWhatsAppPreFilledMessage(),
            'whatsapp_url' => $normPhone ? "https://web.whatsapp.com/send?phone={$normPhone}&text=" . urlencode($bill->getWhatsAppPreFilledMessage()) : null,
            'print_url' => route('billing.print', $bill->id),
        ]);
    }

    /**
     * API: Discard Unfinalized Active Bill.
     */
    public function discardActiveBill(Request $request, $id)
    {
        $bill = Bill::findOrFail($id);

        if ($bill->status === 'Completed') {
            return response()->json([
                'success' => false,
                'message' => 'Finalized bills cannot be discarded.',
            ], 403);
        }

        DB::transaction(function () use ($bill) {
            $billNo = $bill->bill_no;
            $bill->items()->delete();
            $bill->delete();

            log_activity('POS Billing', 'Discard Active Bill', "Discarded unfinalized active bill {$billNo}. Not recorded as a sale.");
        });

        $activeCount = Bill::whereIn('status', ['Hold', 'Saved', 'Draft', 'Inactive'])->count();

        return response()->json([
            'success' => true,
            'message' => 'Active bill discarded successfully.',
            'active_count' => $activeCount,
        ]);
    }

    /**
     * Admin-Only: Render Finalized Bill Edit Form.
     */
    public function adminEditForm($id)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized. Finalized bill editing is strictly restricted to Administrators.');
        }

        $bill = Bill::with(['items.product', 'items.batch', 'customer', 'doctor'])->findOrFail($id);
        $customers = Customer::orderBy('name')->get();
        $doctors = Doctor::where('status', 'active')->orderBy('name')->get();
        $batches = Batch::with('product.company')->where('stock_qty', '>', 0)->get();

        return view('modules.billing.admin_edit', compact('bill', 'customers', 'doctors', 'batches'));
    }

    /**
     * Admin-Only: Update Finalized Bill with Audit Trail.
     */
    public function adminUpdateBill(Request $request, $id)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized. Finalized bill editing is strictly restricted to Administrators.');
        }

        $bill = Bill::with('items')->findOrFail($id);

        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|min:10|max:15',
            'doctor_name' => 'required|string|max:255',
            'edit_reason' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($request, $bill) {
            $user = Auth::user();
            $originalData = $bill->load('items')->toArray();

            $bill->update([
                'customer_name' => $request->input('customer_name'),
                'customer_phone' => $request->input('customer_phone'),
                'doctor_name' => $request->input('doctor_name'),
                'updated_by' => $user->id,
            ]);

            $newData = $bill->fresh('items')->toArray();

            \App\Models\BillAudit::create([
                'bill_id' => $bill->id,
                'bill_no' => $bill->bill_no,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'original_data' => $originalData,
                'new_data' => $newData,
                'reason' => $request->input('edit_reason'),
            ]);

            log_activity('POS Billing', 'Admin Edit Bill', "Admin {$user->name} edited finalized bill {$bill->bill_no}. Reason: {$request->input('edit_reason')}");
        });

        return redirect()->route('billing.show', $bill->id)->with('success', "Finalized Invoice {$bill->bill_no} updated by Admin with complete Audit Trail.");
    }

    /**
     * PART A: Minimal Isolated Medicine Search Endpoint
     * GET /billing/live-medicine-search?q=TERM
     */
    public function liveMedicineSearch(Request $request)
    {
        $user = Auth::user();
        $ownerId = self::getAccountOwnerId($user);
        $q = trim($request->input('q', ''));

        if (empty($q)) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'results' => []
            ]);
        }

        $query = Product::query();

        if ($ownerId) {
            $query->where(function ($aq) use ($ownerId) {
                $aq->where('created_by', $ownerId)
                   ->orWhere('created_by', 1)
                   ->orWhereNull('created_by');
            });
        }

        $terms = array_filter(explode(' ', preg_replace('/[^\w\s]/', ' ', $q)));

        $query->where(function ($sub) use ($q, $terms) {
            $sub->where('name', 'like', "%{$q}%")
                ->orWhere('composition', 'like', "%{$q}%")
                ->orWhere('product_code', 'like', "%{$q}%")
                ->orWhere('hsn_code', 'like', "%{$q}%")
                ->orWhere('id', $q);
            foreach ($terms as $t) {
                if (strlen($t) >= 2) {
                    $sub->orWhere('name', 'like', "%{$t}%")
                       ->orWhere('composition', 'like', "%{$t}%");
                }
            }
        });

        $products = $query->take(10)->get();
        $results = [];

        foreach ($products as $p) {
            $results[] = [
                'id' => $p->id,
                'name' => $p->name,
                'composition' => $p->composition ?? 'Generic Salt',
                'pack_size' => $p->pack_size ?? '1 x 10 Tablets',
                'product_code' => $p->product_code
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($results),
            'results' => $results
        ]);
    }

    /**
     * PART B: Minimal Isolated Customer Search Endpoint
     * GET /billing/live-customer-search?q=TERM
     */
    public function liveCustomerSearch(Request $request)
    {
        $user = Auth::user();
        $ownerId = self::getAccountOwnerId($user);
        $q = trim($request->input('q', ''));

        if (empty($q)) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'results' => []
            ]);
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
                'name' => $c->name,
                'mobile' => $c->phone
            ];
        }

        foreach ($billCustomers as $b) {
            $phone = $b->customer_phone ?? '';
            $cleanP = preg_replace('/[^\d]/', '', $phone);
            $key = !empty($cleanP) ? $cleanP : ('name_' . strtolower(trim($b->customer_name)));
            if (!isset($resultsMap[$key])) {
                $resultsMap[$key] = [
                    'id' => null,
                    'name' => $b->customer_name,
                    'mobile' => $phone
                ];
            }
        }

        $results = array_values($resultsMap);

        return response()->json([
            'success' => true,
            'count' => count($results),
            'results' => $results
        ]);
    }

    /**
     * Dedicated POS Sale Invoice Medicine Search Pipeline (Clean New Implementation)
     * GET /billing/search/medicines?q={query}&mode={mode}
     */
    public function searchMedicinesPipeline(Request $request)
    {
        try {
            $user = Auth::user();
            $ownerId = self::getAccountOwnerId($user);
            $q = trim($request->input('q', ''));
            $mode = strtolower(trim($request->input('mode', 'brand')));

            if (empty($q)) {
                return response()->json(['success' => true, 'results' => []]);
            }

            $now = \Carbon\Carbon::now()->startOfDay();

            $query = Product::with(['company', 'batches' => function ($bq) use ($now) {
                $bq->whereDate('expiry_date', '>=', $now)->orderBy('expiry_date', 'asc');
            }]);

            if ($ownerId) {
                $query->where(function ($aq) use ($ownerId) {
                    $aq->where('created_by', $ownerId)
                       ->orWhere('created_by', 1)
                       ->orWhereNull('created_by');
                });
            }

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
                $availableBatches = $p->batches->where('stock_qty', '>', 0);
                if ($availableBatches->isEmpty()) {
                    $availableBatches = $p->batches;
                }

                foreach ($availableBatches as $b) {
                    $batchList[] = [
                        'batch_id' => $b->id,
                        'batch_no' => $b->batch_no,
                        'expiry' => $b->expiry_date ? \Carbon\Carbon::parse($b->expiry_date)->format('d-m-Y') : 'N/A',
                        'mrp' => (float) ($b->mrp ?? $p->mrp),
                        'discount' => 0,
                        'gst' => (float) ($p->gst_percent ?? 12),
                        'price' => (float) ($b->selling_price ?? $p->mrp),
                        'stock_qty' => (int) $b->stock_qty,
                    ];
                }

                $results[] = [
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'composition' => $p->composition ?? 'Generic Salt',
                    'pack_size' => $p->pack_size ?? '1 x 10 Tablets',
                    'product_code' => $p->product_code,
                    'rack_number' => $p->rack_number ?? 'General',
                    'batches' => $batchList,
                ];
            }

            return response()->json([
                'success' => true,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Medicine search error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to load medicines. Please try again.',
                'results' => [],
            ], 500);
        }
    }

    /**
     * Dedicated POS Sale Invoice Customer Search Pipeline (Clean New Implementation)
     * GET /billing/search/customers?q={query}
     */
    public function searchCustomersPipeline(Request $request)
    {
        try {
            $user = Auth::user();
            $ownerId = self::getAccountOwnerId($user);
            $q = trim($request->input('q', ''));

            if (empty($q)) {
                return response()->json(['success' => true, 'results' => []]);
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

            $customers = $custQuery->take(15)->get();

            // Also search historical sales history
            $billQuery = Bill::whereNotNull('customer_name');
            $billQuery->where(function ($sub) use ($q, $cleanPhone) {
                $sub->where('customer_name', 'like', "%{$q}%");
                if (!empty($cleanPhone)) {
                    $sub->orWhere('customer_phone', 'like', "%{$cleanPhone}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                }
            });

            $billCustomers = $billQuery->latest('id')->take(15)->get();

            $resultsMap = [];

            foreach ($customers as $c) {
                $key = !empty($c->phone) ? preg_replace('/[^\d]/', '', $c->phone) : ('name_' . strtolower(trim($c->name)));
                $resultsMap[$key] = [
                    'customer_id' => $c->id,
                    'name' => $c->name,
                    'mobile' => $c->phone,
                ];
            }

            foreach ($billCustomers as $b) {
                $phone = $b->customer_phone ?? '';
                $cleanP = preg_replace('/[^\d]/', '', $phone);
                $key = !empty($cleanP) ? $cleanP : ('name_' . strtolower(trim($b->customer_name)));
                if (!isset($resultsMap[$key])) {
                    $resultsMap[$key] = [
                        'customer_id' => null,
                        'name' => $b->customer_name,
                        'mobile' => $phone,
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'results' => array_values($resultsMap),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Customer search error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to load customers. Please try again.',
                'results' => [],
            ], 500);
        }
    }

    /**
     * Temporary Debug Endpoint: Billing Data Overview
     */
    public function debugBillingData(Request $request)
    {
        $user = Auth::user();
        $dbConn = DB::connection()->getName();
        $dbPath = DB::connection()->getDatabaseName();

        $ownerId = self::getAccountOwnerId($user);

        $totalProducts = Product::count();
        $paracetamolMatches = Product::where('name', 'like', '%paracetamol%')
            ->orWhere('composition', 'like', '%paracetamol%')
            ->get(['id', 'product_code', 'name', 'composition', 'created_by']);
            
        $augmentinMatches = Product::where('name', 'like', '%augmentin%')
            ->orWhere('composition', 'like', '%augmentin%')
            ->get(['id', 'product_code', 'name', 'composition', 'created_by']);

        $totalCustomers = Customer::count();
        $jontyMatches = Customer::where('name', 'like', '%jonty%')->get(['id', 'name', 'phone', 'created_by']);
        $mobileMatches = Customer::where('phone', 'like', '%7413895252%')->orWhere('phone', 'like', '%9000000001%')->get(['id', 'name', 'phone', 'created_by']);

        return response()->json([
            'database' => [
                'connection' => $dbConn,
                'database_path' => $dbPath,
            ],
            'auth' => [
                'user_id' => $user ? $user->id : null,
                'user_name' => $user ? $user->name : null,
                'account_id' => $ownerId,
                'tenant_id' => $ownerId,
                'store_id' => $ownerId,
            ],
            'products' => [
                'total' => $totalProducts,
                'paracetamol_matches' => $paracetamolMatches,
                'augmentin_matches' => $augmentinMatches,
            ],
            'customers' => [
                'total' => $totalCustomers,
                'jonty_matches' => $jontyMatches,
                'mobile_matches' => $mobileMatches,
            ],
        ]);
    }

    /**
     * Temporary Debug Endpoint: Billing Search Query Tester
     */
    public function debugBillingSearch(Request $request)
    {
        $type = $request->input('type', 'medicine');
        $q = trim($request->input('q', ''));

        if ($type === 'customer') {
            $results = $this->searchCustomers($request)->getData(true);
            return response()->json([
                'type' => $type,
                'query' => $q,
                'count' => count($results),
                'results' => $results,
            ]);
        }

        $results = $this->searchMedicines($request)->getData(true);
        return response()->json([
            'type' => $type,
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Internal Helper: Flag bills older than 24 hours as Inactive.
     */
    private function updateInactiveBillsStatus()
    {
        Bill::whereIn('status', ['Hold', 'Saved', 'Draft'])
            ->where('updated_at', '<', Carbon::now()->subHours(24))
            ->update(['status' => 'Inactive']);
    }
}

