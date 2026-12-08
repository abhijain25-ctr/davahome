@extends('layouts.app')

@section('title', 'Online Orders Management Workspace — DAVAHOME')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-cart-check text-emerald-600 me-2"></i>Online Customer Orders Workspace</h4>
            <p class="text-muted small mb-0">Pharmacist Prescription Review, Order Verification & POS Bill Generation</p>
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Pharmacist Rx Review</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['review_required']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Pending Confirmation</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['pending_dispatch']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Ready For Pickup</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['pickup_ready']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Completed Today</div>
                    <div class="h3 fw-bold text-success mb-0">{{ number_format($metrics['completed_today']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-center">
                @if(Auth::user()->isAdmin())
                <div class="col-md-3">
                    <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Fulfillment Outlets</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ $selectedOutletId == $outlet->id ? 'selected' : '' }}>{{ $outlet->store_name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="PHARMACIST_REVIEW" {{ request('status') == 'PHARMACIST_REVIEW' ? 'selected' : '' }}>Rx Review Required</option>
                        <option value="ORDER_PLACED" {{ request('status') == 'ORDER_PLACED' ? 'selected' : '' }}>Order Placed</option>
                        <option value="ORDER_CONFIRMED" {{ request('status') == 'ORDER_CONFIRMED' ? 'selected' : '' }}>Order Confirmed</option>
                        <option value="DELIVERED" {{ request('status') == 'DELIVERED' ? 'selected' : '' }}>Delivered</option>
                        <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="fulfillment_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Fulfillment</option>
                        <option value="PICKUP" {{ request('fulfillment_type') == 'PICKUP' ? 'selected' : '' }}>Store Pickup</option>
                        <option value="HOME_DELIVERY" {{ request('fulfillment_type') == 'HOME_DELIVERY' ? 'selected' : '' }}>Home Delivery</option>
                        <option value="SCHEDULED" {{ request('fulfillment_type') == 'SCHEDULED' ? 'selected' : '' }}>Scheduled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Order #, Customer..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-secondary w-100"><i class="bi bi-filter"></i> Filter</button>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Data Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th class="ps-3">Order #</th>
                            <th>Outlet</th>
                            <th>Customer & Recipient</th>
                            <th>Fulfillment & Items</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-dark">
                                {{ $order->order_number }}
                                @if($order->bill)
                                    <div class="extra-small text-success"><i class="bi bi-receipt me-1"></i>POS: {{ $order->bill->bill_no }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $order->outlet->store_name ?? 'Outlet' }}</span></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $order->customer->name ?? 'Customer' }}</div>
                                <div class="small text-muted">{{ $order->customer->phone ?? '' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border me-1">{{ str_replace('_', ' ', $order->fulfillment_type) }}</span>
                                <span class="small text-secondary">({{ $order->items->count() }} items)</span>
                            </td>
                            <td class="fw-bold text-emerald-700">₹{{ number_format($order->total_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $order->status_badge }} border px-2 py-1">{{ str_replace('_', ' ', $order->status) }}</span>
                            </td>
                            <td class="small text-muted">{{ $order->created_at->format('d M H:i') }}</td>
                            <td class="text-end pe-3">
                                @if(!$order->bill_id && !in_array($order->status, ['CANCELLED', 'REJECTED']))
                                    <form method="POST" action="{{ route('admin.orders.approve', $order->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success px-2 py-0 fw-bold" onclick="return confirm('Confirm order and generate POS Bill?')">
                                            <i class="bi bi-check-circle me-1"></i>Approve & Bill
                                        </button>
                                    </form>
                                @endif
                                @if(!in_array($order->status, ['CANCELLED', 'REJECTED', 'DELIVERED']))
                                    <button type="button" class="btn btn-sm btn-outline-danger px-2 py-0 ms-1" onclick="openCancelModal({{ $order->id }}, '{{ $order->order_number }}')">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-cart-x display-6 d-block opacity-50 mb-2"></i>
                                No online orders found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="cancelOrderForm" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="cancelModalTitle">Cancel Online Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Cancellation / Rejection Reason</label>
                        <input type="text" name="reason" class="form-control" placeholder="e.g. Invalid prescription, item unavailable..." required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-bold">Confirm Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openCancelModal(id, orderNum) {
    document.getElementById('cancelModalTitle').innerText = 'Cancel Order ' + orderNum;
    document.getElementById('cancelOrderForm').action = '/admin/orders/' + id + '/cancel';
    var modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
    modal.show();
}
</script>
@endsection
