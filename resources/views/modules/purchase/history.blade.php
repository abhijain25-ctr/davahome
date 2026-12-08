@extends('layouts.admin')

@section('title', 'Supplier Purchase History Register - DAVAHOME')

@section('content')
<div class="container-fluid p-0">

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-clock-history text-primary me-2"></i> SUPPLIER PURCHASE HISTORY REGISTER
                </h4>
                <p class="text-muted small mb-0">Admin Procurement Audit & Stock Inward Ledger</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchase.create') }}" class="btn btn-success fw-bold btn-sm px-3" style="background-color: #16833B !important;">
                <i class="bi bi-plus-circle me-1"></i> New Purchase Entry
            </a>
            <a href="{{ route('purchase.reports.gst') }}" class="btn btn-outline-info btn-sm fw-bold px-3">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Purchase GST Reports
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card dh-card mb-3 shadow-sm p-3">
        <form action="{{ route('purchase.history') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label extra-small uppercase fw-bold text-muted mb-1">SEARCH PURCHASE / INVOICE</label>
                <input type="text" class="form-control form-control-sm fw-semibold" name="search" value="{{ $search }}" placeholder="PUR #, Supplier Inv # or Name...">
            </div>
            <div class="col-md-3">
                <label class="form-label extra-small uppercase fw-bold text-muted mb-1">DISTRIBUTOR / SUPPLIER</label>
                <select class="form-select form-select-sm fw-semibold" name="supplier_id">
                    <option value="">-- All Distributors --</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ $supplierId == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label extra-small uppercase fw-bold text-muted mb-1">FROM DATE</label>
                <input type="date" class="form-control form-control-sm" name="from_date" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label extra-small uppercase fw-bold text-muted mb-1">TO DATE</label>
                <input type="date" class="form-control form-control-sm" name="to_date" value="{{ $toDate }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
                <a href="{{ route('purchase.history') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- PURCHASES TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 4%;">#</th>
                        <th>PURCHASE NO.</th>
                        <th>DATE</th>
                        <th>SUPPLIER INV #</th>
                        <th>DISTRIBUTOR / SUPPLIER</th>
                        <th>GSTIN</th>
                        <th class="text-end">PRE-TAX (₹)</th>
                        <th class="text-end">GST (₹)</th>
                        <th class="text-end">NET AMOUNT (₹)</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end" style="width: 18%;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $index => $p)
                        <tr>
                            <td class="text-center font-monospace">{{ $purchases->firstItem() + $index }}</td>
                            <td>
                                <strong class="font-monospace text-dark fs-6">{{ $p->purchase_no }}</strong>
                            </td>
                            <td><span class="fw-semibold font-monospace">{{ date('d-m-Y', strtotime($p->invoice_date)) }}</span></td>
                            <td><span class="font-monospace text-primary fw-bold">{{ $p->invoice_no }}</span></td>
                            <td>
                                <strong class="text-dark d-block">{{ $p->supplier->name ?? 'N/A' }}</strong>
                                <small class="text-muted font-monospace extra-small">{{ $p->receiving_location ?? 'Central Warehouse' }}</small>
                            </td>
                            <td><span class="font-monospace extra-small">{{ $p->supplier->gst_number ?? 'URP' }}</span></td>
                            <td class="text-end font-monospace">₹ {{ number_format($p->pre_tax_amount ?? $p->total_amount, 2) }}</td>
                            <td class="text-end font-monospace text-info">₹ {{ number_format($p->gst_amount, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($p->net_amount, 2) }}</td>
                            <td class="text-center">
                                @if($p->status === 'POSTED')
                                    <span class="badge bg-success px-3 py-1"><i class="bi bi-check-all me-1"></i> POSTED</span>
                                @elseif($p->status === 'DRAFT')
                                    <span class="badge bg-warning text-dark px-3 py-1"><i class="bi bi-pencil me-1"></i> DRAFT</span>
                                @elseif($p->status === 'CANCELLED')
                                    <span class="badge bg-danger px-3 py-1"><i class="bi bi-x-circle me-1"></i> CANCELLED</span>
                                @else
                                    <span class="badge bg-secondary px-3 py-1">{{ $p->status }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('purchase.show', $p->id) }}" class="btn btn-sm btn-outline-primary fw-bold" title="View Document">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <a href="{{ route('purchase.print', $p->id) }}" class="btn btn-sm btn-outline-secondary" target="_blank" title="Print Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="{{ route('purchase.export', $p->id) }}" class="btn btn-sm btn-outline-success" title="Export CSV">
                                        <i class="bi bi-file-earmark-excel"></i>
                                    </a>
                                    @if($p->status === 'DRAFT')
                                        <form action="{{ route('purchase.post', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Post purchase invoice and update inventory stock?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success fw-bold">Post</button>
                                        </form>
                                        <form action="{{ route('purchase.cancel', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Cancel this draft purchase?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                No purchase invoices found matching filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($purchases->hasPages())
            <div class="card-footer bg-light p-2">
                {{ $purchases->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
