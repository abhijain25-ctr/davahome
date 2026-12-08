@extends('layouts.app')

@section('title', 'My Saved Purchase Order Drafts - DAVAHOME')

@section('content')
<div class="container-fluid p-0">

    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-extrabold m-0 text-dark">
                <i class="bi bi-journal-bookmark text-warning me-2"></i> MY SAVED PURCHASE ORDER DRAFTS
            </h4>
            <p class="text-muted small mb-0">Saved requisition drafts for your assigned store outlet</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('outlet-po.index') }}" class="btn btn-success fw-bold px-3 shadow-sm" style="background-color: #16833B !important;">
                <i class="bi bi-plus-circle me-1"></i> New Purchase Order
            </a>
            <a href="{{ route('outlet-po.my-orders') }}" class="btn btn-outline-dark fw-bold px-3 shadow-sm">
                <i class="bi bi-journal-text me-1"></i> My Orders History
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card dh-card shadow-sm p-3 mb-3">
        <form method="GET" action="{{ route('outlet-po.my-drafts') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Draft # or Product Name..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary fw-bold px-3">Search</button>
                <a href="{{ route('outlet-po.my-drafts') }}" class="btn btn-outline-secondary ms-1">Clear</a>
            </div>
        </form>
    </div>

    <!-- DRAFTS TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 5%;">#</th>
                        <th>DRAFT NO.</th>
                        <th>CREATED DATE</th>
                        <th>LAST UPDATED</th>
                        <th>TOTAL ITEMS</th>
                        <th>TOTAL QTY</th>
                        <th class="text-end">EST. AMOUNT (₹)</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end" style="width: 18%;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($drafts as $index => $draft)
                        <tr>
                            <td class="text-center font-monospace">{{ $drafts->firstItem() + $index }}</td>
                            <td>
                                <strong class="text-dark font-monospace fs-6">{{ $draft->order_number }}</strong>
                            </td>
                            <td>{{ $draft->created_at->format('d-m-Y h:i A') }}</td>
                            <td>{{ $draft->updated_at->format('d-m-Y h:i A') }}</td>
                            <td class="fw-bold">{{ $draft->total_items }} Items</td>
                            <td class="fw-bold font-monospace">{{ $draft->total_qty }} Units</td>
                            <td class="text-end font-monospace fw-bold">₹ {{ number_format($draft->total_discount_amount, 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary px-3 py-1 font-monospace">DRAFT</span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('outlet-po.index', ['draft_id' => $draft->id]) }}" class="btn btn-sm btn-warning text-dark fw-bold px-3 shadow-sm" title="Open Draft in Editor">
                                        <i class="bi bi-pencil-square me-1"></i> OPEN
                                    </a>
                                    <form method="POST" action="{{ route('outlet-po.delete-draft', $draft->id) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete draft {{ $draft->order_number }}? This action cannot be undone.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold shadow-sm" title="Delete Draft">
                                            <i class="bi bi-trash me-1"></i> DELETE
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-journal-x fs-2 d-block text-secondary mb-2"></i>
                                No saved purchase order drafts found for your store.
                                <div class="mt-2">
                                    <a href="{{ route('outlet-po.index') }}" class="btn btn-sm btn-success fw-bold">
                                        <i class="bi bi-plus-circle me-1"></i> Create New Requisition
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top bg-light">
            {{ $drafts->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
