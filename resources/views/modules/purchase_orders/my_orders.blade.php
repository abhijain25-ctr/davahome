@extends('layouts.app')

@section('title', 'My Outlet Purchase Orders - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Purchase Orders', 'url' => route('outlet-po.index')],
        ['label' => 'My Orders']
    ]" />

    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-extrabold m-0 text-dark">
                <i class="bi bi-journal-text text-success me-2"></i> MY PURCHASE ORDERS HISTORY
            </h4>
            <p class="text-muted small mb-0">Track status of requisitions submitted to Central Admin</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('outlet-po.index') }}" class="btn btn-success fw-bold px-3" style="background-color: #16833B !important;">
                <i class="bi bi-plus-circle me-1"></i> New Purchase Order
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card dh-card shadow-sm p-3 mb-3">
        <form method="GET" action="{{ route('outlet-po.my-orders') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by Order # (e.g. PO-2026-00001)..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="All">All Statuses</option>
                    <option value="DRAFT" {{ request('status') === 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                    <option value="SENT" {{ request('status') === 'SENT' ? 'selected' : '' }}>SENT</option>
                    <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                    <option value="DISPATCHED" {{ request('status') === 'DISPATCHED' ? 'selected' : '' }}>DISPATCHED</option>
                    <option value="COMPLETED" {{ request('status') === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                    <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary fw-bold px-3">Filter</button>
                <a href="{{ route('outlet-po.my-orders') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>

    <!-- ORDERS TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 5%;">#</th>
                        <th>ORDER NO.</th>
                        <th>CREATED DATE</th>
                        <th>TOTAL ITEMS</th>
                        <th>TOTAL QTY</th>
                        <th class="text-end">EST. AMOUNT (₹)</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end" style="width: 15%;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $index => $order)
                        <tr>
                            <td class="text-center font-monospace">{{ $orders->firstItem() + $index }}</td>
                            <td>
                                <strong class="text-dark font-monospace fs-6">{{ $order->order_number }}</strong>
                            </td>
                            <td>{{ $order->created_at->format('d-m-Y h:i A') }}</td>
                            <td class="fw-bold">{{ $order->total_items }} Items</td>
                            <td class="fw-bold font-monospace">{{ $order->total_qty }} Units</td>
                            <td class="text-end font-monospace fw-bold">₹ {{ number_format($order->total_discount_amount, 2) }}</td>
                            <td class="text-center">
                                @if($order->status === 'DRAFT')
                                    <span class="badge bg-secondary px-3 py-1">DRAFT</span>
                                @elseif($order->status === 'SENT')
                                    <span class="badge bg-warning text-dark px-3 py-1"><i class="bi bi-clock me-1"></i> SENT TO ADMIN</span>
                                @elseif($order->status === 'APPROVED')
                                    <span class="badge bg-info text-dark px-3 py-1"><i class="bi bi-check-circle me-1"></i> APPROVED</span>
                                @elseif($order->status === 'DISPATCHED')
                                    <span class="badge bg-primary px-3 py-1"><i class="bi bi-truck me-1"></i> DISPATCHED</span>
                                @elseif($order->status === 'COMPLETED')
                                    <span class="badge bg-success px-3 py-1"><i class="bi bi-check-all me-1"></i> COMPLETED</span>
                                @elseif($order->status === 'REJECTED')
                                    <span class="badge bg-danger px-3 py-1"><i class="bi bi-x-circle me-1"></i> REJECTED</span>
                                @else
                                    <span class="badge bg-dark px-3 py-1">{{ $order->status }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    @if($order->status === 'DRAFT')
                                        <a href="{{ route('outlet-po.index', ['draft_id' => $order->id]) }}" class="btn btn-sm btn-warning text-dark fw-bold px-2" title="Reopen & Edit Draft">
                                            <i class="bi bi-pencil-square me-1"></i> Edit Draft
                                        </a>
                                    @endif
                                    <a href="{{ route('outlet-po.show', $order->id) }}" class="btn btn-sm btn-outline-primary fw-bold" title="View Document">
                                        <i class="bi bi-eye me-1"></i> View
                                    </a>
                                    <a href="{{ route('outlet-po.print', $order->id) }}" class="btn btn-sm btn-outline-secondary" target="_blank" title="Print Requisition">
                                        <i class="bi bi-printer me-1"></i> Print
                                    </a>
                                    <a href="{{ route('outlet-po.export', $order->id) }}" class="btn btn-sm btn-outline-success" title="Export Excel">
                                        <i class="bi bi-file-earmark-excel me-1"></i> CSV
                                    </a>
                                    @if($order->status === 'DISPATCHED')
                                        <form method="POST" action="{{ route('outlet-po.receive', $order->id) }}" class="d-inline" onsubmit="return confirm('Confirm receipt of dispatched stock for {{ $order->order_number }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success fw-bold">
                                                <i class="bi bi-box-seam me-1"></i> Receive Stock
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No purchase orders found for this outlet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            {{ $orders->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
