<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\BillReturn;
use App\Models\BillReturnItem;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SalesReturnController extends Controller
{
    /**
     * GET /sales-return or /billing/sales-return
     */
    public function index(Request $request)
    {
        $billNo = trim($request->input('bill_no', ''));
        $recentBills = Bill::whereIn('status', ['Completed', 'Partially Returned', 'Returned'])
            ->latest('bill_date')
            ->limit(20)
            ->get();

        return view('modules.billing.sales_return', compact('billNo', 'recentBills'));
    }

    /**
     * GET /sales-return/fetch-invoice?bill_no=INV-...
     */
    public function fetchInvoice(Request $request)
    {
        try {
            $queryStr = trim($request->input('bill_no', $request->input('q', '')));
            if (empty($queryStr)) {
                return response()->json(['success' => false, 'message' => 'Please enter an invoice number.'], 422);
            }

            $bill = Bill::with(['items.product', 'items.batch', 'customer', 'doctor'])
                ->where('bill_no', $queryStr)
                ->orWhere('id', $queryStr)
                ->first();

            if (!$bill) {
                return response()->json(['success' => false, 'message' => "Invoice '{$queryStr}' not found."], 200);
            }

            $user = Auth::user();
            if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
                $userOutletId = (int) ($user->outlet_id ?? 1);
                if ($bill->store_id && (int) $bill->store_id !== $userOutletId) {
                    return response()->json(['success' => false, 'message' => "Unauthorized access: Invoice {$bill->bill_no} belongs to a different outlet."], 403);
                }
            }

            $items = [];
            foreach ($bill->items as $item) {
                $alreadyReturned = (int) BillReturnItem::where('bill_item_id', $item->id)->sum('quantity');
                $returnableQty = max(0, (int) $item->quantity - $alreadyReturned);

                $unitPrice = (float) $item->unit_price;
                $gstRate = (float) ($item->gst_rate ?? 12);
                $unitGst = $unitPrice * ($gstRate / 100);

                $prod = $item->product;
                $batch = $item->batch;

                $items[] = [
                    'bill_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_code' => $prod->product_code ?? ('PRD-' . $item->product_id),
                    'product_name' => $prod->name ?? $prod->product_name ?? 'Medicine',
                    'composition' => $prod->composition ?? $prod->salt_composition ?? '',
                    'pack_size' => $prod->pack_size ?? '1x10 Tablets',
                    'batch_id' => $item->batch_id,
                    'batch_no' => $item->batch_no,
                    'expiry_date' => $item->expiry_date ?? ($batch->expiry_date ?? '2028-12-31'),
                    'sold_qty' => (int) $item->quantity,
                    'already_returned_qty' => $alreadyReturned,
                    'returnable_qty' => $returnableQty,
                    'unit_price' => $unitPrice,
                    'gst_rate' => $gstRate,
                    'gst_amount' => round($unitGst * $item->quantity, 2),
                    'total_amount' => (float) $item->total_amount,
                ];
            }

            return response()->json([
                'success' => true,
                'invoice' => [
                    'id' => $bill->id,
                    'bill_no' => $bill->bill_no,
                    'bill_date' => Carbon::parse($bill->bill_date)->format('d/m/Y h:i A'),
                    'customer_name' => $bill->customer_name ?? 'Walk-in Customer',
                    'customer_phone' => $bill->customer_phone ?? '',
                    'doctor_name' => $bill->doctor_name ?? '',
                    'total_amount' => (float) $bill->total_amount,
                    'gst_amount' => (float) $bill->gst_amount,
                    'net_amount' => (float) $bill->net_amount,
                    'payment_mode' => $bill->payment_mode ?? 'Cash',
                    'status' => $bill->status,
                ],
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            Log::error('SalesReturnController fetchInvoice error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /sales-return/process
     */
    public function processReturn(Request $request)
    {
        $isAjax = $request->expectsJson() || $request->ajax() || $request->wantsJson();

        try {
            $billId = (int) $request->input('bill_id');
            $refundMode = trim($request->input('refund_mode', $request->input('payment_mode', 'Cash')));
            $reason = trim((string) $request->input('reason', $request->input('return_reason', '')));
            $inputItems = $request->input('items', []);

            if ($billId <= 0) {
                $msg = 'Invalid invoice selected for return.';
                return $isAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
            }

            // Inspect bill for outlet authorization before proceeding
            $bill = Bill::where('id', $billId)->first();
            if (!$bill) {
                $msg = "Original invoice not found.";
                return $isAjax ? response()->json(['success' => false, 'message' => $msg], 404) : redirect()->back()->with('error', $msg);
            }

            $user = Auth::user();
            if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
                $userOutletId = (int) ($user->outlet_id ?? 1);
                if ($bill->store_id && (int) $bill->store_id !== $userOutletId) {
                    $msg = "Unauthorized: Invoice {$bill->bill_no} belongs to a different outlet.";
                    return $isAjax ? response()->json(['success' => false, 'message' => $msg], 403) : redirect()->back()->with('error', $msg);
                }
            }

            if (empty($reason)) {
                $msg = 'Return reason is required.';
                return $isAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
            }

            if (empty($inputItems) || !is_array($inputItems)) {
                $msg = 'Please select at least one item to return.';
                return $isAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->route('sales-return.index', ['bill_no' => $bill->bill_no])->with('error', $msg);
            }

            $result = DB::transaction(function () use ($bill, $refundMode, $reason, $inputItems, $user) {
                // Lock bill for update
                $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->first();

                $nextReturnId = BillReturn::count() + 1;
                $returnNo = 'RET-' . date('Ymd') . '-' . str_pad($nextReturnId, 4, '0', STR_PAD_LEFT);

                $billReturn = new BillReturn();
                $billReturn->return_no = $returnNo;
                $billReturn->bill_id = $lockedBill->id;
                $billReturn->bill_no = $lockedBill->bill_no;
                $billReturn->return_date = Carbon::now('Asia/Kolkata');
                $billReturn->refund_amount = 0; // updated after item calculation
                $billReturn->payment_mode = ucfirst(strtolower($refundMode));
                $billReturn->reason = $reason;
                $billReturn->created_by = Auth::id() ?? ($user->id ?? 1);
                $billReturn->save();

                $totalRefundAmount = 0;
                $processedCount = 0;

                foreach ($inputItems as $row) {
                    $billItemId = (int) ($row['bill_item_id'] ?? 0);
                    $returnQty = (int) ($row['return_qty'] ?? $row['quantity'] ?? 0);

                    if ($billItemId <= 0 || $returnQty <= 0) {
                        continue;
                    }

                    // Lock original bill item
                    $billItem = BillItem::where('id', $billItemId)->where('bill_id', $lockedBill->id)->lockForUpdate()->first();
                    if (!$billItem) {
                        throw new \Exception("Bill item ID {$billItemId} not found for invoice {$lockedBill->bill_no}.");
                    }

                    // Calculate remaining returnable quantity
                    $alreadyReturned = (int) BillReturnItem::where('bill_item_id', $billItem->id)->sum('quantity');
                    $returnableQty = max(0, $billItem->quantity - $alreadyReturned);

                    if ($returnQty > $returnableQty) {
                        $prodName = Product::find($billItem->product_id)->name ?? 'Medicine';
                        throw new \Exception("Requested return quantity ({$returnQty}) exceeds remaining returnable quantity ({$returnableQty}) for '{$prodName}'.");
                    }

                    // Financial rate calculations
                    $unitPrice = (float) $billItem->unit_price;
                    $gstRate = (float) ($billItem->gst_rate ?? 12);
                    
                    $lineBase = $unitPrice * $returnQty;
                    $lineGst = $lineBase * ($gstRate / 100);
                    $lineTotal = $lineBase + $lineGst;

                    // Create Line Return Record
                    $returnItem = new BillReturnItem();
                    $returnItem->bill_return_id = $billReturn->id;
                    $returnItem->bill_id = $lockedBill->id;
                    $returnItem->bill_item_id = $billItem->id;
                    $returnItem->product_id = $billItem->product_id;
                    $returnItem->batch_id = $billItem->batch_id; // EXACT BATCH RESTORATION
                    $returnItem->batch_no = $billItem->batch_no;
                    $returnItem->expiry_date = $billItem->expiry_date;
                    $returnItem->quantity = $returnQty;
                    $returnItem->unit_price = $unitPrice;
                    $returnItem->gst_rate = $gstRate;
                    $returnItem->gst_amount = round($lineGst, 2);
                    $returnItem->total_amount = round($lineTotal, 2);
                    $returnItem->save();

                    // RESTORE INVENTORY STOCK TO EXACT ORIGINAL BATCH AT SELLING OUTLET
                    $originalBatch = Batch::where('id', $billItem->batch_id)->lockForUpdate()->first();
                    if ($originalBatch) {
                        $sellingOutletId = (int) ($lockedBill->store_id ?: 1);
                        $originalBatch->incrementLocationStock($sellingOutletId, $returnQty);
                    }

                    $totalRefundAmount += $lineTotal;
                    $processedCount++;
                }

                if ($processedCount === 0 || $totalRefundAmount <= 0) {
                    throw new \Exception("Please select at least one item with a valid return quantity.");
                }

                $roundedRefund = round($totalRefundAmount, 2);
                $billReturn->update(['refund_amount' => $roundedRefund]);

                // SYNC CASH REFUND TO OUTLET CASH LEDGER IF REFUNDED IN CASH
                $sellingOutletId = (int) ($lockedBill->store_id ?: 1);
                if (strtolower($refundMode) === 'cash' && $roundedRefund > 0) {
                    $creator = Auth::user();
                    $empName = $creator ? $creator->name : 'System';
                    $empCode = ($creator && !empty($creator->employee_id)) ? $creator->employee_id : 'EMP-' . str_pad($creator ? $creator->id : 1, 4, '0', STR_PAD_LEFT);

                    \App\Models\OutletCashTransaction::updateOrCreate(
                        [
                            'outlet_id' => $sellingOutletId,
                            'transaction_type' => 'CASH_REFUND',
                            'reference_no' => $billReturn->return_no,
                        ],
                        [
                            'amount' => $roundedRefund,
                            'cash_in' => 0,
                            'cash_out' => $roundedRefund,
                            'transaction_date' => date('Y-m-d'),
                            'status' => 'APPROVED',
                            'description' => "Cash Refund for Sales Return {$billReturn->return_no} (Inv #{$lockedBill->bill_no})",
                            'submitted_by' => $user->id ?? 1,
                            'submitted_employee_name' => $empName,
                            'submitted_employee_code' => $empCode,
                            'submitted_at' => now(),
                            'approved_by' => $user->id ?? 1,
                            'approved_at' => now(),
                        ]
                    );
                }

                // UPDATE ORIGINAL BILL RETURN STATUS
                $totalSoldQty = (int) BillItem::where('bill_id', $lockedBill->id)->sum('quantity');
                $totalReturnedQty = (int) BillReturnItem::where('bill_id', $lockedBill->id)->sum('quantity');

                if ($totalReturnedQty >= $totalSoldQty) {
                    $lockedBill->update(['status' => 'Returned']);
                } elseif ($totalReturnedQty > 0) {
                    $lockedBill->update(['status' => 'Partially Returned']);
                }

                // REVERSE EARNED LOYALTY POINTS PROPORTIONALLY (STEP 85)
                app(\App\Services\LoyaltyService::class)->processReturnReversal($lockedBill, $roundedRefund, $billReturn->id);

                return [
                    'success' => true,
                    'return_id' => $billReturn->id,
                    'return_no' => $billReturn->return_no,
                    'bill_no' => $lockedBill->bill_no,
                    'refund_amount' => $roundedRefund,
                    'status' => $lockedBill->fresh()->status,
                    'message' => "Sales return {$billReturn->return_no} processed successfully!"
                ];
            });

            if ($isAjax) {
                return response()->json($result);
            }

            return redirect()->route('sales-return.index', ['bill_no' => $bill->bill_no])->with('success', $result['message']);
        } catch (\Throwable $e) {
            Log::error('SalesReturnController processReturn error: ' . $e->getMessage());
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
