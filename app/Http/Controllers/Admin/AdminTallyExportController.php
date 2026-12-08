<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\TallyExportBatch;
use App\Services\TallyExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminTallyExportController extends Controller
{
    protected TallyExportService $exportService;

    public function __construct(TallyExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    /**
     * Tally Export Workspace Dashboard.
     */
    public function index(Request $request)
    {
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $outletId = $request->input('outlet_id') ? (int) $request->input('outlet_id') : null;

        $filters = [
            'transaction_type' => $request->input('transaction_type'),
            'payment_mode' => $request->input('payment_mode'),
        ];

        $outlets = Outlet::where('is_active', true)->get();
        $mappings = $this->exportService->getLedgerMappings($outletId);
        $validation = $this->exportService->validateExport($fromDate, $toDate, $outletId, $filters);
        $recentBatches = TallyExportBatch::with(['user', 'outlet'])->orderBy('id', 'desc')->take(10)->get();

        return view('admin.tally.index', compact(
            'fromDate',
            'toDate',
            'outletId',
            'outlets',
            'mappings',
            'validation',
            'recentBatches',
            'filters'
        ));
    }

    /**
     * AJAX Endpoint to Validate Export Preview.
     */
    public function validateExport(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $outletId = $request->input('outlet_id') ? (int) $request->input('outlet_id') : null;

        $filters = [
            'transaction_type' => $request->input('transaction_type'),
            'payment_mode' => $request->input('payment_mode'),
        ];

        $result = $this->exportService->validateExport($fromDate, $toDate, $outletId, $filters);

        return response()->json($result);
    }

    /**
     * Generate XML Export Batch.
     */
    public function generate(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $outletId = $request->input('outlet_id') ? (int) $request->input('outlet_id') : null;
        $allowDuplicate = $request->boolean('allow_duplicate', false);

        $filters = [
            'transaction_type' => $request->input('transaction_type'),
            'payment_mode' => $request->input('payment_mode'),
        ];

        try {
            $batch = $this->exportService->generateExportXml(
                auth()->id() ?: 1,
                $fromDate,
                $toDate,
                $outletId,
                $filters,
                $allowDuplicate
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Tally XML export batch {$batch->batch_number} generated successfully.",
                    'batch' => $batch,
                    'download_url' => route('admin.tally.download', $batch->id),
                ]);
            }

            return redirect()->route('admin.tally.index', [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'outlet_id' => $outletId,
            ])->with('success', "Tally XML batch {$batch->batch_number} generated successfully. Checksum: {$batch->checksum}");

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', 'Export Failed: ' . $e->getMessage());
        }
    }

    /**
     * Download Generated XML File.
     */
    public function download($id)
    {
        $batch = TallyExportBatch::findOrFail($id);
        $fullPath = Storage::disk('local')->path($batch->file_path);

        if (!file_exists($fullPath)) {
            // Re-generate file if missing on local disk
            $xmlContent = $this->exportService->buildTallyXml(
                $this->exportService->getTransactionsData($batch->from_date->format('Y-m-d'), $batch->to_date->format('Y-m-d'), $batch->outlet_id),
                $this->exportService->getLedgerMappings($batch->outlet_id),
                ['company_name' => 'DavaHome Pharmacy']
            );
            Storage::disk('local')->put($batch->file_path, $xmlContent);
        }

        return response()->download($fullPath, $batch->file_name, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    /**
     * History of Export Batches.
     */
    public function history()
    {
        $batches = TallyExportBatch::with(['user', 'outlet'])->orderBy('id', 'desc')->paginate(15);
        return view('admin.tally.history', compact('batches'));
    }

    /**
     * Save Custom Ledger Mappings.
     */
    public function saveMappings(Request $request)
    {
        $outletId = $request->input('outlet_id') ? (int) $request->input('outlet_id') : null;
        $mappings = $request->input('mappings', []);

        $this->exportService->saveLedgerMappings($mappings, $outletId);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Ledger mappings updated successfully.']);
        }

        return redirect()->back()->with('success', 'Tally Ledger Mappings saved successfully.');
    }
}
