@extends('layouts.app')

@section('title', 'Print Supplier Purchase Entry #' . $purchase->purchase_no . ' - DAVAHOME')

@section('content')
<style>
@media print {
    .dh-top-header, .dh-horizontal-nav, .dh-pos-title-bar, .dh-pos-toolbar, .dh-single-footer, .no-print {
        display: none !important;
    }
    body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    @page {
        size: A4 portrait;
        margin: 8mm 10mm;
    }
    .pur-print-container {
        border: none !important;
        box-shadow: none !important;
        max-width: 100% !important;
        width: 100% !important;
    }
}

.pur-print-container {
    background: #ffffff;
    color: #000000;
    max-width: 840px;
    margin: 0 auto;
    border: 1px solid #111827;
    border-radius: 4px;
    padding: 16px 20px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    line-height: 1.35;
}

.pur-print-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 10.5px;
}

.pur-print-table th {
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
    padding: 5px 6px;
    text-align: left;
    font-weight: 900;
}

.pur-print-table td {
    padding: 5px 6px;
    border-bottom: 1px solid #e5e7eb;
}

.pur-print-table tr:last-child td {
    border-bottom: 1.5px solid #000;
}
</style>

<div class="container-fluid p-0">

    <!-- TOOLBAR (HIDDEN WHEN PRINTING) -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border no-print" style="max-width: 840px; margin: 0 auto 15px auto;">
        <div>
            <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-printer-fill text-success me-2"></i> Supplier Purchase Entry Invoice Document</h5>
            <p class="text-muted small mb-0">Internal PUR #: <strong>{{ $purchase->purchase_no }}</strong> &bull; Supplier Inv #: <strong>{{ $purchase->invoice_no }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-success fw-bold px-3" style="background-color: #16833B !important;">
                <i class="bi bi-printer-fill me-1"></i> Print Purchase Document
            </button>
            <a href="{{ route('purchase.history') }}" class="btn btn-outline-secondary">Back to History</a>
        </div>
    </div>

    <!-- MAIN PRINTABLE CONTAINER -->
    <div class="pur-print-container">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
            <div>
                <x-app-logo variant="print" style="max-height: 40px;" />
                <div style="font-size: 14px; font-weight: 900; color: #000; text-transform: uppercase; margin-top: 2px;">
                    SUPPLIER INWARD PURCHASE ENTRY
                </div>
                <div style="font-size: 10px; color: #333;">
                    DAVAHOME CENTRAL WAREHOUSE PROCUREMENT & STOCK INWARD VOUCHER
                </div>
            </div>

            <div class="text-end">
                <span style="font-size: 12px; font-weight: 900; background: #000; color: #fff; padding: 2px 8px; border-radius: 2px; text-transform: uppercase;">
                    {{ $purchase->status ?? 'POSTED' }}
                </span>
                <div style="font-size: 14px; font-weight: 900; font-family: monospace; margin-top: 4px;">{{ $purchase->purchase_no }}</div>
                <div style="font-size: 10px; color: #555;">Supplier Inv Date: <strong>{{ date('d-m-Y', strtotime($purchase->invoice_date)) }}</strong></div>
            </div>
        </div>

        <!-- SUPPLIER METADATA BLOCK -->
        <div class="row g-2 p-2 mb-2" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px;">
            <div class="col-6 border-end">
                <div style="font-size: 9.5px; text-transform: uppercase; color: #64748b; font-weight: 700;">DISTRIBUTOR / SUPPLIER DETAILS</div>
                <strong style="font-size: 13px; color: #000; text-transform: uppercase; display: block;">{{ $purchase->supplier->name ?? 'N/A' }}</strong>
                <div>GSTIN: <strong style="font-family: monospace;">{{ $purchase->supplier->gst_number ?? 'URP' }}</strong></div>
                <div>Address: <span>{{ $purchase->supplier->address ?? 'N/A' }}</span></div>
                <div>Phone: <span>{{ $purchase->supplier->phone ?? 'N/A' }}</span></div>
            </div>
            <div class="col-6 ps-3">
                <div style="font-size: 9.5px; text-transform: uppercase; color: #64748b; font-weight: 700;">PURCHASE INVOICE DETAILS</div>
                <div>Supplier Invoice No.: <strong style="font-size: 12px; font-family: monospace;">{{ $purchase->invoice_no }}</strong></div>
                <div>Receiving Location: <strong>{{ $purchase->receiving_location ?? 'Central Warehouse' }}</strong></div>
                <div>Payment Terms: <strong>{{ $purchase->payment_status === 'Unpaid' ? 'Credit (Unpaid)' : 'Paid' }}</strong></div>
                <div>Created By: <strong>{{ $purchase->creator->name ?? 'Admin' }}</strong></div>
            </div>
        </div>

        <!-- ITEM TABLE -->
        <table class="pur-print-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">Sr.</th>
                    <th style="width: 12%;">Code</th>
                    <th style="width: 25%;">Item Name</th>
                    <th style="width: 12%;">Batch</th>
                    <th style="width: 10%; text-align: center;">Expiry</th>
                    <th style="width: 8%; text-align: right;">MRP (₹)</th>
                    <th style="width: 8%; text-align: right;">PTR (₹)</th>
                    <th style="width: 6%; text-align: center;">Qty</th>
                    <th style="width: 5%; text-align: center;">Free</th>
                    <th style="width: 9%; text-align: right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchase->items as $index => $item)
                    @php
                        $ptrVal = (float) ($item->ptr ?? $item->purchase_rate);
                        $lineAmt = $ptrVal * $item->quantity;
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: 700;">{{ $index + 1 }}</td>
                        <td style="font-family: monospace;">{{ $item->product->product_code ?? 'DAV-'.$item->product_id }}</td>
                        <td><strong style="color: #000;">{{ strtoupper($item->product->name ?? '') }}</strong></td>
                        <td style="font-family: monospace; font-weight: 700;">{{ $item->batch_no }}</td>
                        <td style="text-align: center; font-family: monospace;">{{ date('m/Y', strtotime($item->expiry_date)) }}</td>
                        <td style="text-align: right; font-family: monospace;">{{ number_format($item->mrp, 2) }}</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($ptrVal, 2) }}</td>
                        <td style="text-align: center; font-weight: 900; font-size: 11px;">{{ $item->quantity }}</td>
                        <td style="text-align: center;">{{ $item->free_qty }}</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($lineAmt, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- TOTALS & SIGNATURE -->
        <div class="d-flex justify-content-between align-items-end mt-4 pt-2 border-top">
            <div style="width: 45%;">
                <div style="font-weight: 900; font-size: 10.5px; margin-bottom: 35px;">Verification & Signatures:</div>
                <div class="d-flex align-items-center gap-3">
                    <div style="border-top: 1px solid #000; width: 130px; text-align: center; font-size: 9px; padding-top: 2px;">
                        Received By (Warehouse)
                    </div>
                    <div style="border-top: 1px solid #000; width: 130px; text-align: center; font-size: 9px; padding-top: 2px;">
                        Authorized Admin Signature
                    </div>
                </div>
            </div>

            <div style="width: 45%; text-align: right;">
                <div class="d-flex justify-content-between py-0.5">
                    <span>Total Pre-Tax Base Amount:</span>
                    <strong style="font-family: monospace;">Rs. {{ number_format($purchase->pre_tax_amount ?? $purchase->total_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-0.5">
                    <span>Purchase Discount Deducted:</span>
                    <strong style="font-family: monospace;">- Rs. {{ number_format($purchase->discount_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-0.5" style="font-weight: 700;">
                    <span>Taxable Value (Before GST):</span>
                    <strong style="font-family: monospace;">Rs. {{ number_format($purchase->taxable_amount ?? ($purchase->total_amount - $purchase->discount_amount), 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-0.5">
                    <span>Total GST Amount:</span>
                    <strong style="font-family: monospace;">Rs. {{ number_format($purchase->gst_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 mt-1 border-top border-bottom" style="font-size: 12.5px; font-weight: 900;">
                    <span>NET PURCHASE AMOUNT:</span>
                    <span style="font-family: monospace;">Rs. {{ number_format($purchase->net_amount, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="text-center text-muted extra-small mt-3 pt-2 border-top" style="font-size: 8.5px;">
            DAVAHOME PHARMACY SOFTWARE &bull; Supplier Inward Procurement Document &bull; Printed: {{ date('d-m-Y h:i A') }}
        </div>
    </div>
</div>
@endsection
