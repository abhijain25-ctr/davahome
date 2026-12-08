<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasterController extends Controller
{
    // ==========================================
    // 1. PRODUCT MASTER (Admin Only)
    // ==========================================
    public function products(Request $request)
    {
        $query = Product::with(['company', 'batches']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('hsn_code', 'like', "%{$search}%");
        }

        if ($request->filled('schedule')) {
            $query->where('schedule', $request->input('schedule'));
        }

        $products = $query->latest()->paginate(15);
        $companies = Company::where('status', 'active')->orderBy('name')->get();

        return view('modules.masters.products', compact('products', 'companies'));
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'composition' => 'nullable|string',
            'company_id' => 'required|exists:companies,id',
            'hsn_code' => 'required|string|max:20',
            'drug_class' => 'required|in:OTC,H,H1,X,Other',
            'unit' => 'required|string|max:50',
            'pack_size' => 'nullable|string|max:50',
            'selling_unit' => 'nullable|string|max:50',
            'units_per_pack' => 'nullable|integer|min:1',
            'gst_rate' => 'required|numeric|min:0|max:28',
            'min_stock_level' => 'required|integer|min:0',
            'rack_number' => 'nullable|string|max:50',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['schedule'] = $validated['drug_class'];
        $product = Product::create($validated);

        log_activity('Product Master', 'Create Product', "Created product {$product->name} (Drug Class: {$product->drug_class}).");

        return redirect()->route('masters.products')->with('success', "Product '{$product->name}' created successfully!");
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'composition' => 'nullable|string',
            'company_id' => 'required|exists:companies,id',
            'hsn_code' => 'required|string|max:20',
            'drug_class' => 'required|in:OTC,H,H1,X,Other',
            'unit' => 'required|string|max:50',
            'pack_size' => 'nullable|string|max:50',
            'selling_unit' => 'nullable|string|max:50',
            'units_per_pack' => 'nullable|integer|min:1',
            'gst_rate' => 'required|numeric|min:0|max:28',
            'min_stock_level' => 'required|integer|min:0',
            'rack_number' => 'nullable|string|max:50',
        ]);

        $validated['updated_by'] = Auth::id();
        $validated['schedule'] = $validated['drug_class'];
        $product->update($validated);

        log_activity('Product Master', 'Update Product', "Updated product {$product->name} (Drug Class: {$product->drug_class}).");

        return redirect()->route('masters.products')->with('success', "Product '{$product->name}' updated successfully!");
    }

    // ==========================================
    // 2. COMPANY MASTER (Admin Only)
    // ==========================================
    public function companies(Request $request)
    {
        $query = Company::withCount('products');
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        $companies = $query->latest()->paginate(15);
        return view('modules.masters.companies', compact('companies'));
    }

    public function storeCompany(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
        ]);

        $validated['created_by'] = Auth::id();
        $company = Company::create($validated);

        log_activity('Company Master', 'Create Company', "Registered pharma company {$company->name}.");

        return redirect()->route('masters.companies')->with('success', "Company '{$company->name}' added successfully!");
    }

    // ==========================================
    // 3. SUPPLIER MASTER (Admin Only)
    // ==========================================
    public function suppliers(Request $request)
    {
        $query = Supplier::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%")
                  ->orWhere('company_name', 'like', "%{$request->search}%")
                  ->orWhere('gstin', 'like', "%{$request->search}%");
        }
        $suppliers = $query->latest()->paginate(15);
        return view('modules.masters.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'gstin' => 'nullable|string|max:20',
            'dl_number' => 'nullable|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'opening_balance' => 'nullable|numeric',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['city'] = $request->input('city') ?: 'Jaipur';
        $validated['state'] = $request->input('state') ?: 'Rajasthan';
        $validated['gstin'] = $request->input('gstin') ?: $request->input('gst_number');
        $supplier = Supplier::create($validated);

        log_activity('Supplier Master', 'Create Supplier', "Added wholesaler distributor {$supplier->name} (GSTIN: {$supplier->gstin}).");

        return redirect()->route('masters.suppliers')->with('success', "Supplier '{$supplier->name}' registered successfully!");
    }

    // ==========================================
    // 4. DOCTOR MASTER (Admin & Pharmacist)
    // ==========================================
    public function doctors(Request $request)
    {
        $query = Doctor::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%")
                  ->orWhere('registration_no', 'like', "%{$request->search}%")
                  ->orWhere('hospital_name', 'like', "%{$request->search}%");
        }
        $doctors = $query->latest()->paginate(15);
        return view('modules.masters.doctors', compact('doctors'));
    }

    public function storeDoctor(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'qualification' => 'nullable|string|max:255',
            'registration_no' => 'nullable|string|max:100',
            'hospital_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
        ]);

        $validated['created_by'] = Auth::id();
        $doctor = Doctor::create($validated);

        log_activity('Doctor Master', 'Create Doctor', "Registered medical practitioner {$doctor->name} (Reg No: {$doctor->registration_no}).");

        return redirect()->route('masters.doctors')->with('success', "Doctor '{$doctor->name}' added successfully!");
    }

    // ==========================================
    // 5. CUSTOMER MASTER & ANALYTICS (Admin & Pharmacist)
    // ==========================================
    public function customers(Request $request)
    {
        $dateFilter = $request->input('date_filter', 'all');
        $filterType = $request->input('filter_type', 'all');
        $search = trim($request->input('search', ''));

        // Compute date boundaries
        $startDate = null;
        $endDate = null;
        if ($dateFilter === 'today') {
            $startDate = \Carbon\Carbon::today()->startOfDay();
            $endDate = \Carbon\Carbon::today()->endOfDay();
        } elseif ($dateFilter === 'this_month') {
            $startDate = \Carbon\Carbon::now()->startOfMonth();
            $endDate = \Carbon\Carbon::now()->endOfMonth();
        } elseif ($dateFilter === 'last_3_months') {
            $startDate = \Carbon\Carbon::now()->subMonths(3)->startOfDay();
            $endDate = \Carbon\Carbon::now()->endOfDay();
        } elseif ($dateFilter === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->input('end_date'))->endOfDay();
        }

        // Real completed sales data per customer
        $customersQuery = Customer::query()->with(['doctor', 'group', 'tags']);

        if ($search !== '') {
            $customersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Group Filter
        $groupIdFilter = $request->input('group_id');
        if (!empty($groupIdFilter)) {
            $customersQuery->where('group_id', $groupIdFilter);
        }

        // Tag Filter (Single tag_id or tag_ids array / comma-separated)
        $tagIdFilter = $request->input('tag_id');
        if (!empty($tagIdFilter)) {
            $customersQuery->whereHas('tags', function ($q) use ($tagIdFilter) {
                $q->where('customer_tags.id', $tagIdFilter);
            });
        }

        $tagIdsFilter = $request->input('tag_ids');
        if (!empty($tagIdsFilter)) {
            $tagIds = is_array($tagIdsFilter) ? $tagIdsFilter : explode(',', $tagIdsFilter);
            $tagIds = array_filter(array_map('intval', $tagIds));
            if (!empty($tagIds)) {
                $customersQuery->whereHas('tags', function ($q) use ($tagIds) {
                    $q->whereIn('customer_tags.id', $tagIds);
                });
            }
        }

        $allCustomers = $customersQuery->get();

        // Calculate metrics per customer from completed bills ONLY (excluding returns/drafts)
        $processedCustomers = $allCustomers->map(function ($c) use ($startDate, $endDate) {
            $billsQuery = \App\Models\Bill::where('customer_phone', $c->phone)
                ->where('status', 'Completed');

            $firstBill = (clone $billsQuery)->oldest('bill_date')->first();
            $lastBill = (clone $billsQuery)->latest('bill_date')->first();
            $totalBills = (clone $billsQuery)->count();
            $totalPurchase = (clone $billsQuery)->sum('net_amount');

            $firstDate = $firstBill ? \Carbon\Carbon::parse($firstBill->bill_date) : null;
            $lastDate = $lastBill ? \Carbon\Carbon::parse($lastBill->bill_date) : null;

            // Is New Customer? First bill falls within selected date window
            $isNew = false;
            if ($firstDate) {
                if ($startDate && $endDate) {
                    $isNew = $firstDate->gte($startDate) && $firstDate->lte($endDate);
                } else {
                    // Overall: created within last 30 days
                    $isNew = $firstDate->gte(\Carbon\Carbon::now()->subDays(30));
                }
            }

            $isRepeat = $totalBills > 1;

            $c->first_bill_date = $firstDate ? indian_date($firstDate) : '-';
            $c->last_bill_date = $lastDate ? indian_date($lastDate) : '-';
            $c->last_bill_no = $lastBill ? $lastBill->bill_no : '-';
            $c->last_bill_amount = $lastBill ? (float)$lastBill->net_amount : 0.00;
            $c->total_bills_count = $totalBills;
            $c->total_purchase_amount = (float)$totalPurchase;
            $c->is_new_customer = $isNew;
            $c->is_repeat_customer = $isRepeat;

            return $c;
        });

        // Calculate summary counts
        $totalCount = $processedCustomers->filter(fn($c) => $c->total_bills_count > 0)->count();
        $newCount = $processedCustomers->filter(fn($c) => $c->is_new_customer)->count();
        $repeatCount = $processedCustomers->filter(fn($c) => $c->is_repeat_customer)->count();

        // Apply tab filter
        if ($filterType === 'new') {
            $processedCustomers = $processedCustomers->filter(fn($c) => $c->is_new_customer);
        } elseif ($filterType === 'repeat') {
            $processedCustomers = $processedCustomers->filter(fn($c) => $c->is_repeat_customer);
        }

        $doctors = Doctor::where('status', 'active')->get();
        $availableGroups = \App\Models\CustomerGroup::where('status', 'ACTIVE')->orderBy('name')->get();
        $availableTags = \App\Models\CustomerTag::where('status', 'ACTIVE')->orderBy('name')->get();

        return view('modules.masters.customers', compact(
            'processedCustomers', 
            'doctors', 
            'totalCount', 
            'newCount', 
            'repeatCount', 
            'dateFilter', 
            'filterType', 
            'search',
            'availableGroups',
            'availableTags',
            'groupIdFilter',
            'tagIdFilter'
        ));
    }

    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'doctor_id' => 'nullable|exists:doctors,id',
            'group_id' => 'nullable|exists:customer_groups,id',
            'gender' => 'nullable|in:Male,Female,Other',
            'age' => 'nullable|integer|min:1|max:120',
        ]);

        $validated['created_by'] = Auth::id();
        $customer = Customer::create($validated);

        log_activity('Customer Master', 'Create Customer', "Registered customer patient {$customer->name} (Phone: {$customer->phone}).");

        return redirect()->route('masters.customers')->with('success', "Customer '{$customer->name}' added successfully!");
    }

    /**
     * Customer Profile Details & Complete Purchase History (Read-Only).
     */
    public function customerDetail($id)
    {
        $customer = Customer::with(['doctor', 'group', 'tags'])->findOrFail($id);
        
        // Completed bills only
        $bills = \App\Models\Bill::where('customer_phone', $customer->phone)
            ->where('status', 'Completed')
            ->latest('bill_date')
            ->get();

        $totalPurchase = $bills->sum('net_amount');
        $totalBills = $bills->count();
        $firstBill = $bills->last();
        $lastBill = $bills->first();

        return response()->json([
            'customer' => $customer,
            'group' => $customer->group ? ['id' => $customer->group->id, 'name' => $customer->group->name] : null,
            'tags' => $customer->tags->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug]),
            'total_purchase' => inr_format($totalPurchase),
            'total_bills' => $totalBills,
            'first_purchase_date' => $firstBill ? indian_date($firstBill->bill_date) : '-',
            'last_purchase_date' => $lastBill ? indian_date($lastBill->bill_date) : '-',
            'last_bill_no' => $lastBill ? $lastBill->bill_no : '-',
            'last_bill_amount' => $lastBill ? inr_format($lastBill->net_amount) : '-',
            'bills' => $bills->map(fn($b) => [
                'id' => $b->id,
                'bill_no' => $b->bill_no,
                'bill_date' => indian_date($b->bill_date, true),
                'amount' => inr_format($b->net_amount),
                'payment_mode' => $b->payment_mode,
                'status' => $b->status,
                'show_url' => route('billing.show', $b->id),
                'print_url' => route('billing.print', $b->id),
            ]),
        ]);
    }
}
