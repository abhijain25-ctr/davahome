@extends('layouts.app')

@section('title', 'Home Delivery Center — DavaHome ERP')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-truck text-emerald-600 me-2"></i>Home Delivery Center</h4>
            <p class="text-muted small mb-0">Manage customer delivery fulfillment, rider assignments & COD settlements</p>
        </div>
        <div class="d-flex gap-2">
            @if(Auth::user()->isAdmin() || Auth::user()->isPharmacist() || Auth::user()->isStoreIncharge())
                <a href="{{ route('deliveries.riders') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-badge me-1"></i>Riders Master</a>
                <a href="{{ route('deliveries.reports') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i>Delivery Reports</a>
            @endif
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Pending Dispatch</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['pending']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Assigned to Rider</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['assigned']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Out for Delivery</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ number_format($metrics['out_for_delivery']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-uppercase text-muted fw-semibold small" style="font-size:0.75rem;">Delivered Today</div>
                    <div class="h3 fw-bold text-success mb-0">{{ number_format($metrics['delivered_today']) }}</div>
                    <div class="small text-muted">COD Pending: ₹{{ number_format($metrics['cod_pending'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('deliveries.index') }}" class="row g-2 align-items-center">
                @if(Auth::user()->isAdmin())
                <div class="col-md-3">
                    <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Chain Outlets</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ $selectedOutletId == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->store_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-2">
                    <select name="fulfillment_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="PICKUP" {{ request('fulfillment_type') == 'PICKUP' ? 'selected' : '' }}>In-Store Pickup</option>
                        <option value="HOME_DELIVERY" {{ request('fulfillment_type') == 'HOME_DELIVERY' ? 'selected' : '' }}>Home Delivery</option>
                        <option value="SCHEDULED" {{ request('fulfillment_type') == 'SCHEDULED' ? 'selected' : '' }}>Scheduled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="READY_FOR_PICKUP" {{ request('status') == 'READY_FOR_PICKUP' ? 'selected' : '' }}>READY FOR PICKUP</option>
                        <option value="SCHEDULED" {{ request('status') == 'SCHEDULED' ? 'selected' : '' }}>SCHEDULED</option>
                        <option value="PENDING" {{ request('status') == 'PENDING' ? 'selected' : '' }}>PENDING</option>
                        <option value="ASSIGNED" {{ request('status') == 'ASSIGNED' ? 'selected' : '' }}>ASSIGNED</option>
                        <option value="OUT_FOR_DELIVERY" {{ request('status') == 'OUT_FOR_DELIVERY' ? 'selected' : '' }}>OUT FOR DELIVERY</option>
                        <option value="DELIVERED" {{ request('status') == 'DELIVERED' ? 'selected' : '' }}>DELIVERED</option>
                        <option value="FAILED" {{ request('status') == 'FAILED' ? 'selected' : '' }}>FAILED</option>
                        <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="rider_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Riders</option>
                        @foreach($riders as $r)
                            <option value="{{ $r->id }}" {{ request('rider_id') == $r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="search" class="form-select-sm form-control" placeholder="Search Order #, Bill #, Customer..." value="{{ request('search') }}">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-secondary w-100"><i class="bi bi-filter"></i></button>
                    <a href="{{ route('deliveries.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th class="ps-3">Order / Type</th>
                            <th>Outlet</th>
                            <th>Customer & Address</th>
                            <th>Amount & Payment</th>
                            <th>Assigned Rider</th>
                            <th>Status</th>
                            <th>Created / Scheduled</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $order)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">
                                <div>{{ $order->order_number }}</div>
                                <div class="mt-1">
                                    <span class="badge {{ $order->fulfillment_badge }} border extra-small">{{ str_replace('_', ' ', $order->fulfillment_type) }}</span>
                                </div>
                                <div class="small text-muted mt-0.5">Bill: #{{ $order->bill->bill_no ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $order->outlet->store_name ?? 'Outlet' }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $order->customer->name ?? 'Customer' }}</div>
                                <div class="small text-muted" style="max-width:280px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $order->formatted_address }}">
                                    <i class="bi bi-geo-alt text-danger me-1"></i>{{ $order->formatted_address }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-success">₹{{ number_format($order->total_amount, 2) }}</div>
                                @if($order->delivery_charge > 0)
                                    <div class="extra-small text-muted">+ Delivery: ₹{{ number_format($order->delivery_charge, 2) }}</div>
                                @endif
                                @if($order->payment_status === 'PAID')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">PAID ({{ $order->payment_mode ?: 'ONLINE' }})</span>
                                @elseif($order->payment_status === 'COD')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">COD COLLECT</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">{{ $order->payment_status }}</span>
                                @endif
                            </td>
                            <td>
                                @if($order->fulfillment_type === 'PICKUP')
                                    <span class="text-muted fst-italic">In-Store Pickup</span>
                                @elseif($order->rider)
                                    <div class="fw-semibold text-dark"><i class="bi bi-person-fill text-primary me-1"></i>{{ $order->rider->name }}</div>
                                    <div class="small text-muted">{{ $order->rider->phone }}</div>
                                @else
                                    <span class="text-muted fst-italic">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $order->status_badge }} px-2 py-1 border">{{ str_replace('_', ' ', $order->status) }}</span>
                                @if($order->status === 'FAILED' && $order->failure_reason)
                                    <div class="small text-danger" style="font-size:0.75rem;">Reason: {{ $order->failure_reason }}</div>
                                @endif
                            </td>
                            <td class="small text-muted">
                                <div>{{ $order->created_at->format('d M H:i') }}</div>
                                @if($order->scheduled_date)
                                    <div class="fw-bold text-purple-700 extra-small">Sched: {{ $order->scheduled_date->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($order->fulfillment_type === 'PICKUP' && $order->status === 'READY_FOR_PICKUP')
                                    <form method="POST" action="{{ route('deliveries.pickup-collected', $order->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success px-2 py-0 fw-bold" onclick="return confirm('Mark this pickup order as collected by customer?')">
                                            <i class="bi bi-check-circle me-1"></i>Collected
                                        </button>
                                    </form>
                                @elseif($order->fulfillment_type !== 'PICKUP')
                                    <button type="button" class="btn btn-sm btn-outline-primary px-2 py-0 me-1" onclick="openAssignModal({{ $order->id }}, '{{ $order->order_number }}', '{{ $order->rider_id }}')">
                                        <i class="bi bi-person-plus me-1"></i>Assign
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0" onclick="openStatusModal({{ $order->id }}, '{{ $order->order_number }}', '{{ $order->status }}')">
                                    <i class="bi bi-pencil me-1"></i>Status
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-truck display-6 d-block text-muted opacity-50 mb-2"></i>
                                No delivery orders found matching the filter criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">
                {{ $deliveries->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Assign Rider Modal -->
<div class="modal fade" id="assignRiderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="assignRiderForm" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="assignModalTitle">Assign Rider</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Active Rider</label>
                        <select name="rider_id" id="assignRiderSelect" class="form-select" required>
                            <option value="">-- Choose Rider --</option>
                            @foreach($riders as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->employee_code }}) — {{ $r->phone }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reassignment Reason (If Reassigning)</label>
                        <input type="text" name="reassignment_reason" class="form-control" placeholder="Optional notes for reassignment...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Confirm Assignment</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="updateStatusForm" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="statusModalTitle">Update Delivery Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Status</label>
                        <select name="status" id="updateStatusSelect" class="form-select" onchange="toggleFailureReasonField(this.value)" required>
                            <option value="PENDING">PENDING</option>
                            <option value="CONFIRMED">CONFIRMED</option>
                            <option value="READY_FOR_DISPATCH">READY FOR DISPATCH</option>
                            <option value="ASSIGNED">ASSIGNED</option>
                            <option value="OUT_FOR_DELIVERY">OUT FOR DELIVERY</option>
                            <option value="DELIVERED">DELIVERED</option>
                            <option value="FAILED">FAILED</option>
                            <option value="CANCELLED">CANCELLED</option>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="failureReasonGroup">
                        <label class="form-label fw-semibold text-danger">Failure Reason</label>
                        <select name="failure_reason" class="form-select">
                            <option value="Customer unavailable">Customer unavailable</option>
                            <option value="Wrong address">Wrong address</option>
                            <option value="Customer cancelled">Customer cancelled</option>
                            <option value="Phone unreachable">Phone unreachable</option>
                            <option value="Payment issue">Payment issue</option>
                            <option value="Rider issue">Rider issue</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Audit Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Status</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openAssignModal(orderId, orderNum, currentRiderId) {
    document.getElementById('assignModalTitle').innerText = 'Assign Rider for ' + orderNum;
    document.getElementById('assignRiderForm').action = '/deliveries/' + orderId + '/assign';
    if(currentRiderId) {
        document.getElementById('assignRiderSelect').value = currentRiderId;
    }
    var modal = new bootstrap.Modal(document.getElementById('assignRiderModal'));
    modal.show();
}

function openStatusModal(orderId, orderNum, currentStatus) {
    document.getElementById('statusModalTitle').innerText = 'Update Status for ' + orderNum;
    document.getElementById('updateStatusForm').action = '/deliveries/' + orderId + '/status';
    document.getElementById('updateStatusSelect').value = currentStatus;
    toggleFailureReasonField(currentStatus);
    var modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
}

function toggleFailureReasonField(val) {
    var group = document.getElementById('failureReasonGroup');
    if(val === 'FAILED') {
        group.classList.remove('d-none');
    } else {
        group.classList.add('d-none');
    }
}
</script>
@endsection
