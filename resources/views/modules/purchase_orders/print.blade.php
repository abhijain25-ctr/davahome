@extends('layouts.app')

@section('title', 'Print Purchase Order Requisition #' . $order->order_number . ' - DAVAHOME')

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
    .po-print-container {
        border: none !important;
        box-shadow: none !important;
        max-width: 100% !important;
        width: 100% !important;
    }
}

.po-print-container {
    background: #ffffff;
    color: #000000;
    max-width: 820px;
    margin: 0 auto;
    border: 1px solid #111827;
    border-radius: 4px;
    padding: 14px 18px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    line-height: 1.3;
}

.po-print-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 10.5px;
}

.po-print-table th {
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
    padding: 5px 6px;
    text-align: left;
    font-weight: 900;
}

.po-print-table td {
    padding: 5px 6px;
    border-bottom: 1px solid #e5e7eb;
}

.po-print-table tr:last-child td {
    border-bottom: 1.5px solid #000;
}
</style>

<div class="container-fluid p-0">

    <!-- TOOLBAR (HIDDEN WHEN PRINTING) -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border no-print" style="max-width: 820px; margin: 0 auto 15px auto;">
        <div>
            <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-printer-fill text-success me-2"></i> Purchase Order Requisition Document</h5>
            <p class="text-muted small mb-0">Order No: <strong>{{ $order->order_number }}</strong> &bull; Outlet: <strong>{{ $order->outlet_name_snapshot }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-success fw-bold px-3" style="background-color: #16833B !important;">
                <i class="bi bi-printer-fill me-1"></i> Print Order Requisition
            </button>
            <a href="{{ route('outlet-po.show', $order->id) }}" class="btn btn-outline-secondary">Back to Order</a>
        </div>
    </div>

    <!-- MAIN PRINTABLE CONTAINER -->
    <div class="po-print-container">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
            <div>
                <x-app-logo variant="print" style="max-height: 40px;" />
                <div style="font-size: 14px; font-weight: 900; color: #000; text-transform: uppercase; margin-top: 2px;">
                    DAVAHOME OUTLET STOCK REQUISITION
                </div>
                <div style="font-size: 10px; color: #333;">
                    Centralized Pharmacy Stock Replenishment Document
                </div>
            </div>

            <div class="text-end">
                <span style="font-size: 12px; font-weight: 900; background: #000; color: #fff; padding: 2px 8px; border-radius: 2px; text-transform: uppercase;">
                    {{ $order->status }}
                </span>
                <div style="font-size: 14px; font-weight: 900; font-family: monospace; margin-top: 4px;">{{ $order->order_number }}</div>
                <div style="font-size: 10px; color: #555;">Date: <strong>{{ $order->created_at->format('d-m-Y h:i A') }}</strong></div>
            </div>
        </div>

        <!-- OUTLET METADATA BAR -->
        <div class="d-flex justify-content-between align-items-center p-2 mb-2" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px;">
            <div>
                OUTLET: <strong style="font-size: 12px; text-transform: uppercase;">{{ $order->outlet_name_snapshot }}</strong> ({{ $order->outlet_code_snapshot }})
            </div>
            <div>
                STATE: <strong>{{ $order->outlet_state_snapshot }}</strong> &bull; GSTIN: <strong style="font-family: monospace;">{{ $order->outlet_gstin_snapshot }}</strong>
            </div>
            <div>
                REQUESTED BY: <strong>{{ $order->created_by_name }}</strong>
            </div>
        </div>

        <!-- REQUISITION ITEMS TABLE -->
        <table class="po-print-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">Sr.</th>
                    <th style="width: 12%;">Code</th>
                    <th style="width: 30%;">Product Name</th>
                    <th style="width: 25%;">Salt Composition</th>
                    <th style="width: 10%;">Pack Size</th>
                    <th style="width: 8%; text-align: center;">Order Qty</th>
                    <th style="width: 10%; text-align: right;">D.Price (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $index => $item)
                    <tr>
                        <td style="text-align: center; font-weight: 700;">{{ $index + 1 }}</td>
                        <td style="font-family: monospace;">{{ $item->product_code }}</td>
                        <td><strong style="color: #000;">{{ strtoupper($item->product_name_snapshot) }}</strong></td>
                        <td style="color: #555;">{{ $item->salt_composition_snapshot }}</td>
                        <td>{{ $item->pack_size_snapshot }}</td>
                        <td style="text-align: center; font-weight: 900; font-size: 11px;">{{ $item->order_qty }}</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($item->discount_price_snapshot, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- TOTALS & SIGNATURE -->
        <div class="d-flex justify-content-between align-items-end mt-4 pt-2 border-top">
            <div style="width: 50%;">
                <div style="font-weight: 900; font-size: 10.5px; margin-bottom: 30px;">Notes / Remarks:</div>
                <div class="d-flex align-items-center gap-3">
                    <div style="border-top: 1px solid #000; width: 140px; text-align: center; font-size: 9px; padding-top: 2px;">
                        Pharmacist Signature
                    </div>
                    <div style="border-top: 1px solid #000; width: 140px; text-align: center; font-size: 9px; padding-top: 2px;">
                        Warehouse Manager Signature
                    </div>
                </div>
            </div>

            <div style="width: 40%; text-align: right;">
                <div class="d-flex justify-content-between py-0.5">
                    <span>Total Requisition Items:</span>
                    <strong>{{ $order->total_items }} Items</strong>
                </div>
                <div class="d-flex justify-content-between py-0.5">
                    <span>Total Requisition Units:</span>
                    <strong>{{ $order->total_qty }} Units</strong>
                </div>
                <div class="d-flex justify-content-between py-1 mt-1 border-top border-bottom" style="font-size: 12px; font-weight: 900;">
                    <span>Estimated Net Value:</span>
                    <span style="font-family: monospace;">Rs. {{ number_format($order->total_discount_amount, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="text-center text-muted extra-small mt-3 pt-2 border-top" style="font-size: 8.5px;">
            DAVAHOME PHARMACY SOFTWARE &bull; Stock Requisition Document &bull; Printed: {{ date('d-m-Y h:i A') }}
        </div>
    </div>
</div>
@endsection
