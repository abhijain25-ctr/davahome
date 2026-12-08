@extends('layouts.app')

@section('title', 'Distributor Ledger - ' . $supplier->name)

@section('content')
<div class="container-fluid px-3 py-2">
    <x-breadcrumb :items="[
        ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Distributors', 'url' => route('purchase.distributors')],
        ['label' => 'Ledger: ' . $supplier->name]
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-book-half text-info me-2"></i> Distributor Ledger: <span class="text-primary">{{ $supplier->name }}</span>
            </h5>
            <small class="text-muted">GSTIN: {{ $supplier->gst_number ?? 'URP' }} &bull; Mobile: {{ $supplier->phone ?? 'N/A' }}</small>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block">TOTAL PURCHASE ORDERS</span>
                <strong class="fs-4 text-dark font-monospace">{{ $purchases->count() }} Orders</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block">CUMULATIVE PURCHASE VALUE</span>
                <strong class="fs-4 text-success font-monospace">inr_format({{ $totalPurchased }})</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block">NET OUTSTANDING BALANCE</span>
                <strong class="fs-4 text-danger font-monospace">inr_format({{ $purchases->where('payment_status', 'Unpaid')->sum('net_amount') }})</strong>
            </div>
        </div>
    </div>

    <!-- LEDGER TRANSACTIONS TABLE -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-white border-bottom py-2 px-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-text me-1"></i> Purchase Order Ledger Entries</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Purchase Order #</th>
                            <th>Supplier Inv #</th>
                            <th>Type</th>
                            <th class="text-end">Taxable (₹)</th>
                            <th class="text-end">GST (₹)</th>
                            <th class="text-end">Net Amount (₹)</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                            <tr>
                                <td class="font-monospace">{{ indian_date($p->invoice_date) }}</td>
                                <td class="font-monospace fw-bold text-dark">{{ $p->purchase_no }}</td>
                                <td class="font-monospace text-primary fw-bold">{{ $p->invoice_no }}</td>
                                <td><span class="badge bg-light text-dark border">Purchase Order</span></td>
                                <td class="text-end font-monospace">inr_format({{ $p->total_amount }})</td>
                                <td class="text-end font-monospace text-info">inr_format({{ $p->gst_amount }})</td>
                                <td class="text-end font-monospace fw-bold text-success">inr_format({{ $p->net_amount }})</td>
                                <td class="text-center">
                                    @if($p->payment_status === 'Paid')
                                        <span class="badge bg-success font-monospace">Paid</span>
                                    @else
                                        <span class="badge bg-danger font-monospace">Unpaid</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No ledger transactions found for this distributor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
