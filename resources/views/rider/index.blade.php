@extends('layouts.app')

@section('title', 'Rider Workspace — DavaHome')

@section('content')
<div class="container-fluid px-3 py-3" style="max-width:600px; margin:0 auto;">
    <!-- Rider Header Banner -->
    <div class="card border-0 bg-emerald-700 text-white shadow-sm mb-3">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-bicycle me-2"></i>{{ $rider ? $rider->name : 'Delivery Rider' }}</h5>
                    <div class="small opacity-75">Outlet: {{ $rider->outlet->store_name ?? 'DavaHome Store' }}</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-light text-dark px-2 py-1"><i class="bi bi-check-circle-fill text-success me-1"></i>Active</span>
                </div>
            </div>
            <div class="d-flex justify-content-between mt-3 pt-2 border-top border-white-20 small">
                <div>Active Deliveries: <strong class="fs-6">{{ $pendingCount }}</strong></div>
                <div>Completed Today: <strong class="fs-6 text-emerald-200">{{ $completedTodayCount }}</strong></div>
            </div>
        </div>
    </div>

    @if(isset($error))
    <div class="alert alert-danger shadow-sm">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}
    </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="d-flex gap-2 mb-3">
        <a href="{{ route('rider.deliveries') }}" class="btn btn-sm flex-fill {{ !request('tab') ? 'btn-primary fw-bold' : 'btn-outline-secondary' }}">
            Active Assigned ({{ $pendingCount }})
        </a>
        <a href="{{ route('rider.deliveries', ['tab' => 'completed']) }}" class="btn btn-sm flex-fill {{ request('tab') == 'completed' ? 'btn-primary fw-bold' : 'btn-outline-secondary' }}">
            Completed Today ({{ $completedTodayCount }})
        </a>
    </div>

    <!-- Deliveries Cards List -->
    @forelse($deliveries as $order)
    <div class="card border-0 shadow-sm mb-3 border-start border-4 {{ $order->status === 'OUT_FOR_DELIVERY' ? 'border-primary' : 'border-warning' }}">
        <div class="card-body p-3">
            <!-- Order Header -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold fs-6 text-dark">{{ $order->order_number }}</span>
                <span class="badge {{ $order->status_badge }} px-2 py-1">{{ str_replace('_', ' ', $order->status) }}</span>
            </div>

            <!-- Customer Details -->
            <div class="mb-2">
                <div class="fw-bold text-dark fs-6"><i class="bi bi-person me-1 text-primary"></i>{{ $order->customer->name ?? 'Customer' }}</div>
                <div class="text-secondary small fw-semibold">
                    <i class="bi bi-telephone-fill me-1 text-success"></i><a href="tel:{{ $order->customer->phone ?? '' }}" class="text-decoration-none">{{ $order->customer->phone ?? 'N/A' }}</a>
                </div>
            </div>

            <!-- Address Snapshot -->
            <div class="bg-light rounded p-2 mb-3 text-dark small">
                <div class="fw-semibold text-muted mb-1"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Delivery Address:</div>
                <div class="fw-normal">{{ $order->formatted_address }}</div>
            </div>

            <!-- Payment Details -->
            <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-warning-subtle rounded border border-warning-subtle">
                <div>
                    <span class="small text-muted d-block" style="font-size:0.75rem;">COLLECT AMOUNT</span>
                    <span class="fw-bold fs-5 text-dark">₹{{ number_format($order->total_amount, 2) }}</span>
                </div>
                <div class="text-end">
                    @if($order->payment_status === 'PAID')
                        <span class="badge bg-success text-white px-2 py-1"><i class="bi bi-check-all me-1"></i>ALREADY PAID</span>
                    @elseif($order->payment_status === 'COD')
                        <span class="badge bg-warning text-dark px-2 py-1 fw-bold"><i class="bi bi-cash-stack me-1"></i>COD PAYMENT</span>
                    @else
                        <span class="badge bg-secondary text-white px-2 py-1">{{ $order->payment_status }}</span>
                    @endif
                </div>
            </div>

            <!-- Large Touch Action Controls -->
            @if($order->status === 'ASSIGNED' || $order->status === 'READY_FOR_DISPATCH' || $order->status === 'CONFIRMED')
                <form method="POST" action="{{ route('rider.deliveries.start', $order->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm py-2">
                        <i class="bi bi-play-circle-fill me-2"></i>START DELIVERY (OUT FOR DELIVERY)
                    </button>
                </form>
            @elseif($order->status === 'OUT_FOR_DELIVERY')
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-success btn-lg flex-fill fw-bold shadow-sm py-2" onclick="openRiderCompleteModal({{ $order->id }}, '{{ $order->order_number }}', {{ $order->total_amount }}, '{{ $order->payment_status }}')">
                        <i class="bi bi-check-circle-fill me-1"></i>MARK DELIVERED
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-lg flex-fill fw-bold py-2" onclick="openRiderFailModal({{ $order->id }}, '{{ $order->order_number }}')">
                        <i class="bi bi-x-circle-fill me-1"></i>FAILED
                    </button>
                </div>
            @endif
        </div>
    </div>
    @empty
    <div class="card border-0 shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-box2-heart display-4 text-muted opacity-50 mb-3 d-block"></i>
            <h6 class="fw-bold text-dark">No Deliveries Found</h6>
            <p class="text-muted small">You currently have no active assigned delivery orders.</p>
        </div>
    </div>
    @endforelse
</div>

<!-- Rider Complete / COD Modal -->
<div class="modal fade" id="riderCompleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="riderCompleteForm" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold" id="riderCompleteTitle">Complete Delivery</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="codFields">
                        <div class="alert alert-warning mb-3">
                            <i class="bi bi-cash-coin me-1"></i><strong>COD Collection Required:</strong> Please collect exact bill amount from customer before completing.
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Amount Collected (₹)</label>
                            <input type="number" step="0.01" name="amount_collected" id="riderAmountCollected" class="form-control form-control-lg fw-bold text-success" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Mode Received</label>
                            <select name="payment_mode" class="form-select form-select-lg">
                                <option value="CASH">CASH</option>
                                <option value="UPI">UPI / QR CODE</option>
                                <option value="CARD">CARD MACHINE</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Delivery Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Handed over to customer / relative...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">Confirm Delivered</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Rider Fail Modal -->
<div class="modal fade" id="riderFailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="riderFailForm" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="riderFailTitle">Report Delivery Failure</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-danger">Select Failure Reason</label>
                        <select name="failure_reason" class="form-select form-select-lg" required>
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
                        <label class="form-label fw-semibold">Additional Details</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Describe why delivery could not be completed..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold">Submit Failure</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openRiderCompleteModal(orderId, orderNum, amount, paymentStatus) {
    document.getElementById('riderCompleteTitle').innerText = 'Complete ' + orderNum;
    document.getElementById('riderCompleteForm').action = '/rider/deliveries/' + orderId + '/delivered';
    document.getElementById('riderAmountCollected').value = amount;
    var codDiv = document.getElementById('codFields');
    if(paymentStatus === 'PAID') {
        codDiv.classList.add('d-none');
    } else {
        codDiv.classList.remove('d-none');
    }
    var modal = new bootstrap.Modal(document.getElementById('riderCompleteModal'));
    modal.show();
}

function openRiderFailModal(orderId, orderNum) {
    document.getElementById('riderFailTitle').innerText = 'Report Failure for ' + orderNum;
    document.getElementById('riderFailForm').action = '/rider/deliveries/' + orderId + '/failed';
    var modal = new bootstrap.Modal(document.getElementById('riderFailModal'));
    modal.show();
}
</script>
@endsection
