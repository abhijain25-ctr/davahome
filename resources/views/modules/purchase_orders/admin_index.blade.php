@extends('layouts.admin')

@section('title', 'Admin Outlet Purchase Orders Directory - DAVAHOME')

@section('content')
<div class="container-fluid p-0">

    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-building-gear text-primary me-2"></i> OUTLET REQUISITIONS DIRECTORY (ADMIN)
                </h4>
                <p class="text-muted small mb-0">Manage, Approve & Fulfill Outlet Stock Requisitions</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary fs-6 px-3 py-2">
                <i class="bi bi-bell-fill me-1"></i> {{ $orders->where('status', 'SENT')->count() }} Pending Submissions
            </span>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card dh-card shadow-sm p-3 mb-3">
        <form method="GET" action="{{ route('outlet-po.admin-index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by Order #, Outlet, or Pharmacist Name..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="All">All Requisition Statuses</option>
                    <option value="SENT" {{ request('status') === 'SENT' ? 'selected' : '' }}>SENT (Pending Approval)</option>
                    <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                    <option value="DISPATCHED" {{ request('status') === 'DISPATCHED' ? 'selected' : '' }}>DISPATCHED</option>
                    <option value="COMPLETED" {{ request('status') === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                    <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary fw-bold px-3">Filter Orders</button>
                <a href="{{ route('outlet-po.admin-index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- ORDERS TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 4%;">#</th>
                        <th>ORDER NO.</th>
                        <th>DATE</th>
                        <th>OUTLET</th>
                        <th>STATE</th>
                        <th>GSTIN</th>
                        <th class="text-center">TOTAL ITEMS</th>
                        <th class="text-center">TOTAL QTY</th>
                        <th>REQUESTED BY</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end" style="width: 18%;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $index => $order)
                        <tr class="{{ $order->status === 'SENT' ? 'table-warning' : '' }}">
                            <td class="text-center font-monospace">{{ $orders->firstItem() + $index }}</td>
                            <td>
                                <strong class="text-dark font-monospace fs-6">{{ $order->order_number }}</strong>
                            </td>
                            <td>{{ $order->created_at->format('d-m-Y h:i A') }}</td>
                            <td>
                                <strong class="text-primary">{{ $order->outlet_name_snapshot }}</strong>
                                <small class="text-muted d-block font-monospace extra-small">{{ $order->outlet_code_snapshot }}</small>
                            </td>
                            <td>{{ $order->outlet_state_snapshot }}</td>
                            <td><span class="font-monospace extra-small">{{ $order->outlet_gstin_snapshot }}</span></td>
                            <td class="text-center fw-bold">{{ $order->total_items }}</td>
                            <td class="text-center fw-bold font-monospace">{{ $order->total_qty }}</td>
                            <td>{{ $order->created_by_name }}</td>
                            <td class="text-center">
                                @if($order->status === 'SENT')
                                    <span class="badge bg-warning text-dark px-3 py-1"><i class="bi bi-bell-fill me-1"></i> SENT</span>
                                @elseif($order->status === 'APPROVED')
                                    <span class="badge bg-info text-dark px-3 py-1"><i class="bi bi-check-circle me-1"></i> APPROVED</span>
                                @elseif($order->status === 'DISPATCHED')
                                    <span class="badge bg-primary px-3 py-1"><i class="bi bi-truck me-1"></i> DISPATCHED</span>
                                @elseif($order->status === 'COMPLETED')
                                    <span class="badge bg-success px-3 py-1"><i class="bi bi-check-all me-1"></i> COMPLETED</span>
                                @elseif($order->status === 'REJECTED')
                                    <span class="badge bg-danger px-3 py-1"><i class="bi bi-x-circle me-1"></i> REJECTED</span>
                                @else
                                    <span class="badge bg-secondary px-3 py-1">{{ $order->status }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('outlet-po.show', $order->id) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                        <i class="bi bi-eye me-1"></i> View
                                    </a>
                                    @if($order->status === 'SENT')
                                        <form method="POST" action="{{ route('outlet-po.approve', $order->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success fw-bold">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('outlet-po.reject', $order->id) }}" class="d-inline" onsubmit="return confirm('Reject this purchase order?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">Reject</button>
                                        </form>
                                    @elseif($order->status === 'APPROVED')
                                        <form method="POST" action="{{ route('outlet-po.fulfill', $order->id) }}" class="d-inline" onsubmit="return confirm('Fulfill order and dispatch stock from Central Warehouse?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary fw-bold">
                                                <i class="bi bi-box-arrow-right me-1"></i> Fulfill Transfer
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                No outlet purchase orders found.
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
