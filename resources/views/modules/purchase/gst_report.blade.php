@extends('layouts.app')

@section('title', 'Purchase GST Report - DAVAHOME RX POS')

@push('styles')
<style>
.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
}

.dh-breadcrumb-link:hover {
    color: #16833B !important;
    text-decoration: underline;
}
</style>
@endpush

@section('content')
<div class="container-fluid px-3 py-2">

    <!-- BREADCRUMB & PAGE HEADER -->
    <div class="mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="small text-muted mb-1 font-monospace extra-small">
            <a href="{{ route('reports.index') }}" class="dh-breadcrumb-link">Reports & Logs</a> &gt; 
            <a href="{{ route('reports.gst-hub') }}" class="dh-breadcrumb-link">GST Reports</a> &gt; 
            <strong class="text-success">Purchase Register</strong>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-file-earmark-spreadsheet text-success me-2"></i> Indian Purchase GST Reconciliation Report
                </h4>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('purchase.reports.gst.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-success fw-bold" style="background-color: #16833B; border-color: #16833B;">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export to Excel (.xlsx)
                </a>
                @if(Auth::user()->isAdmin())
                <a href="{{ route('purchase.history') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Purchase History
                </a>
                @endif
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form action="{{ route('purchase.reports.gst') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label extra-small uppercase fw-bold text-muted mb-1">START DATE</label>
                    <input type="date" class="form-control form-control-sm fw-semibold" name="start_date" value="{{ $startDate }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label extra-small uppercase fw-bold text-muted mb-1">END DATE</label>
                    <input type="date" class="form-control form-control-sm fw-semibold" name="end_date" value="{{ $endDate }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-success w-100 fw-bold" style="background-color: #16833B; border-color: #16833B;">
                        <i class="bi bi-filter me-1"></i> Filter GST Report
                    </button>
                    <a href="{{ route('purchase.reports.gst') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- METRICS CARDS -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block fw-bold">TOTAL TAXABLE PURCHASE VALUE</span>
                <strong class="fs-4 text-dark font-monospace">{{ inr_format($totalTaxable) }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block fw-bold">TOTAL INPUT GST CREDIT</span>
                <strong class="fs-4 text-info font-monospace">{{ inr_format($totalGst) }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dh-card p-3 bg-light border shadow-sm">
                <span class="text-muted extra-small uppercase d-block fw-bold">TOTAL NET PURCHASE COST</span>
                <strong class="fs-4 text-success font-monospace">{{ inr_format($totalNet) }}</strong>
            </div>
        </div>
    </div>

    <!-- GST RECONCILIATION TABLE -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-white border-bottom py-2 px-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table me-1 text-success"></i> Purchase GST Summary Statement</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Purchase Order #</th>
                            <th>Date</th>
                            <th>Supplier Inv #</th>
                            <th>Distributor / Supplier</th>
                            <th>GSTIN</th>
                            <th class="text-end">Taxable (₹)</th>
                            <th class="text-end">CGST (₹)</th>
                            <th class="text-end">SGST (₹)</th>
                            <th class="text-end">IGST (₹)</th>
                            <th class="text-end">Total GST (₹)</th>
                            <th class="text-end">Net Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                            @php $halfGst = $p->gst_amount / 2; @endphp
                            <tr>
                                <td class="font-monospace fw-bold text-dark">{{ $p->purchase_no }}</td>
                                <td class="font-monospace">{{ indian_date($p->invoice_date) }}</td>
                                <td class="font-monospace text-primary fw-bold">{{ $p->invoice_no }}</td>
                                <td><strong class="text-dark">{{ $p->supplier->name ?? 'N/A' }}</strong></td>
                                <td class="font-monospace">{{ $p->supplier->gst_number ?? 'URP' }}</td>
                                <td class="text-end font-monospace">{{ inr_format($p->total_amount) }}</td>
                                <td class="text-end font-monospace">{{ inr_format($halfGst) }}</td>
                                <td class="text-end font-monospace">{{ inr_format($halfGst) }}</td>
                                <td class="text-end font-monospace text-muted">₹ 0.00</td>
                                <td class="text-end font-monospace text-info">{{ inr_format($p->gst_amount) }}</td>
                                <td class="text-end font-monospace fw-bold text-success">{{ inr_format($p->net_amount) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">No purchase records found in the selected date range.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

