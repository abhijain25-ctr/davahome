<?php

namespace App\Services;

use App\Models\AdminReturn;
use App\Models\Bill;
use App\Models\BillReturn;
use App\Models\Company;
use App\Models\CustomerLedger;
use App\Models\Outlet;
use App\Models\OutletCashTransaction;
use App\Models\Purchase;
use App\Models\SupplierLedger;
use App\Models\TallyExportBatch;
use App\Models\TallyExportedTransaction;
use App\Models\TallyLedgerMapping;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TallyExportService
{
    /**
     * Default ledger mappings.
     */
    public function getDefaultMappings(): array
    {
        return [
            'sales_ledger' => 'Sales Account',
            'sales_return_ledger' => 'Sales Return Account',
            'purchase_ledger' => 'Purchase Account',
            'purchase_return_ledger' => 'Purchase Return Account',
            'cgst_output_ledger' => 'Output CGST',
            'sgst_output_ledger' => 'Output SGST',
            'igst_output_ledger' => 'Output IGST',
            'cgst_input_ledger' => 'Input CGST',
            'sgst_input_ledger' => 'Input SGST',
            'igst_input_ledger' => 'Input IGST',
            'debtors_ledger' => 'Sundry Debtors',
            'creditors_ledger' => 'Sundry Creditors',
            'cash_ledger' => 'Cash Account',
            'bank_ledger' => 'Bank Account',
            'upi_ledger' => 'UPI Collection Account',
            'card_ledger' => 'Card Swiping Account',
            'expense_ledger' => 'General Expenses',
        ];
    }

    /**
     * Get effective ledger mappings for an outlet (or global).
     */
    public function getLedgerMappings(?int $outletId = null): array
    {
        $defaults = $this->getDefaultMappings();
        $dbMappings = TallyLedgerMapping::where(function ($q) use ($outletId) {
            if ($outletId) {
                $q->where('outlet_id', $outletId)->orWhereNull('outlet_id');
            } else {
                $q->whereNull('outlet_id');
            }
        })->get()->pluck('ledger_name', 'mapping_key')->toArray();

        return array_merge($defaults, $dbMappings);
    }

    /**
     * Save custom ledger mappings.
     */
    public function saveLedgerMappings(array $mappings, ?int $outletId = null): void
    {
        foreach ($mappings as $key => $name) {
            if (!empty($name)) {
                TallyLedgerMapping::updateOrCreate(
                    ['outlet_id' => $outletId, 'mapping_key' => $key],
                    ['ledger_name' => trim($name)]
                );
            }
        }
    }

    /**
     * Fetch all financial transactions within date range.
     */
    public function getTransactionsData(string $fromDate, string $toDate, ?int $outletId = null, array $filters = []): array
    {
        $data = [
            'sales' => [],
            'sales_returns' => [],
            'purchases' => [],
            'purchase_returns' => [],
            'customer_receipts' => [],
            'supplier_payments' => [],
            'expenses' => [],
        ];

        $typeFilter = $filters['transaction_type'] ?? null;
        $paymentFilter = $filters['payment_mode'] ?? null;

        $fromStart = $fromDate . ' 00:00:00';
        $toEnd = $toDate . ' 23:59:59';

        $applyDateFilter = function ($query, string $dateCol) use ($fromDate, $toDate, $fromStart, $toEnd) {
            return $query->where(function ($q) use ($dateCol, $fromDate, $toDate, $fromStart, $toEnd) {
                $q->where(function ($sub) use ($dateCol, $fromDate, $toDate, $fromStart, $toEnd) {
                    $sub->whereNotNull($dateCol)
                        ->where(function ($d) use ($dateCol, $fromDate, $toDate, $fromStart, $toEnd) {
                            $d->whereBetween($dateCol, [$fromStart, $toEnd])
                              ->orWhereBetween($dateCol, [$fromDate, $toDate]);
                        });
                })->orWhere(function ($sub) use ($dateCol, $fromStart, $toEnd) {
                    $sub->whereNull($dateCol)
                        ->whereBetween('created_at', [$fromStart, $toEnd]);
                });
            });
        };

        // 1. Sales Invoices
        if (!$typeFilter || $typeFilter === 'sales') {
            $query = Bill::with(['customer', 'outlet', 'items'])
                ->whereNotIn('status', ['Hold', 'hold', 'Cancelled', 'cancelled']);
            
            $applyDateFilter($query, 'bill_date');

            if ($outletId) {
                $query->where(function ($q) use ($outletId) {
                    $q->where('store_id', $outletId)
                      ->orWhere('outlet_id', $outletId);
                });
            }
            if ($paymentFilter) {
                $query->where('payment_mode', $paymentFilter);
            }

            $bills = $query->get();
            foreach ($bills as $b) {
                $total = (float) ($b->total_amount ?? $b->grand_total ?? 0);
                $taxable = (float) ($b->taxable_amount ?? ($total - ($b->cgst_amount ?? 0) - ($b->sgst_amount ?? 0) - ($b->igst_amount ?? 0)));
                $cgst = (float) ($b->cgst_amount ?? $b->cgst ?? 0);
                $sgst = (float) ($b->sgst_amount ?? $b->sgst ?? 0);
                $igst = (float) ($b->igst_amount ?? $b->igst ?? 0);

                $outletName = 'Central Warehouse';
                if ($b->outlet) {
                    $outletName = $b->outlet->name ?? $b->outlet->store_name;
                } elseif (!empty($b->store_name)) {
                    $outletName = $b->store_name;
                }

                $data['sales'][] = [
                    'id' => $b->id,
                    'reference_no' => $b->invoice_number ?: ($b->bill_no ?: 'INV-' . $b->id),
                    'date' => $b->bill_date ? (is_string($b->bill_date) ? date('Y-m-d', strtotime($b->bill_date)) : $b->bill_date->format('Y-m-d')) : ($b->created_at ? $b->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $b->store_id ?: $b->outlet_id,
                    'outlet_name' => $outletName,
                    'party_name' => $b->customer ? $b->customer->name : ($b->customer_name ?: 'Cash Customer'),
                    'payment_mode' => $b->payment_mode ?: 'Cash',
                    'total_amount' => $total,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                ];
            }
        }

        // 2. Sales Returns
        if (!$typeFilter || $typeFilter === 'sales_returns') {
            $query = BillReturn::with(['bill', 'bill.customer', 'bill.outlet']);
            $applyDateFilter($query, 'return_date');

            if ($outletId) {
                $query->whereHas('bill', function ($q) use ($outletId) {
                    $q->where('store_id', $outletId)->orWhere('outlet_id', $outletId);
                });
            }

            $returns = $query->get();
            foreach ($returns as $r) {
                $amount = (float) $r->refund_amount;
                $data['sales_returns'][] = [
                    'id' => $r->id,
                    'reference_no' => $r->return_no ?: 'SR-' . $r->id,
                    'date' => $r->return_date ? (is_string($r->return_date) ? date('Y-m-d', strtotime($r->return_date)) : $r->return_date->format('Y-m-d')) : ($r->created_at ? $r->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $r->bill ? ($r->bill->store_id ?: $r->bill->outlet_id) : null,
                    'outlet_name' => ($r->bill && $r->bill->outlet) ? ($r->bill->outlet->name ?? $r->bill->outlet->store_name) : 'Main Store',
                    'party_name' => ($r->bill && $r->bill->customer) ? $r->bill->customer->name : 'Cash Customer',
                    'payment_mode' => $r->payment_mode ?: 'Cash',
                    'total_amount' => $amount,
                    'taxable_amount' => round($amount / 1.18, 2),
                    'tax_amount' => round($amount - ($amount / 1.18), 2),
                ];
            }
        }

        // 3. Purchase Invoices
        if (!$typeFilter || $typeFilter === 'purchases') {
            $query = Purchase::with(['supplier']);
            $applyDateFilter($query, 'invoice_date');

            if ($outletId) {
                $outlet = Outlet::find($outletId);
                $outletName = $outlet ? ($outlet->name ?? $outlet->store_name) : null;
                $query->where(function ($q) use ($outletId, $outletName) {
                    $q->where('receiving_location', $outletId)
                      ->orWhere('receiving_location', (string) $outletId);
                    if ($outletName) {
                        $q->orWhere('receiving_location', $outletName);
                    }
                });
            }

            $purchases = $query->get();
            foreach ($purchases as $p) {
                $total = (float) $p->total_amount;
                $taxable = (float) ($p->taxable_amount ?? round($total / 1.18, 2));
                $cgst = (float) ($p->cgst_amount ?? 0);
                $sgst = (float) ($p->sgst_amount ?? 0);
                $igst = (float) ($p->igst_amount ?? 0);
                if ($cgst == 0 && $sgst == 0 && $igst == 0) {
                    $cgst = round(($total - $taxable) / 2, 2);
                    $sgst = round(($total - $taxable) / 2, 2);
                }

                $outletRec = null;
                if (is_numeric($p->receiving_location)) {
                    $outletRec = Outlet::find((int) $p->receiving_location);
                }
                $outletNameStr = $outletRec ? ($outletRec->name ?? $outletRec->store_name) : ($p->receiving_location ?: 'Central Warehouse');

                $data['purchases'][] = [
                    'id' => $p->id,
                    'reference_no' => $p->invoice_no ?: ($p->purchase_no ?: 'PUR-' . $p->id),
                    'date' => $p->invoice_date ? (is_string($p->invoice_date) ? date('Y-m-d', strtotime($p->invoice_date)) : $p->invoice_date->format('Y-m-d')) : ($p->created_at ? $p->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => is_numeric($p->receiving_location) ? (int) $p->receiving_location : null,
                    'outlet_name' => $outletNameStr,
                    'party_name' => $p->supplier ? $p->supplier->name : 'Unknown Supplier',
                    'total_amount' => $total,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                ];
            }
        }

        // 4. Purchase Returns
        if (!$typeFilter || $typeFilter === 'purchase_returns') {
            $query = AdminReturn::with(['supplier', 'outlet']);
            $applyDateFilter($query, 'return_date');

            if ($outletId) {
                $query->where('outlet_id', $outletId);
            }

            $pReturns = $query->get();
            foreach ($pReturns as $pr) {
                $total = (float) $pr->total_amount;
                $taxable = (float) ($pr->taxable_amount ?? round($total / 1.18, 2));
                $cgst = (float) ($pr->cgst_amount ?? 0);
                $sgst = (float) ($pr->sgst_amount ?? 0);
                $igst = (float) ($pr->igst_amount ?? 0);

                $data['purchase_returns'][] = [
                    'id' => $pr->id,
                    'reference_no' => $pr->return_no ?: 'PR-' . $pr->id,
                    'date' => $pr->return_date ? (is_string($pr->return_date) ? date('Y-m-d', strtotime($pr->return_date)) : $pr->return_date->format('Y-m-d')) : ($pr->created_at ? $pr->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $pr->outlet_id,
                    'outlet_name' => $pr->outlet ? ($pr->outlet->name ?? $pr->outlet->store_name) : 'Central Warehouse',
                    'party_name' => $pr->supplier ? $pr->supplier->name : 'Supplier',
                    'total_amount' => $total,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                ];
            }
        }

        // 5. Customer Receipts
        if (!$typeFilter || $typeFilter === 'customer_receipts') {
            $query = CustomerLedger::with(['customer', 'outlet'])
                ->where('credit', '>', 0)
                ->whereIn('transaction_type', ['receipt', 'payment', 'credit_payment']);
            $applyDateFilter($query, 'transaction_date');

            if ($outletId) {
                $query->where('outlet_id', $outletId);
            }

            $receipts = $query->get();
            foreach ($receipts as $rc) {
                $data['customer_receipts'][] = [
                    'id' => $rc->id,
                    'reference_no' => $rc->reference_no ?: 'RCP-' . $rc->id,
                    'date' => $rc->transaction_date ? (is_string($rc->transaction_date) ? date('Y-m-d', strtotime($rc->transaction_date)) : $rc->transaction_date->format('Y-m-d')) : ($rc->created_at ? $rc->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $rc->outlet_id,
                    'outlet_name' => $rc->outlet ? ($rc->outlet->name ?? $rc->outlet->store_name) : 'Main Outlet',
                    'party_name' => $rc->customer ? $rc->customer->name : 'Customer',
                    'payment_mode' => $rc->payment_mode ?: 'Cash',
                    'total_amount' => (float) $rc->credit,
                ];
            }
        }

        // 6. Supplier Payments
        if (!$typeFilter || $typeFilter === 'supplier_payments') {
            $query = SupplierLedger::with(['supplier', 'outlet'])
                ->where('debit', '>', 0)
                ->whereIn('transaction_type', ['payment', 'debit', 'purchase_payment']);
            $applyDateFilter($query, 'transaction_date');

            if ($outletId) {
                $query->where('outlet_id', $outletId);
            }

            $payments = $query->get();
            foreach ($payments as $sp) {
                $data['supplier_payments'][] = [
                    'id' => $sp->id,
                    'reference_no' => $sp->reference_no ?: 'PAY-' . $sp->id,
                    'date' => $sp->transaction_date ? (is_string($sp->transaction_date) ? date('Y-m-d', strtotime($sp->transaction_date)) : $sp->transaction_date->format('Y-m-d')) : ($sp->created_at ? $sp->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $sp->outlet_id,
                    'outlet_name' => $sp->outlet ? ($sp->outlet->name ?? $sp->outlet->store_name) : 'Main Outlet',
                    'party_name' => $sp->supplier ? $sp->supplier->name : 'Supplier',
                    'payment_mode' => $sp->payment_mode ?: 'Bank Transfer',
                    'total_amount' => (float) $sp->debit,
                ];
            }
        }

        // 7. Approved Expenses
        if (!$typeFilter || $typeFilter === 'expenses') {
            $query = OutletCashTransaction::with(['outlet'])
                ->where(function ($q) {
                    $q->whereIn('transaction_type', ['expense', 'CASH_EXPENSE'])
                      ->orWhere('cash_out', '>', 0);
                });
            $applyDateFilter($query, 'transaction_date');

            if ($outletId) {
                $query->where('outlet_id', $outletId);
            }

            $expenses = $query->get();
            foreach ($expenses as $ex) {
                $amount = (float) ($ex->amount ?: ($ex->cash_out + $ex->upi_amount + $ex->card_amount));
                if ($amount <= 0) continue;

                $data['expenses'][] = [
                    'id' => $ex->id,
                    'reference_no' => $ex->reference_no ?: 'EXP-' . $ex->id,
                    'date' => $ex->transaction_date ? (is_string($ex->transaction_date) ? date('Y-m-d', strtotime($ex->transaction_date)) : $ex->transaction_date->format('Y-m-d')) : ($ex->created_at ? $ex->created_at->format('Y-m-d') : date('Y-m-d')),
                    'outlet_id' => $ex->outlet_id,
                    'outlet_name' => $ex->outlet ? ($ex->outlet->name ?? $ex->outlet->store_name) : 'Main Outlet',
                    'expense_type' => $ex->expense_type ?: 'General Expenses',
                    'description' => $ex->description ?: 'Approved Cash Expense',
                    'total_amount' => $amount,
                ];
            }
        }

        return $data;
    }

    /**
     * Validate export feasibility and calculations before XML generation.
     */
    public function validateExport(string $fromDate, string $toDate, ?int $outletId = null, array $filters = []): array
    {
        $errors = [];
        $warnings = [];

        $mappings = $this->getLedgerMappings($outletId);

        // Required mappings check
        $requiredKeys = ['sales_ledger', 'purchase_ledger', 'cgst_output_ledger', 'sgst_output_ledger', 'cash_ledger', 'creditors_ledger', 'debtors_ledger'];
        foreach ($requiredKeys as $req) {
            if (empty($mappings[$req])) {
                $errors[] = "Missing required ledger mapping for: {$req}";
            }
        }

        $data = $this->getTransactionsData($fromDate, $toDate, $outletId, $filters);

        $counts = [
            'sales' => count($data['sales']),
            'sales_returns' => count($data['sales_returns']),
            'purchases' => count($data['purchases']),
            'purchase_returns' => count($data['purchase_returns']),
            'customer_receipts' => count($data['customer_receipts']),
            'supplier_payments' => count($data['supplier_payments']),
            'expenses' => count($data['expenses']),
        ];

        $totalCount = array_sum($counts);

        if ($totalCount === 0) {
            $warnings[] = "No financial transactions found for the selected date range and filters.";
        }

        // Calculate totals
        $totalSalesVal = array_sum(array_column($data['sales'], 'total_amount'));
        $totalSalesRetVal = array_sum(array_column($data['sales_returns'], 'total_amount'));
        $totalPurchasesVal = array_sum(array_column($data['purchases'], 'total_amount'));
        $totalPReturnsVal = array_sum(array_column($data['purchase_returns'], 'total_amount'));
        $totalReceiptsVal = array_sum(array_column($data['customer_receipts'], 'total_amount'));
        $totalPaymentsVal = array_sum(array_column($data['supplier_payments'], 'total_amount'));
        $totalExpensesVal = array_sum(array_column($data['expenses'], 'total_amount'));

        $totalVal = $totalSalesVal + $totalSalesRetVal + $totalPurchasesVal + $totalPReturnsVal + $totalReceiptsVal + $totalPaymentsVal + $totalExpensesVal;

        // GST totals
        $cgstTotal = array_sum(array_column($data['sales'], 'cgst_amount')) + array_sum(array_column($data['purchases'], 'cgst_amount'));
        $sgstTotal = array_sum(array_column($data['sales'], 'sgst_amount')) + array_sum(array_column($data['purchases'], 'sgst_amount'));
        $igstTotal = array_sum(array_column($data['sales'], 'igst_amount')) + array_sum(array_column($data['purchases'], 'igst_amount'));

        // Check for previously exported items
        $exportedRefs = TallyExportedTransaction::pluck('reference_no')->toArray();
        $duplicateCount = 0;
        foreach ($data as $type => $rows) {
            foreach ($rows as $row) {
                if (in_array($row['reference_no'], $exportedRefs)) {
                    $duplicateCount++;
                }
            }
        }

        if ($duplicateCount > 0) {
            $warnings[] = "{$duplicateCount} transactions in this range have already been exported in a previous batch.";
        }

        return [
            'valid' => count($errors) === 0,
            'errors' => $errors,
            'warnings' => $warnings,
            'summary' => [
                'counts' => $counts,
                'total_transactions' => $totalCount,
                'total_value' => round($totalVal, 2),
                'gst_totals' => [
                    'cgst' => round($cgstTotal, 2),
                    'sgst' => round($sgstTotal, 2),
                    'igst' => round($igstTotal, 2),
                ],
                'duplicate_count' => $duplicateCount,
            ],
        ];
    }

    /**
     * Generate Tally XML export batch and write XML file.
     */
    public function generateExportXml(int $userId, string $fromDate, string $toDate, ?int $outletId = null, array $filters = [], bool $allowDuplicate = false): TallyExportBatch
    {
        $validation = $this->validateExport($fromDate, $toDate, $outletId, $filters);

        if (!$validation['valid']) {
            throw new \RuntimeException("Export validation failed: " . implode(', ', $validation['errors']));
        }

        $mappings = $this->getLedgerMappings($outletId);
        $data = $this->getTransactionsData($fromDate, $toDate, $outletId, $filters);

        // Fetch company details
        $company = Company::first();
        $companyName = $company ? $company->name : 'DavaHome Pharmacy System';
        if ($outletId) {
            $outlet = Outlet::find($outletId);
            if ($outlet) {
                $companyName .= ' - ' . ($outlet->name ?? $outlet->store_name);
            }
        }

        $xmlContent = $this->buildTallyXml($data, $mappings, [
            'company_name' => $companyName,
            'gstin' => $company->gstin ?? '',
        ]);

        $checksum = hash('sha256', $xmlContent);
        $timestamp = date('Ymd_His');
        $batchNo = 'TL-EXP-' . date('Ymd') . '-' . Str::random(4);
        $fileName = 'tally_export_' . $timestamp . '_' . Str::random(4) . '.xml';
        $filePath = 'tally_exports/' . $fileName;

        // Ensure storage directory exists
        Storage::disk('local')->makeDirectory('tally_exports');
        Storage::disk('local')->put($filePath, $xmlContent);

        $totalVal = $validation['summary']['total_value'];
        $totalCount = $validation['summary']['total_transactions'];

        $batch = TallyExportBatch::create([
            'batch_number' => $batchNo,
            'generated_by' => $userId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'outlet_id' => $outletId,
            'transaction_count' => $totalCount,
            'total_value' => $totalVal,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'checksum' => $checksum,
            'status' => 'EXPORTED',
            'summary_json' => $validation['summary'],
            'filters_json' => $filters,
        ]);

        // Log exported transaction references for idempotency tracking
        foreach ($data as $type => $rows) {
            foreach ($rows as $row) {
                TallyExportedTransaction::create([
                    'export_batch_id' => $batch->id,
                    'transaction_type' => $type,
                    'transaction_id' => $row['id'],
                    'reference_no' => $row['reference_no'],
                    'amount' => $row['total_amount'],
                    'outlet_id' => $row['outlet_id'] ?? $outletId,
                ]);
            }
        }

        return $batch;
    }

    /**
     * Build Tally-compatible XML string.
     */
    public function buildTallyXml(array $data, array $mappings, array $companyDetails): string
    {
        $companyName = htmlspecialchars($companyDetails['company_name'] ?? 'DavaHome', ENT_QUOTES | ENT_XML1, 'UTF-8');

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<ENVELOPE>';
        $xml[] = '  <HEADER>';
        $xml[] = '    <TALLYREQUEST>Import Data</TALLYREQUEST>';
        $xml[] = '  </HEADER>';
        $xml[] = '  <BODY>';
        $xml[] = '    <IMPORTDATA>';
        $xml[] = '      <REQUESTDESC>';
        $xml[] = '        <REPORTNAME>Vouchers</REPORTNAME>';
        $xml[] = '        <STATICVARIABLES>';
        $xml[] = "          <SVCURRENTCOMPANY>{$companyName}</SVCURRENTCOMPANY>";
        $xml[] = '        </STATICVARIABLES>';
        $xml[] = '      </REQUESTDESC>';
        $xml[] = '      <REQUESTDATA>';

        // Helper to format date for Tally (YYYYMMDD)
        $fmtDate = function ($dateStr) {
            return date('Ymd', strtotime($dateStr));
        };

        // Helper to format XML line item
        $entryLine = function ($ledgerName, $isDeemedPositive, $amount) {
            $ledgerEsc = htmlspecialchars($ledgerName, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $pos = $isDeemedPositive ? 'Yes' : 'No';
            $amtStr = number_format((float) $amount, 2, '.', '');
            return "            <ALLLEDGERENTRIES.LIST>\n" .
                   "              <LEDGERNAME>{$ledgerEsc}</LEDGERNAME>\n" .
                   "              <ISDEEMEDPOSITIVE>{$pos}</ISDEEMEDPOSITIVE>\n" .
                   "              <AMOUNT>{$amtStr}</AMOUNT>\n" .
                   "            </ALLLEDGERENTRIES.LIST>";
        };

        // 1. Sales
        foreach ($data['sales'] as $s) {
            $vDate = $fmtDate($s['date']);
            $vRef = htmlspecialchars($s['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($s['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Sales Invoice {$s['reference_no']} - Outlet: {$s['outlet_name']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $mode = strtolower($s['payment_mode']);
            $debitLedger = $mappings['debtors_ledger'];
            if (str_contains($mode, 'cash')) {
                $debitLedger = $mappings['cash_ledger'];
            } elseif (str_contains($mode, 'upi')) {
                $debitLedger = $mappings['upi_ledger'];
            } elseif (str_contains($mode, 'card')) {
                $debitLedger = $mappings['card_ledger'];
            }

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Sales\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Sales</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Party/Cash (-Total)
            $xml[] = $entryLine($party ?: $debitLedger, true, -$s['total_amount']);

            // Credit Sales (+Taxable)
            $xml[] = $entryLine($mappings['sales_ledger'], false, $s['taxable_amount']);

            // Credit CGST (+CGST)
            if ($s['cgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['cgst_output_ledger'], false, $s['cgst_amount']);
            }
            // Credit SGST (+SGST)
            if ($s['sgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['sgst_output_ledger'], false, $s['sgst_amount']);
            }
            // Credit IGST (+IGST)
            if ($s['igst_amount'] > 0) {
                $xml[] = $entryLine($mappings['igst_output_ledger'], false, $s['igst_amount']);
            }

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 2. Sales Returns (Credit Notes)
        foreach ($data['sales_returns'] as $sr) {
            $vDate = $fmtDate($sr['date']);
            $vRef = htmlspecialchars($sr['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($sr['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Credit Note / Sales Return {$sr['reference_no']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Credit Note\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Credit Note</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Sales Return Account (-Taxable)
            $xml[] = $entryLine($mappings['sales_return_ledger'], true, -$sr['taxable_amount']);

            // Debit Output CGST/SGST (-Tax)
            if (($sr['tax_amount'] ?? 0) > 0) {
                $halfTax = round($sr['tax_amount'] / 2, 2);
                $xml[] = $entryLine($mappings['cgst_output_ledger'], true, -$halfTax);
                $xml[] = $entryLine($mappings['sgst_output_ledger'], true, -($sr['tax_amount'] - $halfTax));
            }

            // Credit Party/Cash (+Total)
            $xml[] = $entryLine($party ?: $mappings['cash_ledger'], false, $sr['total_amount']);

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 3. Purchases
        foreach ($data['purchases'] as $p) {
            $vDate = $fmtDate($p['date']);
            $vRef = htmlspecialchars($p['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($p['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Purchase Invoice {$p['reference_no']} - Supplier: {$p['party_name']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Purchase\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Purchase</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Purchase Account (-Taxable)
            $xml[] = $entryLine($mappings['purchase_ledger'], true, -$p['taxable_amount']);

            // Debit Input CGST (-CGST)
            if ($p['cgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['cgst_input_ledger'], true, -$p['cgst_amount']);
            }
            // Debit Input SGST (-SGST)
            if ($p['sgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['sgst_input_ledger'], true, -$p['sgst_amount']);
            }
            // Debit Input IGST (-IGST)
            if ($p['igst_amount'] > 0) {
                $xml[] = $entryLine($mappings['igst_input_ledger'], true, -$p['igst_amount']);
            }

            // Credit Supplier Party Ledger (+Total)
            $xml[] = $entryLine($party ?: $mappings['creditors_ledger'], false, $p['total_amount']);

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 4. Purchase Returns (Debit Notes)
        foreach ($data['purchase_returns'] as $pr) {
            $vDate = $fmtDate($pr['date']);
            $vRef = htmlspecialchars($pr['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($pr['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Debit Note / Purchase Return {$pr['reference_no']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Debit Note\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Debit Note</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Supplier Party Ledger (-Total)
            $xml[] = $entryLine($party ?: $mappings['creditors_ledger'], true, -$pr['total_amount']);

            // Credit Purchase Return Account (+Taxable)
            $xml[] = $entryLine($mappings['purchase_return_ledger'], false, $pr['taxable_amount']);

            // Credit Input CGST/SGST/IGST (+Tax)
            if ($pr['cgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['cgst_input_ledger'], false, $pr['cgst_amount']);
            }
            if ($pr['sgst_amount'] > 0) {
                $xml[] = $entryLine($mappings['sgst_input_ledger'], false, $pr['sgst_amount']);
            }
            if ($pr['igst_amount'] > 0) {
                $xml[] = $entryLine($mappings['igst_input_ledger'], false, $pr['igst_amount']);
            }

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 5. Customer Receipts
        foreach ($data['customer_receipts'] as $cr) {
            $vDate = $fmtDate($cr['date']);
            $vRef = htmlspecialchars($cr['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($cr['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Customer Receipt {$cr['reference_no']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $mode = strtolower($cr['payment_mode'] ?? 'cash');
            $accountLedger = str_contains($mode, 'cash') ? $mappings['cash_ledger'] : $mappings['bank_ledger'];

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Receipt\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Receipt</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Cash/Bank (-Total)
            $xml[] = $entryLine($accountLedger, true, -$cr['total_amount']);

            // Credit Customer Party (+Total)
            $xml[] = $entryLine($party ?: $mappings['debtors_ledger'], false, $cr['total_amount']);

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 6. Supplier Payments
        foreach ($data['supplier_payments'] as $sp) {
            $vDate = $fmtDate($sp['date']);
            $vRef = htmlspecialchars($sp['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $party = htmlspecialchars($sp['party_name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Supplier Payment {$sp['reference_no']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $mode = strtolower($sp['payment_mode'] ?? 'bank');
            $accountLedger = str_contains($mode, 'cash') ? $mappings['cash_ledger'] : $mappings['bank_ledger'];

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Payment\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Payment</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Supplier Party (-Total)
            $xml[] = $entryLine($party ?: $mappings['creditors_ledger'], true, -$sp['total_amount']);

            // Credit Cash/Bank (+Total)
            $xml[] = $entryLine($accountLedger, false, $sp['total_amount']);

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        // 7. Approved Expenses
        foreach ($data['expenses'] as $ex) {
            $vDate = $fmtDate($ex['date']);
            $vRef = htmlspecialchars($ex['reference_no'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $expenseName = htmlspecialchars($ex['expense_type'], ENT_QUOTES | ENT_XML1, 'UTF-8');
            $narration = htmlspecialchars("DavaHome Approved Cash Expense {$ex['reference_no']}: {$ex['description']}", ENT_QUOTES | ENT_XML1, 'UTF-8');

            $xml[] = "        <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">";
            $xml[] = "          <VOUCHER VCHTYPE=\"Payment\" ACTION=\"Create\">";
            $xml[] = "            <DATE>{$vDate}</DATE>";
            $xml[] = "            <VOUCHERTYPENAME>Payment</VOUCHERTYPENAME>";
            $xml[] = "            <VOUCHERNUMBER>{$vRef}</VOUCHERNUMBER>";
            $xml[] = "            <PARTYLEDGERNAME>{$mappings['cash_ledger']}</PARTYLEDGERNAME>";
            $xml[] = "            <NARRATION>{$narration}</NARRATION>";

            // Debit Expense Account (-Total)
            $xml[] = $entryLine($expenseName ?: $mappings['expense_ledger'], true, -$ex['total_amount']);

            // Credit Cash (+Total)
            $xml[] = $entryLine($mappings['cash_ledger'], false, $ex['total_amount']);

            $xml[] = "          </VOUCHER>";
            $xml[] = "        </TALLYMESSAGE>";
        }

        $xml[] = '      </REQUESTDATA>';
        $xml[] = '    </IMPORTDATA>';
        $xml[] = '  </BODY>';
        $xml[] = '</ENVELOPE>';

        return implode("\n", $xml);
    }
}
