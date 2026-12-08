@extends('layouts.admin')

@section('title', 'GSTR-3B Summary Report - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Reports & Logs', 'url' => '#'],
        ['label' => 'GST Reports', 'url' => route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate])],
        ['label' => 'GSTR-3B']
    ]" />

    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0 font-monospace">GSTR-3B STATUTORY TAX SUMMARY</h5>
                <p class="text-muted extra-small mb-0">Summary of outward taxable supplies, eligible ITC & net tax liability</p>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-admin-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> PRINT REPORT
        </button>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form method="GET" action="{{ route('admin.reports.gst.gstr3b') }}" class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">REPORTING OUTLET / SCOPE</label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="all" {{ $selectedOutletId === 'all' ? 'selected' : '' }}>🌐 All Outlets (Consolidated View)</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ (string)$selectedOutletId === (string)$o->id ? 'selected' : '' }}>{{ $o->store_name }} ({{ $o->store_code }})</option>
                    @endforeach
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
                <a href="{{ route('admin.reports.gst.gstr3b') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- SECTION 3.1 OUTWARD TAXABLE SUPPLIES -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
        <div class="card-header bg-dark text-white py-3">
            <h6 class="fw-bold m-0 font-monospace text-uppercase">3.1 Details of Outward Supplies and Inward Supplies Liable to Reverse Charge</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="table-light font-monospace text-uppercase">
                    <tr>
                        <th>Nature of Supplies</th>
                        <th class="text-end">Total Taxable Value</th>
                        <th class="text-end">Integrated Tax (IGST)</th>
                        <th class="text-end">Central Tax (CGST)</th>
                        <th class="text-end">State Tax (SGST)</th>
                        <th class="text-end">Total Tax</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-dark">(a) Outward Taxable Supplies (other than zero rated, nil rated & exempted)</td>
                        <td class="text-end fw-bold text-success">₹{{ number_format($summary['netTaxableSales'], 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['salesIgst'], 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['salesCgst'], 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['salesSgst'], 2) }}</td>
                        <td class="text-end fw-bold text-primary">₹{{ number_format($summary['netOutputGst'], 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 4. ELIGIBLE INPUT TAX CREDIT (ITC) -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
        <div class="card-header bg-dark text-white py-3">
            <h6 class="fw-bold m-0 font-monospace text-uppercase">4. Eligible Input Tax Credit (ITC)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="table-light font-monospace text-uppercase">
                    <tr>
                        <th>Details</th>
                        <th class="text-end">Integrated Tax (IGST)</th>
                        <th class="text-end">Central Tax (CGST)</th>
                        <th class="text-end">State Tax (SGST)</th>
                        <th class="text-end">Total Eligible ITC</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-dark">(A) Input Tax Credit Available (All other ITC from Inward Purchases)</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['purchaseIgst'], 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['purchaseCgst'], 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($summary['purchaseSgst'], 2) }}</td>
                        <td class="text-end fw-bold text-warning">₹{{ number_format($summary['netInputGst'], 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 6. NET TAX LIABILITY PAYABLE -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-success text-white py-3">
            <h6 class="fw-bold m-0 font-monospace text-uppercase">6. Net Tax Payable / Tax Position</h6>
        </div>
        <div class="p-3 bg-light">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted extra-small font-monospace">NET GST POSITION (OUTPUT GST - INPUT GST)</div>
                    <div class="h4 fw-bold {{ $summary['netGstPosition'] >= 0 ? 'text-danger' : 'text-success' }} mb-0">
                        ₹{{ number_format(abs($summary['netGstPosition']), 2) }}
                    </div>
                </div>
                <span class="badge {{ $summary['netGstPosition'] >= 0 ? 'bg-danger' : 'bg-success' }} p-2">
                    {{ $summary['netGstPosition'] >= 0 ? 'TAX LIABILITY PAYABLE' : 'ITC CREDIT CARRIED FORWARD' }}
                </span>
            </div>
        </div>
    </div>

</div>
@endsection
