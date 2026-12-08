@extends('layouts.admin')

@section('title', 'Returns Management - DAVAHOME Admin')

@push('styles')
<style>
    .dh-return-card-loss {
        transition: all 0.25s ease-in-out;
        background-color: #ffffff;
        border: 1px solid #fcd34d;
    }
    .dh-return-card-loss:hover {
        background-color: #78350f !important;
        color: #ffffff !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(120, 53, 15, 0.3) !important;
    }
    .dh-return-card-loss:hover .card-title,
    .dh-return-card-loss:hover .card-sub,
    .dh-return-card-loss:hover .card-icon {
        color: #ffffff !important;
        background-color: rgba(255, 255, 255, 0.15) !important;
    }

    .dh-return-card-supplier {
        transition: all 0.25s ease-in-out;
        background-color: #ffffff;
        border: 1px solid #a7f3d0;
    }
    .dh-return-card-supplier:hover {
        background-color: #0f172a !important;
        color: #ffffff !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.3) !important;
    }
    .dh-return-card-supplier:hover .card-title,
    .dh-return-card-supplier:hover .card-sub,
    .dh-return-card-supplier:hover .card-icon {
        color: #ffffff !important;
        background-color: rgba(255, 255, 255, 0.15) !important;
    }
    @media print {
        .no-print, .pagination, form { display: none !important; }
        .card, .shadow-sm { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2 no-print">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Returns']
        ]" />
    </div>

    <!-- PAGE HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn no-print" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-dark m-0">🔄 RETURNS MANAGEMENT</h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle extra-small fw-bold px-2 py-1">INVENTORY & AUDIT</span>
                </div>
                <small class="text-muted">Stock loss, expiry, damage and supplier return management workspace</small>
            </div>
        </div>

        <!-- ACTION BUTTONS FOR TWO RETURN FLOWS -->
        <div class="d-flex align-items-center gap-2 flex-wrap no-print">
            <a href="{{ route('admin.returns.stock-loss.create') }}" class="btn btn-sm btn-amber fw-bold shadow-sm d-flex align-items-center gap-1.5" style="background-color: #d97706; border-color: #d97706; color: #ffffff;">
                <i class="bi bi-exclamation-diamond-fill fs-6"></i>
                <span>+ STOCK LOSS / WRITE-OFF</span>
            </a>
            <a href="{{ route('admin.returns.supplier-return.create') }}" class="btn btn-sm btn-success fw-bold shadow-sm d-flex align-items-center gap-1.5" style="background-color: #16833B !important; border-color: #16833B !important; color: #ffffff;">
                <i class="bi bi-truck fs-6"></i>
                <span>+ SUPPLIER RETURN</span>
            </a>
            <a href="{{ route('admin.returns.export', request()->all()) }}" class="btn btn-sm btn-outline-secondary fw-bold" title="Export CSV">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT CSV
            </a>
        </div>
    </div>

    <!-- TOP KPI SUMMARY CARDS -->
    <div class="row g-3 mb-3">
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">TOTAL RETURNS</span>
                    <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-journal-text fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-dark">
                    {{ number_format($totalReturnsCount) }}
                </h3>
                <div class="extra-small text-muted">Total recorded return transactions</div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">APPROVED STOCK LOSS</span>
                    <div class="rounded-circle p-2 bg-amber bg-opacity-10 text-amber" style="color: #d97706;">
                        <i class="bi bi-trash3 fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1" style="color: #d97706;">
                    ₹{{ number_format($totalStockLossVal, 2) }}
                </h3>
                <div class="extra-small text-muted">Internal expiry & damage write-off</div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">APPROVED SUPPLIER RETURNS</span>
                    <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                        <i class="bi bi-arrow-return-left fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-success">
                    ₹{{ number_format($totalSupplierReturnVal, 2) }}
                </h3>
                <div class="extra-small text-muted">Total distributor return & credit value</div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">PENDING APPROVALS</span>
                    <div class="rounded-circle p-2 bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-clock-history fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-warning">
                    {{ number_format($pendingApprovalsCount) }}
                </h3>
                <div class="extra-small text-muted">Awaiting Admin stock & tax approval</div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 no-print">
        <form action="{{ route('admin.returns.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">Return No.</label>
                <input type="text" name="return_no" class="form-control form-control-sm font-monospace fw-bold" placeholder="RET-..." value="{{ request('return_no') }}">
            </div>

            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">Return Type</label>
                <select name="return_type" class="form-select form-select-sm fw-bold">
                    <option value="">[ All Return Types ]</option>
                    <option value="STOCK_LOSS" {{ request('return_type') === 'STOCK_LOSS' ? 'selected' : '' }}>Stock Loss / Write-Off</option>
                    <option value="SUPPLIER_RETURN" {{ request('return_type') === 'SUPPLIER_RETURN' ? 'selected' : '' }}>Supplier / Distributor Return</option>
                </select>
            </div>

            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">Outlet / Store</label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold">
                    <option value="all" {{ request('outlet_id') === 'all' || !request('outlet_id') ? 'selected' : '' }}>[ All Outlets ]</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ request('outlet_id') == $o->id ? 'selected' : '' }}>
                            {{ $o->store_name }} ({{ $o->store_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">Supplier</label>
                <select name="supplier_id" class="form-select form-select-sm fw-bold">
                    <option value="all" {{ request('supplier_id') === 'all' || !request('supplier_id') ? 'selected' : '' }}>[ All Suppliers ]</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm fw-bold">
                    <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>[ All Statuses ]</option>
                    <option value="PENDING_APPROVAL" {{ request('status') === 'PENDING_APPROVAL' ? 'selected' : '' }}>PENDING APPROVAL</option>
                    <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                    <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success fw-bold flex-fill" style="background-color: #16833B !important;">
                    <i class="bi bi-funnel-fill me-1"></i> FILTER
                </button>
                <a href="{{ route('admin.returns.index') }}" class="btn btn-sm btn-secondary font-monospace fw-bold" title="Reset Filters">
                    RESET
                </a>
            </div>
        </form>
    </div>

    <!-- RETURNS HISTORY TABLE -->
    <div class="card border rounded-3 shadow-sm bg-white overflow-hidden mb-3">
        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-table text-primary me-2"></i> RECORDED RETURNS HISTORY & AUDIT LOG
            </h6>
            <span class="badge bg-light text-dark border font-monospace fw-bold px-2 py-1">
                Showing {{ $returns->firstItem() ?? 0 }} - {{ $returns->lastItem() ?? 0 }} of {{ $returns->total() }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="bg-light text-uppercase fw-bold border-bottom">
                    <tr>
                        <th style="width: 140px;">RETURN NO.</th>
                        <th style="width: 140px;">TYPE</th>
                        <th style="width: 100px;">DATE</th>
                        <th>OUTLET</th>
                        <th>SUPPLIER / REASON</th>
                        <th class="text-center" style="width: 70px;">ITEMS</th>
                        <th class="text-end" style="width: 110px;">TAXABLE (₹)</th>
                        <th class="text-end" style="width: 110px;">TOTAL (₹)</th>
                        <th class="text-center" style="width: 130px;">STATUS</th>
                        <th>SUBMITTED BY</th>
                        <th class="text-center" style="width: 90px;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $r)
                        <tr>
                            <td>
                                <a href="{{ route('admin.returns.show', $r->id) }}" class="font-monospace fw-bold text-decoration-none text-primary fs-7">
                                    {{ $r->return_no }}
                                </a>
                            </td>
                            <td>
                                @if($r->return_type === 'STOCK_LOSS')
                                    <span class="badge bg-amber bg-opacity-10 text-amber border border-warning px-2 py-1 fw-bold" style="color: #b45309; background-color: #fef3c7;">
                                        <i class="bi bi-exclamation-diamond me-1"></i> STOCK LOSS
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold">
                                        <i class="bi bi-truck me-1"></i> SUPPLIER RETURN
                                    </span>
                                @endif
                            </td>
                            <td class="font-monospace text-muted">
                                {{ $r->return_date ? $r->return_date->format('d-m-Y') : '' }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark">{{ $r->outlet->store_name ?? 'N/A' }}</span>
                                <div class="extra-small text-muted font-monospace">{{ $r->outlet->store_code ?? '' }}</div>
                            </td>
                            <td>
                                @if($r->return_type === 'SUPPLIER_RETURN')
                                    <strong class="text-dark">{{ $r->supplier->name ?? 'N/A' }}</strong>
                                    <div class="extra-small text-muted">{{ $r->reason }}</div>
                                @else
                                    <span class="fw-semibold text-danger">{{ $r->reason }}</span>
                                @endif
                            </td>
                            <td class="text-center font-monospace fw-bold">
                                {{ $r->items->count() }}
                            </td>
                            <td class="text-end font-monospace">
                                ₹{{ number_format($r->taxable_amount, 2) }}
                            </td>
                            <td class="text-end font-monospace fw-bold text-dark fs-7">
                                ₹{{ number_format($r->total_amount, 2) }}
                            </td>
                            <td class="text-center">
                                @if($r->status === 'APPROVED')
                                    <span class="badge bg-success text-white px-2 py-1 fw-bold fs-7">✓ APPROVED</span>
                                @elseif($r->status === 'PENDING_APPROVAL')
                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold fs-7">⌛ PENDING</span>
                                @elseif($r->status === 'REJECTED')
                                    <span class="badge bg-danger text-white px-2 py-1 fw-bold fs-7">❌ REJECTED</span>
                                @else
                                    <span class="badge bg-secondary text-white px-2 py-1 fw-bold fs-7">{{ $r->status }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $r->employee_name ?: ($r->submitter->name ?? 'Admin') }}</div>
                                <div class="extra-small text-muted font-monospace">{{ $r->employee_code ?: 'EMP-ADMIN' }}</div>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.returns.show', $r->id) }}" class="btn btn-xs btn-outline-primary fw-bold" title="View details & approval">
                                    <i class="bi bi-eye me-1"></i> View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                <span class="fw-semibold">No return transactions recorded for the selected filter.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($returns->hasPages())
            <div class="card-footer bg-white py-2 no-print border-top">
                {{ $returns->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
