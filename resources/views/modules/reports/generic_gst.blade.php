@extends('layouts.app')

@section('title', $title . ' - DAVAHOME')

@push('styles')
<style>
.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
    cursor: pointer;
}

.dh-breadcrumb-link:hover {
    color: #16833B !important;
    text-decoration: underline;
}

@media print {
    .dh-breadcrumb-nav {
        display: none !important;
    }
}
</style>
@endpush

@section('content')
<div class="container-fluid p-3">

    <!-- PAGE HEADER -->
    <div class="mb-3 bg-white p-3 rounded-3 shadow-sm border dh-reports-header">
        <div class="small text-muted mb-1 font-monospace extra-small dh-breadcrumb-nav">
            <a href="{{ route('reports.index') }}" class="dh-breadcrumb-link">Reports & Logs</a> &gt; 
            <a href="{{ route('reports.gst-hub') }}" class="dh-breadcrumb-link">GST Reports</a> &gt; 
            <strong class="text-success">{{ $reportName ?? match($reportCode ?? '') {
                'SALES_REGISTER' => 'Sales Register',
                'DAY_WISE' => 'Day Wise Summary',
                'GSTR3B' => 'GSTR-3B',
                'GSTR1' => 'GSTR-1',
                'GSTR2A' => 'GSTR-2A',
                'GSTR2B' => 'GSTR-2B',
                'HSN_GST' => 'HSN Wise GST',
                'COMPOSITION' => 'Composition GST',
                default => 'Sales Register'
            } }}</strong>
        </div>
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="p-2 rounded-3 border" style="background: #F0FDF4; color: #16833B;">
                    <i class="bi bi-file-earmark-spreadsheet fs-3"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">{{ $title }}</h4>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('reports.gst.export', array_merge(request()->query(), ['report_code' => $reportCode])) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                    <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
                </a>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="bi bi-printer me-1"></i> Print Statement
                </button>
                <a href="{{ route('reports.gst-hub') }}" class="btn btn-outline-success btn-sm fw-bold">
                    <i class="bi bi-grid me-1"></i> GST Reports Hub
                </a>
            </div>
        </div>
    </div>

    <!-- DATE FILTER BAR -->
    <div class="card border-0 shadow-sm bg-white mb-4 p-3 rounded-3 border">
        <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">START DATE</label>
                <input type="date" name="start_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ $startDate }}">
            </div>
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">END DATE</label>
                <input type="date" name="end_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ $endDate }}">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success fw-bold w-100" style="background-color: #16833B; border-color: #16833B;">
                    <i class="bi bi-filter me-1"></i> Filter Report
                </button>
                <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT SPECIFIC VIEW CONTENT -->
    @if($reportCode === 'DAY_WISE')
        <div class="card border-0 shadow-sm bg-white rounded-3 border">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th class="text-center">Total Bills</th>
                                <th class="text-end">Gross Sales (₹)</th>
                                <th class="text-end">Discount (₹)</th>
                                <th class="text-end">GST Collected (₹)</th>
                                <th class="text-end">Net Revenue (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dailySummary as $row)
                                <tr>
                                    <td><strong class="font-monospace text-dark">{{ indian_date($row->date) }}</strong></td>
                                    <td class="text-center font-monospace">{{ $row->total_bills }}</td>
                                    <td class="text-end font-monospace">₹ {{ number_format($row->gross_amount, 2) }}</td>
                                    <td class="text-end font-monospace text-danger">- ₹ {{ number_format($row->discount, 2) }}</td>
                                    <td class="text-end font-monospace text-primary">₹ {{ number_format($row->gst_amount, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->net_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No daily sales summary available for selected dates.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif($reportCode === 'GSTR3B')
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-success border-4">
                    <small class="text-muted extra-small uppercase fw-bold">Outward Taxable Supplies (3.1a)</small>
                    <h4 class="fw-bold font-monospace text-dark mt-1">₹ {{ number_format($grossTaxable, 2) }}</h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-primary border-4">
                    <small class="text-muted extra-small uppercase fw-bold">Output IGST / CGST / SGST</small>
                    <h4 class="fw-bold font-monospace text-primary mt-1">₹ {{ number_format($outputGst, 2) }}</h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-warning border-4">
                    <small class="text-muted extra-small uppercase fw-bold">CGST Amount</small>
                    <h4 class="fw-bold font-monospace text-dark mt-1">₹ {{ number_format($cgst, 2) }}</h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-info border-4">
                    <small class="text-muted extra-small uppercase fw-bold">SGST Amount</small>
                    <h4 class="fw-bold font-monospace text-dark mt-1">₹ {{ number_format($sgst, 2) }}</h4>
                </div>
            </div>
        </div>

    @elseif($reportCode === 'HSN_GST')
        <div class="card border-0 shadow-sm bg-white rounded-3 border">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>HSN Code</th>
                                <th>Product Item</th>
                                <th class="text-center">GST %</th>
                                <th class="text-center">Sold Units</th>
                                <th class="text-end">Taxable Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($hsnSummary as $row)
                                <tr>
                                    <td><strong class="font-monospace text-dark">{{ $row->hsn_code ?? 'N/A' }}</strong></td>
                                    <td>{{ $row->product_name }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $row->gst_rate }}%</span></td>
                                    <td class="text-center font-monospace">{{ $row->total_qty }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->total_value, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No HSN wise GST summary available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif($reportCode === 'COMPOSITION')
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm bg-white p-4 rounded-3 border-start border-warning border-4">
                    <small class="text-muted extra-small uppercase fw-bold">Total Turnover Subject to Composition Scheme</small>
                    <h3 class="fw-bold font-monospace text-dark mt-1">₹ {{ number_format($turnover, 2) }}</h3>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm bg-white p-4 rounded-3 border-start border-success border-4">
                    <small class="text-muted extra-small uppercase fw-bold">Net Composition Tax Payable (CMP-08 @ 1%)</small>
                    <h3 class="fw-bold font-monospace text-success mt-1">₹ {{ number_format($compositionTax, 2) }}</h3>
                </div>
            </div>
        </div>

    @elseif(in_array($reportCode, ['SALES_REGISTER', 'GSTR1']))
        <div class="card border-0 shadow-sm bg-white rounded-3 border">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Bill No</th>
                                <th>Customer</th>
                                <th>Date & Time</th>
                                <th class="text-end">Gross Total</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">GST Amount</th>
                                <th class="text-end">Net Amount (₹)</th>
                                <th>Payment Mode</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bills ?? [] as $b)
                                <tr>
                                    <td><strong class="font-monospace text-dark">{{ $b->bill_no }}</strong></td>
                                    <td>{{ $b->customer_name }}</td>
                                    <td>{{ indian_date($b->bill_date, true) }}</td>
                                    <td class="text-end font-monospace">₹ {{ number_format($b->total_amount, 2) }}</td>
                                    <td class="text-end font-monospace text-danger">- ₹ {{ number_format($b->discount_amount, 2) }}</td>
                                    <td class="text-end font-monospace text-primary">₹ {{ number_format($b->gst_amount, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($b->net_amount, 2) }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $b->payment_mode }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No completed sales records found for selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif(in_array($reportCode, ['GSTR2A', 'GSTR2B']))
        <div class="card border-0 shadow-sm bg-white rounded-3 border">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice No</th>
                                <th>Distributor / Supplier</th>
                                <th>Purchase Date</th>
                                <th class="text-end">Taxable Amount</th>
                                <th class="text-end">GST Amount</th>
                                <th class="text-end">Grand Total (₹)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchases ?? [] as $p)
                                <tr>
                                    <td><strong class="font-monospace text-dark">{{ $p->invoice_number ?? $p->id }}</strong></td>
                                    <td>{{ $p->supplier_name ?? 'Distributor' }}</td>
                                    <td>{{ indian_date($p->purchase_date ?? now()) }}</td>
                                    <td class="text-end font-monospace">₹ {{ number_format($p->taxable_amount ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace text-primary">₹ {{ number_format($p->gst_amount ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($p->grand_total ?? 0, 2) }}</td>
                                    <td><span class="badge bg-success-subtle text-success border">{{ $p->payment_status ?? 'Paid' }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No inward purchase records found for selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @else
        <div class="card border-0 shadow-sm bg-white rounded-3 border p-4 text-center">
            <i class="bi bi-file-earmark-check display-4 text-success opacity-50 mb-2"></i>
            <h5 class="fw-bold text-dark mb-1">{{ $title }}</h5>
            <p class="text-muted small mb-0">GST Statement generated for date range <strong>{{ $startDate }}</strong> to <strong>{{ $endDate }}</strong>.</p>
        </div>
    @endif

</div>
@endsection
