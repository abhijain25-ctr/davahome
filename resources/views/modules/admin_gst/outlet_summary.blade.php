@extends('layouts.admin')

@section('title', 'Outlet GST Summary Report - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Reports & Logs', 'url' => '#'],
        ['label' => 'GST Reports', 'url' => route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate])],
        ['label' => 'Outlet Summary']
    ]" />

    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0 font-monospace">OUTLET WISE GST SUMMARY REPORT</h5>
                <p class="text-muted extra-small mb-0">Outlet & GSTIN breakdown of taxable sales, purchase & net tax liability</p>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-admin-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> PRINT REPORT
        </button>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form method="GET" action="{{ route('admin.reports.gst.outlet-summary') }}" class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">REPORTING OUTLET / SCOPE</label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="all" selected>🌐 All Outlets (Consolidated Management Summary)</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">FROM DATE</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">TO DATE</label>
                <input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm">
            </div>
            <input type="hidden" name="period" value="custom">
            <div class="col-md-2 col-sm-6 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-admin-primary w-100">Filter</button>
                <a href="{{ route('admin.reports.gst.outlet-summary') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- CONSOLIDATED OUTLET TABLE -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-dark text-white py-3">
            <h6 class="fw-bold m-0 font-monospace text-uppercase">Consolidated Outlet GST Directory ({{ count($outletSummaries) }} Outlets)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="table-light font-monospace text-uppercase">
                    <tr>
                        <th>Outlet Name</th>
                        <th>Code</th>
                        <th>GSTIN</th>
                        <th>State</th>
                        <th class="text-end">Taxable Sales</th>
                        <th class="text-end">Output GST</th>
                        <th class="text-end">Taxable Purchase</th>
                        <th class="text-end">Input GST</th>
                        <th class="text-end">Net GST Position</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($outletSummaries as $item)
                        @php
                            $o = $item['outlet'];
                            $s = $item['summary'];
                        @endphp
                        <tr>
                            <td class="fw-bold text-dark">{{ $o->store_name }}</td>
                            <td><span class="badge bg-light text-dark font-monospace">{{ $o->store_code }}</span></td>
                            <td class="font-monospace text-muted">{{ $o->gstin ?: 'N/A' }}</td>
                            <td>{{ $o->state }}</td>
                            <td class="text-end fw-bold text-success">₹{{ number_format($s['netTaxableSales'], 2) }}</td>
                            <td class="text-end font-monospace text-primary">₹{{ number_format($s['netOutputGst'], 2) }}</td>
                            <td class="text-end font-monospace">₹{{ number_format($s['netTaxablePurchase'], 2) }}</td>
                            <td class="text-end font-monospace text-warning">₹{{ number_format($s['netInputGst'], 2) }}</td>
                            <td class="text-end fw-bold {{ $s['netGstPosition'] >= 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format(abs($s['netGstPosition']), 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
