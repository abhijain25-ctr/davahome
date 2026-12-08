<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\CashbookEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashbookController extends Controller
{
    /**
     * Display Cashbook Register & Balance.
     */
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::today()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::today()->format('Y-m-d'));
        $type = $request->input('type', 'all');

        $query = CashbookEntry::with('creator')
            ->whereBetween('entry_date', [$startDate, $endDate]);

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $entries = $query->orderBy('entry_date', 'asc')->orderBy('id', 'asc')->get();

        // Calculate Cash Balances
        $totalCashIn = $entries->sum('cash_in');
        $totalCashOut = $entries->sum('cash_out');
        $netClosingCash = $totalCashIn - $totalCashOut;

        // Cash Sales from Bills
        $cashSalesToday = Bill::where('status', 'Completed')
            ->where('payment_mode', 'Cash')
            ->whereDate('bill_date', Carbon::today())
            ->sum('net_amount');

        return view('modules.cashbook.index', compact(
            'entries',
            'startDate',
            'endDate',
            'type',
            'totalCashIn',
            'totalCashOut',
            'netClosingCash',
            'cashSalesToday'
        ));
    }

    /**
     * Store Manual Cashbook Entry (Deposit / Withdrawal / Expense / Adjustment).
     */
    public function store(Request $request)
    {
        $request->validate([
            'entry_date' => 'required|date',
            'type' => 'required|in:deposit,withdrawal,expense,adjustment',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'reference_no' => 'nullable|string|max:100',
        ]);

        $cashIn = 0;
        $cashOut = 0;

        if (in_array($request->type, ['deposit', 'adjustment'])) {
            $cashIn = (float) $request->amount;
        } else {
            $cashOut = (float) $request->amount;
        }

        $lastEntry = CashbookEntry::orderBy('id', 'desc')->first();
        $prevBalance = $lastEntry ? (float) $lastEntry->running_balance : 0;
        $newBalance = $prevBalance + $cashIn - $cashOut;

        CashbookEntry::create([
            'entry_date' => $request->entry_date,
            'type' => $request->type,
            'reference_no' => $request->reference_no,
            'description' => $request->description,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'running_balance' => $newBalance,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('cashbook.index')->with('success', 'Cashbook entry recorded successfully!');
    }

    /**
     * Export Cashbook Register to Excel (.xlsx).
     */
    public function export(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::today()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::today()->format('Y-m-d'));
        $type = $request->input('type', 'all');

        $query = CashbookEntry::with('creator')
            ->whereBetween('entry_date', [$startDate, $endDate]);

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $entries = $query->orderBy('entry_date', 'asc')->orderBy('id', 'asc')->get();

        $filename = 'DAVAHOME_Cashbook_Report_' . date('Y-m-d') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($entries) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Date',
                'Transaction Type',
                'Reference No',
                'Description',
                'Cash In (Rs.)',
                'Cash Out (Rs.)',
                'Running Balance (Rs.)',
                'Created By',
            ]);

            foreach ($entries as $e) {
                fputcsv($file, [
                    indian_date($e->entry_date),
                    strtoupper($e->type),
                    $e->reference_no ?? 'N/A',
                    $e->description,
                    'Rs. ' . number_format($e->cash_in, 2),
                    'Rs. ' . number_format($e->cash_out, 2),
                    'Rs. ' . number_format($e->running_balance, 2),
                    $e->creator->name ?? 'System',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
