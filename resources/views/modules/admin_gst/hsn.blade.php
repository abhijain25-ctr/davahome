@extends('layouts.admin')

@section('title', 'HSN-Wise GST Report - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Reports & Logs', 'url' => '#'],
        ['label' => 'GST Reports', 'url' => route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate])],
        ['label' => 'HSN Wise GST']
    ]" />

    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0 font-monospace">HSN WISE GST SUMMARY</h5>
                <p class="text-muted extra-small mb-0">HSN code, product description, quantities & tax breakdown</p>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-admin-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> PRINT REPORT
        </button>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form method="GET" action="{{ route('admin.reports.gst.hsn') }}" class="row g-2 align-items-end">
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
                <a href="{{ route('admin.reports.gst.hsn') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold m-0 font-monospace text-uppercase">HSN Summary Lines ({{ $hsnList->total() }} Records)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="table-light font-monospace text-uppercase">
                    <tr>
                        <th>HSN Code</th>
                        <th>Product / Description</th>
                        <th class="text-center">Total Qty</th>
                        <th class="text-center">GST Rate</th>
                        <th class="text-end">Taxable Value</th>
                        <th class="text-end">CGST</th>
                        <th class="text-end">SGST</th>
                        <th class="text-end">IGST</th>
                        <th class="text-end">Total GST</th>
                        <th class="text-end">Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hsnList as $h)
                        <tr>
                            <td class="font-monospace fw-bold text-danger">{{ $h->hsn_code ?: 'N/A' }}</td>
                            <td class="fw-bold text-dark">{{ $h->product_name }}</td>
                            <td class="text-center font-monospace">{{ $h->total_qty }}</td>
                            <td class="text-center font-monospace"><span class="badge bg-light text-dark">{{ (float)$h->gst_rate }}%</span></td>
                            <td class="text-end fw-bold">₹{{ number_format($h->taxable_val, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($h->gst_val / 2, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($h->gst_val / 2, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹0.00</td>
                            <td class="text-end font-monospace fw-bold text-primary">₹{{ number_format($h->gst_val, 2) }}</td>
                            <td class="text-end fw-bold text-dark">₹{{ number_format($h->total_val, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No HSN GST data found for the selected outlet and date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($hsnList->hasPages())
            <div class="card-footer bg-white py-2">
                {{ $hsnList->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
