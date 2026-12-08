<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminProductController extends Controller
{
    /**
     * Product Master Listing Page (/admin/products).
     */
    public function index(Request $request)
    {
        $statusFilter = $request->input('status', 'All');
        $companyFilter = $request->input('company_id', 'All');
        $search = trim($request->input('search', ''));

        $query = Product::with('company')->orderBy('name', 'asc');

        if ($statusFilter !== 'All') {
            $query->where('status', strtolower($statusFilter));
        }

        if ($companyFilter !== 'All') {
            $query->where('company_id', $companyFilter);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('hsn_code', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(15)->withQueryString();
        $companies = Company::orderBy('name', 'asc')->get();

        return view('admin.products.index', compact(
            'products', 'companies', 'statusFilter', 'companyFilter', 'search'
        ));
    }

    /**
     * Store new Product Master.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_code' => 'nullable|string|max:50|unique:products,product_code',
            'name' => 'required|string|max:255',
            'composition' => 'nullable|string|max:255',
            'company_id' => 'nullable|exists:companies,id',
            'pack_size' => 'nullable|string|max:50',
            'hsn_code' => 'nullable|string|max:50',
            'gst_rate' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:active,inactive',
        ]);

        if (empty($validated['product_code'])) {
            $count = Product::count() + 1;
            $validated['product_code'] = 'PRD-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        }

        $validated['status'] = strtolower($validated['status']);
        $product = Product::create($validated);

        return redirect()->route('admin.products.index')
            ->with('success', "Product '{$product->name}' ({$product->product_code}) created successfully in Product Master!");
    }

    /**
     * Update Product Master.
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($product->id)],
            'name' => 'required|string|max:255',
            'composition' => 'nullable|string|max:255',
            'company_id' => 'nullable|exists:companies,id',
            'pack_size' => 'nullable|string|max:50',
            'hsn_code' => 'nullable|string|max:50',
            'gst_rate' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['status'] = strtolower($validated['status']);
        $product->update($validated);

        return redirect()->back()
            ->with('success', "Product Master record '{$product->name}' updated successfully!");
    }

    /**
     * Toggle Product Status (ACTIVE / INACTIVE).
     */
    public function toggleStatus(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $newStatus = $request->input('status', $product->status === 'active' ? 'inactive' : 'active');
        $product->status = strtolower($newStatus);
        $product->save();

        $msg = $newStatus === 'active'
            ? "Product '{$product->name}' is now ACTIVE."
            : "Product '{$product->name}' is now INACTIVE.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * API JSON Details for Modal Pre-fill.
     */
    public function showJson($id)
    {
        $product = Product::with('company')->findOrFail($id);
        return response()->json([
            'success' => true,
            'product' => $product,
        ]);
    }

    /**
     * Download Sample Bulk Import CSV Template
     * GET /admin/products/download-template
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="davahome_product_import_template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['product_code', 'name', 'composition', 'pack_size', 'hsn_code', 'schedule', 'gst_rate', 'min_stock_level', 'rack_number']);
            fputcsv($file, ['PRD-10001', 'Paracetamol 650mg Tablet', 'Paracetamol 650mg', '1x10 Tablets', '3004', 'OTC', '12.00', '20', 'Rack-A1']);
            fputcsv($file, ['PRD-10002', 'Amoxicillin 500mg Capsule', 'Amoxicillin Trihydrate 500mg', '1x10 Capsules', '3004', 'H', '12.00', '15', 'Rack-B2']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bulk Product Master CSV Import Processor
     * POST /admin/products/import
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            $path = $request->file('csv_file')->getRealPath();
            $handle = fopen($path, 'r');
            if (!$handle) {
                return back()->with('error', 'Unable to read uploaded CSV file.');
            }

            $header = fgetcsv($handle);
            if (!$header) {
                return back()->with('error', 'CSV file is empty.');
            }

            // Normalize header names
            $header = array_map(function ($h) {
                return strtolower(trim(str_replace(' ', '_', $h)));
            }, $header);

            $created = 0;
            $skipped = 0;
            $warnings = [];
            $rowNum = 1;

            DB::beginTransaction();

            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (count($row) < count($header)) {
                    $warnings[] = "Row {$rowNum}: Insufficient columns, skipped.";
                    $skipped++;
                    continue;
                }

                $data = array_combine($header, array_slice($row, 0, count($header)));
                $name = trim($data['name'] ?? '');

                if (empty($name)) {
                    $warnings[] = "Row {$rowNum}: Missing product name, skipped.";
                    $skipped++;
                    continue;
                }

                $code = trim($data['product_code'] ?? '');
                if (!empty($code) && Product::where('product_code', $code)->exists()) {
                    $warnings[] = "Row {$rowNum}: Product Code '{$code}' already exists, skipped duplicate.";
                    $skipped++;
                    continue;
                }

                if (empty($code)) {
                    $count = Product::count() + 1 + $created;
                    $code = 'PRD-' . str_pad($count, 5, '0', STR_PAD_LEFT);
                }

                Product::create([
                    'product_code' => $code,
                    'name' => $name,
                    'composition' => trim($data['composition'] ?? ''),
                    'pack_size' => trim($data['pack_size'] ?? '1x10 Tablets'),
                    'hsn_code' => trim($data['hsn_code'] ?? '3004'),
                    'schedule' => in_array(strtoupper(trim($data['schedule'] ?? '')), ['OTC', 'H', 'H1', 'X']) ? strtoupper(trim($data['schedule'])) : 'OTC',
                    'gst_rate' => is_numeric($data['gst_rate'] ?? null) ? (float) $data['gst_rate'] : 12.00,
                    'min_stock_level' => is_numeric($data['min_stock_level'] ?? null) ? (int) $data['min_stock_level'] : 10,
                    'rack_number' => trim($data['rack_number'] ?? 'Rack-1'),
                    'status' => 'active',
                ]);

                $created++;
            }

            fclose($handle);
            DB::commit();

            $summaryMsg = "Bulk Import Complete! Created: {$created} products. Skipped: {$skipped} rows.";
            if (!empty($warnings)) {
                $summaryMsg .= " Warnings: " . implode(' | ', array_slice($warnings, 0, 5));
            }

            return back()->with('success', $summaryMsg);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Bulk product import error: " . $e->getMessage());
            return back()->with('error', "Import failed: " . $e->getMessage());
        }
    }
}
