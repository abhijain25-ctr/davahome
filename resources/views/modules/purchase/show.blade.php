@extends('layouts.admin')

@section('title', 'Purchase Entry Invoice ' . $purchase->purchase_no . ' - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Purchase History', 'url' => route('purchase.history')],
        ['label' => 'Purchase #' . $purchase->purchase_no]
    ]" />

    <!-- TOP HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white p-3 rounded-3 shadow-sm">
                <i class="bi bi-cart-plus-fill fs-2"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h4 class="fw-bold m-0 text-dark">Supplier Purchase Entry: {{ $purchase->purchase_no }}</h4>
                    @if($purchase->status === 'POSTED')
                        <span class="badge bg-success px-3 py-1"><i class="bi bi-check-all me-1"></i> POSTED</span>
                    @elseif($purchase->status === 'DRAFT')
                        <span class="badge bg-warning text-dark px-3 py-1"><i class="bi bi-pencil me-1"></i> DRAFT</span>
                    @elseif($purchase->status === 'CANCELLED')
                        <span class="badge bg-danger px-3 py-1"><i class="bi bi-x-circle me-1"></i> CANCELLED</span>
                    @endif
                </div>
                <p class="text-muted small mb-0">Supplier Inv #: <strong>{{ $purchase->invoice_no }}</strong> &bull; Inv Date: {{ date('d-m-Y', strtotime($purchase->invoice_date)) }} &bull; Created By: <strong>{{ $purchase->creator->name ?? 'Admin' }}</strong></p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchase.print', $purchase->id) }}" class="btn btn-outline-secondary fw-bold shadow-sm" target="_blank">
                <i class="bi bi-printer me-1"></i> Print Invoice
            </a>
            <a href="{{ route('purchase.export', $purchase->id) }}" class="btn btn-outline-success fw-bold shadow-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- METADATA CARD -->
    <div class="card dh-card shadow-sm mb-3">
        <div class="card-body p-3">
            <div class="row g-3 text-dark">
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Distributor / Supplier</small>
                    <strong class="fs-6 text-primary">{{ $purchase->supplier->name ?? 'N/A' }}</strong>
                    <div class="small text-muted font-monospace">GSTIN: {{ $purchase->supplier->gst_number ?? 'URP' }}</div>
                </div>
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Receiving Location</small>
                    <strong class="fs-6">{{ $purchase->receiving_location ?? 'Central Warehouse' }}</strong>
                    <div class="small text-muted">Payment: {{ $purchase->payment_status === 'Unpaid' ? 'Credit (Unpaid)' : 'Paid' }}</div>
                </div>
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Financial Totals</small>
                    <strong class="fs-6">Pre-Tax: ₹ {{ number_format($purchase->pre_tax_amount ?? $purchase->total_amount, 2) }}</strong>
                    <div class="small text-success font-monospace fw-bold">Net Total: ₹ {{ number_format($purchase->net_amount, 2) }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted uppercase d-block extra-small">Workflow Timestamps</small>
                    <div class="extra-small">Created: <strong>{{ $purchase->created_at->format('d-m-Y h:i A') }}</strong></div>
                    <div class="extra-small">Posted: <strong>{{ $purchase->posted_at ? $purchase->posted_at->format('d-m-Y h:i A') : 'N/A' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ITEMS TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="card-header bg-dark text-white py-2.5">
            <h6 class="m-0 fw-bold"><i class="bi bi-list-check me-2"></i> PURCHASE INVOICE LINE ITEMS</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 4%;">#</th>
                        <th>PRODUCT CODE</th>
                        <th style="width: 25%;">ITEM NAME</th>
                        <th style="width: 20%;">SALT COMPOSITION</th>
                        <th>BATCH NO.</th>
                        <th class="text-center">EXPIRY</th>
                        <th>PACK SIZE</th>
                        <th class="text-end">MRP (₹)</th>
                        <th class="text-end">PTR (₹)</th>
                        <th class="text-center">QTY</th>
                        <th class="text-center">FREE</th>
                        <th class="text-center">GST %</th>
                        <th class="text-end">LINE TOTAL (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->items as $index => $item)
                        @php
                            $ptrVal = (float) ($item->ptr ?? $item->purchase_rate);
                            $lineBase = $ptrVal * $item->quantity;
                        @endphp
                        <tr>
                            <td class="text-center font-monospace">{{ $index + 1 }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $item->product->product_code ?? 'DAV-'.$item->product_id }}</span></td>
                            <td><strong class="text-dark d-block">{{ $item->product->name ?? 'N/A' }}</strong></td>
                            <td><small class="text-muted">{{ $item->product->composition ?? 'Generic Salt' }}</small></td>
                            <td><span class="font-monospace fw-bold">{{ $item->batch_no }}</span></td>
                            <td class="text-center font-monospace">{{ date('m/Y', strtotime($item->expiry_date)) }}</td>
                            <td><span class="badge bg-light text-secondary border extra-small">{{ $item->product->pack_size ?? '10 Tab' }}</span></td>
                            <td class="text-end font-monospace">₹ {{ number_format($item->mrp, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($ptrVal, 2) }}</td>
                            <td class="text-center font-monospace fw-bold fs-6 text-primary">{{ $item->quantity }}</td>
                            <td class="text-center font-monospace">{{ $item->free_qty }}</td>
                            <td class="text-center font-monospace">{{ $item->gst_rate }}%</td>
                            <td class="text-end font-monospace fw-bold text-dark">₹ {{ number_format($lineBase, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- FOOTER FINANCIAL BREAKDOWN -->
        <div class="card-footer bg-light p-3 border-top">
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Total Pre-Tax Base Amount:</span>
                        <strong class="font-monospace">₹ {{ number_format($purchase->pre_tax_amount ?? $purchase->total_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-danger">
                        <span>Purchase Discount Deducted ({{ number_format($purchase->discount_percent, 2) }}%):</span>
                        <strong class="font-monospace">- ₹ {{ number_format($purchase->discount_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom font-weight-bold">
                        <span>Taxable Value (Before GST):</span>
                        <strong class="font-monospace">₹ {{ number_format($purchase->taxable_amount ?? ($purchase->total_amount - $purchase->discount_amount), 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Total GST Amount:</span>
                        <strong class="font-monospace text-info">₹ {{ number_format($purchase->gst_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 my-1 bg-dark text-white px-3 rounded shadow-sm">
                        <span class="uppercase fw-bold text-white">NET PURCHASE AMOUNT:</span>
                        <strong class="font-monospace fs-5 text-warning">₹ {{ number_format($purchase->net_amount, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- POST ACTION IF DRAFT -->
    @if($purchase->status === 'DRAFT')
        <div class="card dh-card shadow-sm p-3 mb-3 bg-light border-warning">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <strong class="text-dark d-block fs-6"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Active Draft Purchase Invoice</strong>
                    <span class="text-muted extra-small">Stock inventory has NOT been modified for this draft. Click POST below to finalize and receive inventory.</span>
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('purchase.post', $purchase->id) }}" method="POST" onsubmit="return confirm('Post purchase invoice and update inventory stock?')">
                        @csrf
                        <button type="submit" class="btn btn-success fw-bold px-4">
                            <i class="bi bi-check-circle me-1"></i> Post & Receive Stock
                        </button>
                    </form>
                    <form action="{{ route('purchase.cancel', $purchase->id) }}" method="POST" onsubmit="return confirm('Cancel this draft purchase?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger fw-bold px-3">
                            <i class="bi bi-x-circle me-1"></i> Cancel Draft
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
