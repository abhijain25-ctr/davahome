@extends('layouts.app')

@section('title', 'Stock Audit Report - DAVAHOME')

@push('styles')
<style>
/* Screen View Styling */
.stock-audit-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
}

.audit-table th {
    background-color: #f8fafc !important;
    color: #1e293b;
    font-weight: 700;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border-bottom: 2px solid #cbd5e1 !important;
    vertical-align: middle;
}

.audit-table td {
    font-size: 0.83rem;
    vertical-align: middle;
    color: #334155;
}

.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
}
.dh-breadcrumb-link:hover {
    color: #16833B !important;
}

/* Print Only Container (Hidden on Screen) */
.stock-audit-print-header {
    display: none;
}

/* A4 Portrait Print Stylesheet */
@media print {
    @page {
        size: A4 portrait;
        margin: 8mm 6mm 8mm 6mm;
    }

    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 7.5pt !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Hide screen controls, navigation, sidebars, buttons */
    .no-print,
    nav,
    .navbar,
    .sidebar,
    .pharma-sidebar,
    .dh-sidebar,
    header,
    footer,
    .btn,
    .card-header,
    form {
        display: none !important;
    }

    .container-fluid, .main-content, .content-wrapper, main {
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
    }

    /* Print Header */
    .stock-audit-print-header {
        display: block !important;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 2px solid #16833B;
    }

    .print-logo-title {
        font-size: 14pt;
        font-weight: 800;
        color: #16833B;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .print-sub-title {
        font-size: 10pt;
        font-weight: 700;
        color: #1e293b;
        margin: 2px 0 0 0;
    }

    .print-meta-bar {
        font-size: 7pt;
        color: #475569;
        margin-top: 4px;
        display: flex;
        justify-content: space-between;
    }

    /* Table Formatting for A4 Portrait Width */
    .stock-audit-card {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .table-responsive {
        overflow: visible !important;
    }

    .audit-table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 7.2pt !important;
        table-layout: fixed !important;
        margin-top: 4px !important;
    }

    .audit-table thead {
        display: table-header-group !important; /* Repeats table header on every printed page */
        background-color: #f1f5f9 !important;
    }

    .audit-table tr {
        page-break-inside: avoid !important;
    }

    .audit-table th, .audit-table td {
        border: 1px solid #94a3b8 !important;
        padding: 3px 2px !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        white-space: normal !important;
        line-height: 1.15 !important;
        color: #000000 !important;
    }

    .audit-table th {
        font-weight: 800 !important;
        background-color: #e2e8f0 !important;
        text-transform: uppercase;
        text-align: left;
    }

    /* Strict A4 Portrait Column Width Allocations (Total 100%) */
    .col-sr     { width: 3.5%; text-align: center; }
    .col-sku    { width: 7.5%; }
    .col-name   { width: 16%; font-weight: bold; }
    .col-brand  { width: 10.5%; }
    .col-salt   { width: 14%; }
    .col-pack   { width: 6.5%; }
    .col-batch  { width: 7.5%; }
    .col-exp    { width: 6.5%; text-align: center; }
    .col-rack   { width: 5.5%; text-align: center; }
    .col-mrp    { width: 6.5%; text-align: right; }
    .col-stock  { width: 7.5%; text-align: right; }
    .col-dprice { width: 6%; text-align: right; }
    .col-total  { width: 6.5%; text-align: right; font-weight: bold; }

    /* Print Footer */
    .print-footer {
        display: block !important;
        margin-top: 10px;
        padding-top: 4px;
        border-top: 1px solid #cbd5e1;
        font-size: 6.5pt;
        color: #64748b;
        text-align: right;
    }
}
</style>
@endpush

@section('content')
<div class="container-fluid p-3">

    <!-- DEDICATED PRINT HEADER (Only visible during print) -->
    <div class="stock-audit-print-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1 class="print-logo-title">DAVAHOME PHARMACY</h1>
                <div class="print-sub-title">STOCK AUDIT REPORT — BATCH-WISE VALUATION</div>
            </div>
            <div class="text-end">
                <div style="font-size: 8pt; font-weight: bold; color: #16833B;">OUTLET: DAVAHOME UDAIPUR</div>
                <div style="font-size: 7.5pt; color: #475569;">Date: {{ date('d-m-Y h:i A') }}</div>
            </div>
        </div>
        <div class="print-meta-bar">
            <span><strong>Filter:</strong> {{ $search ? $search : 'All Active Stock' }}</span>
            <span><strong>Total Records:</strong> {{ $totalBatchesCount }} Batches &bull; <strong>Valuation:</strong> ₹ {{ number_format($totalSaleValueSum, 2) }}</span>
        </div>
    </div>

    <!-- PAGE HEADER & BREADCRUMB (Screen Only) -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border no-print">
        <div>
            <div class="small text-muted mb-1 font-monospace extra-small">
                <a href="{{ route('reports.index') }}" class="dh-breadcrumb-link">Reports & Logs</a> &gt; 
                <a href="{{ route('reports.stock-hub') }}" class="dh-breadcrumb-link">Stock Reports</a> &gt; 
                <strong class="text-success">Stock Audit</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="p-2.5 rounded-3 border" style="background: #F0FDF4; color: #16833B;">
                    <i class="bi bi-clipboard-data fs-2"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">STOCK AUDIT</h4>
                    <p class="text-muted small mb-0">Detailed Batch-Wise Inventory & Stock Valuation</p>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.stock.audit.export', ['search' => $search]) }}" class="btn btn-outline-success btn-sm fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button onclick="window.print()" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-printer me-1"></i> PRINT REPORT
            </button>
        </div>
    </div>

    <!-- FILTER & SEARCH BAR (Screen Only) -->
    <div class="card bg-white border-0 shadow-sm rounded-3 mb-3 p-3 no-print">
        <form method="GET" action="{{ route('reports.stock-audit') }}" class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control form-control-sm border-start-0" placeholder="Search by Product, SKU, Batch, Brand, Composition..." value="{{ $search }}">
                    @if($search)
                        <a href="{{ route('reports.stock-audit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle"></i> Clear</a>
                    @endif
                    <button type="submit" class="btn btn-success btn-sm" style="background-color: #16833B; border-color: #16833B;">Filter</button>
                </div>
            </div>
            <div class="col-md-6 col-lg-7 text-md-end">
                <span class="badge bg-light text-dark border font-monospace me-2 px-2.5 py-1.5 fs-7">
                    <i class="bi bi-layers text-success me-1"></i> {{ $totalBatchesCount }} Batches Listed
                </span>
                <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace px-2.5 py-1.5 fs-7">
                    <i class="bi bi-currency-rupee me-1"></i> Sale Valuation: ₹ {{ number_format($totalSaleValueSum, 2) }}
                </span>
            </div>
        </form>
    </div>

    <!-- SUMMARY KPI CARDS (Screen Only) -->
    <div class="row g-3 mb-3 no-print">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-success border-4">
                <small class="text-muted uppercase fw-bold extra-small">Total Batch Records</small>
                <h4 class="fw-extrabold font-monospace text-dark mb-0">{{ number_format($totalBatchesCount) }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-primary border-4">
                <small class="text-primary uppercase fw-bold extra-small">Converted Stock Units</small>
                <h4 class="fw-extrabold font-monospace text-primary mb-0">{{ number_format($totalConvertedUnits) }} <span class="fs-6 text-muted fw-normal">Units</span></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white p-3 rounded-3 border-0">
                <small class="text-white-50 uppercase fw-bold extra-small">Total Sale Valuation</small>
                <h4 class="fw-extrabold font-monospace text-warning mb-0">₹ {{ number_format($totalSaleValueSum, 2) }}</h4>
            </div>
        </div>
    </div>

    <!-- MAIN AUDIT TABLE CARD -->
    <div class="card stock-audit-card shadow-sm border-0 mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center py-2.5 no-print">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-table me-2 text-success"></i> Batch-Wise Stock Audit Register
            </h6>
            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace extra-small">A4 Portrait Print Ready</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 audit-table">
                    <thead>
                        <tr>
                            <th class="col-sr">Sr. No.</th>
                            <th class="col-sku">SKU ID</th>
                            <th class="col-name">Product Name</th>
                            <th class="col-brand">Brand Name</th>
                            <th class="col-salt">Salt / Composition</th>
                            <th class="col-pack">Pack Size</th>
                            <th class="col-batch">Batch No.</th>
                            <th class="col-exp">Expiry</th>
                            <th class="col-rack">Rack</th>
                            <th class="col-mrp text-end">MRP (₹)</th>
                            <th class="col-stock text-end">Stock</th>
                            <th class="col-dprice text-end">D.Price (₹)</th>
                            <th class="col-total text-end">Sale Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allItems as $idx => $item)
                            <tr>
                                <td class="col-sr text-center font-monospace">{{ $idx + 1 }}</td>
                                <td class="col-sku font-monospace fw-bold text-dark">{{ $item->product_code }}</td>
                                <td class="col-name text-dark fw-semibold">{{ $item->product_name }}</td>
                                <td class="col-brand text-muted">{{ $item->brand_name }}</td>
                                <td class="col-salt text-muted">{!! $item->composition !!}</td>
                                <td class="col-pack font-monospace text-muted">{{ $item->pack_size }}</td>
                                <td class="col-batch font-monospace fw-bold text-dark">{{ $item->batch_no }}</td>
                                <td class="col-exp text-center font-monospace">{{ $item->expiry_date }}</td>
                                <td class="col-rack text-center font-monospace text-muted">{{ $item->location }}</td>
                                <td class="col-mrp text-end font-monospace">₹ {{ number_format($item->mrp, 2) }}</td>
                                <td class="col-stock text-end font-monospace">
                                    <strong class="text-dark">{!! $item->short_stock !!}</strong>
                                </td>
                                <td class="col-dprice text-end font-monospace">₹ {{ number_format($item->d_price, 2) }}</td>
                                <td class="col-total text-end font-monospace text-success fw-bold">₹ {{ number_format($item->total_sale_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted py-4">No active stock batch records found matching search filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold border-top border-2">
                            <td colspan="10" class="text-end uppercase font-monospace">TOTAL AUDIT VALUATION:</td>
                            <td class="text-end font-monospace text-primary">{{ number_format($totalConvertedUnits) }} Units</td>
                            <td class="text-end font-monospace">--</td>
                            <td class="text-end font-monospace text-success fs-6">₹ {{ number_format($totalSaleValueSum, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- PRINT FOOTER (Only visible on print) -->
    <div class="print-footer">
        Generated by DavaHome Pharmacy Management System &bull; Page 1 &bull; End of Stock Audit Report
    </div>

</div>
@endsection
