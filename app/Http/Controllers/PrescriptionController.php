<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Prescription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PrescriptionController extends Controller
{
    /**
     * Display Prescription Register Dashboard
     * GET /prescriptions
     */
    public function index(Request $request)
    {
        $query = Prescription::with(['customer', 'doctor', 'verifier', 'creator'])->latest();

        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('prescription_number', 'like', "%{$s}%")
                  ->orWhere('doctor_name', 'like', "%{$s}%")
                  ->orWhere('doctor_reg_no', 'like', "%{$s}%")
                  ->orWhereHas('customer', function ($cq) use ($s) {
                      $cq->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%");
                  });
            });
        }

        $prescriptions = $query->paginate(15);
        $customers = Customer::orderBy('name')->limit(50)->get();
        $doctors = Doctor::orderBy('name')->limit(50)->get();

        return view('modules.prescriptions.index', compact('prescriptions', 'customers', 'doctors'));
    }

    /**
     * Store Uploaded Prescription Document
     * POST /prescriptions/store
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'doctor_name' => 'nullable|string|max:255',
            'doctor_reg_no' => 'nullable|string|max:100',
            'prescription_date' => 'required|date',
            'prescription_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $filePath = null;
            if ($request->hasFile('prescription_file')) {
                // Secure private storage in storage/app/prescriptions
                $filePath = $request->file('prescription_file')->store('prescriptions', 'local');
            }

            $customer = Customer::find($request->input('customer_id'));
            $docId = $request->input('doctor_id');

            $prescription = Prescription::create([
                'prescription_number' => Prescription::generateNextRxNumber(),
                'customer_id' => $customer ? $customer->id : null,
                'doctor_id' => $docId ?: ($customer ? $customer->doctor_id : null),
                'doctor_name' => $request->input('doctor_name') ?: ($customer && $customer->doctor ? $customer->doctor->name : 'Ref. Doctor'),
                'doctor_reg_no' => $request->input('doctor_reg_no'),
                'prescription_date' => $request->input('prescription_date'),
                'file_path' => $filePath,
                'status' => 'PENDING',
                'notes' => $request->input('notes'),
                'created_by' => Auth::id(),
            ]);

            log_activity('Prescription', 'Uploaded', "Prescription {$prescription->prescription_number} uploaded for customer {$customer->name}.");

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Prescription {$prescription->prescription_number} recorded successfully.",
                    'prescription' => $prescription,
                ]);
            }

            return back()->with('success', "Prescription {$prescription->prescription_number} uploaded successfully.");
        } catch (\Throwable $e) {
            Log::error("Prescription upload error: " . $e->getMessage());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Secure Prescription File Viewer (Authenticated Only)
     * GET /prescriptions/{id}/file
     */
    public function viewFile($id)
    {
        $prescription = Prescription::findOrFail($id);
        if (!$prescription->file_path || !Storage::disk('local')->exists($prescription->file_path)) {
            abort(404, 'Prescription file not found.');
        }

        return response()->file(storage_path('app/' . $prescription->file_path));
    }

    /**
     * Pharmacist Verification Action
     * POST /prescriptions/{id}/verify
     */
    public function verify(Request $request, $id)
    {
        $prescription = Prescription::findOrFail($id);
        $status = $request->input('status', 'VERIFIED') === 'REJECTED' ? 'REJECTED' : 'VERIFIED';

        $prescription->update([
            'status' => $status,
            'notes' => $request->input('notes', $prescription->notes),
            'verified_by' => Auth::id(),
            'verified_at' => Carbon::now(),
        ]);

        log_activity('Prescription', 'Verification Updated', "Prescription {$prescription->prescription_number} marked as {$status}.");

        return back()->with('success', "Prescription {$prescription->prescription_number} status updated to {$status}.");
    }

    /**
     * API Search for POS Terminal Lookup
     * GET /prescriptions/api/search
     */
    public function searchApi(Request $request)
    {
        $customerId = $request->input('customer_id');
        $query = Prescription::with(['customer', 'doctor'])->where('status', 'VERIFIED')->latest();

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('prescription_number', 'like', "%{$q}%");
        }

        $results = $query->limit(20)->get()->map(function ($rx) {
            return [
                'id' => $rx->id,
                'prescription_number' => $rx->prescription_number,
                'doctor_name' => $rx->doctor_name,
                'doctor_reg_no' => $rx->doctor_reg_no,
                'prescription_date' => $rx->prescription_date ? $rx->prescription_date->format('d/m/Y') : '',
                'customer_name' => $rx->customer ? $rx->customer->name : '',
                'status' => $rx->status,
            ];
        });

        return response()->json(['success' => true, 'prescriptions' => $results]);
    }
}
