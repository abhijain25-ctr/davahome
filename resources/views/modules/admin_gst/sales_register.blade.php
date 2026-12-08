@extends('layouts.admin')

@section('title', 'Sales Register Report - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB -->
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Reports & Logs', 'url' => '#'],
        ['label' => 'GST Reports', 'url' => route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate])],
        ['label' => 'Sales Register']
    ]" />

    <!-- HEADER & ACTION BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0 font-monospace">SALES REGISTER (OUTWARD GST)</h5>
                <p class="text-muted extra-small mb-0">Detailed list of completed sales & outward tax breakdown</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.reports.gst.export', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate, 'report_type' => 'sales']) }}" class="btn btn-sm btn-outline-success fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button type="button" class="btn btn-sm btn-admin-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> PRINT REPORT
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form method="GET" action="{{ route('admin.reports.gst.sales-register') }}" class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">REPORTING OUTLET / SCOPE</label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="all" {{ $selectedOutletId === 'all' ? 'selected' : '' }}>🌐 All Outlets (Consolidated View)</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ (string)$selectedOutletId === (string)$o->id ? 'selected' : '' }}>
                            {{ $o->store_name }} ({{ $o->store_code }})
                        </option>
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
                <a href="{{ route('admin.reports.gst.sales-register') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-white py-3">
            <div class="d-flex align-items-center justify-content-between">
                <h6 class="fw-bold m-0 font-monospace text-uppercase">Outward Sales Invoices ({{ $bills->total() }} Records)</h6>
                <div class="extra-small text-muted font-monospace">Period: {{ $fromDate }} to {{ $toDate }}</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="table-light font-monospace text-uppercase">
                    <tr>
                        <th>Invoice No</th>
                        <th>Date</th>
                        <th>Outlet</th>
                        <th>Customer</th>
                        <th>GSTIN</th>
                        <th class="text-end">Taxable Amount</th>
                        <th class="text-end">CGST</th>
                        <th class="text-end">SGST</th>
                        <th class="text-end">IGST</th>
                        <th class="text-end">Total GST</th>
                        <th class="text-end">Net Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $b)
                        <tr>
                            <td class="font-monospace fw-bold text-success">{{ $b->bill_no }}</td>
                            <td class="text-muted">{{ $b->bill_date }}</td>
                            <td><span class="badge bg-light text-dark font-monospace">{{ $b->store_name }}</span></td>
                            <td>{{ $b->customer_name ?: 'Walk-in Customer' }}</td>
                            <td class="font-monospace text-muted">{{ $b->gstin ?: '-' }}</td>
                            <td class="text-end fw-bold">₹{{ number_format($b->taxable_amount, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($b->cgst_amount, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($b->sgst_amount, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($b->igst_amount, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-primary">₹{{ number_format($b->gst_amount, 2) }}</td>
                            <td class="text-end fw-bold text-dark">₹{{ number_format($b->net_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No GST sales data found for the selected outlet and date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bills->hasPages())
            <div class="card-footer bg-white py-2">
                {{ $bills->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
