@extends('layouts.app')

@section('title', 'Incoming Stock & Acceptance')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0 text-dark"><i class="bi bi-box-arrow-in-down me-2 text-success"></i>Incoming Stock Acceptance</h3>
            <p class="text-muted small mb-0">Review & Accept Dispatched Warehouse Stock for Outlet POS Available Inventory</p>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-success text-white p-3 rounded-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 me-3">
                        <i class="bi bi-truck fs-3"></i>
                    </div>
                    <div>
                        <span class="small text-uppercase opacity-75 fw-bold">Incoming In-Transit Qty</span>
                        <h2 class="fw-bold mb-0">{{ $totalIncomingQty }} Units</h2>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-warning text-dark p-3 rounded-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-dark bg-opacity-10 p-3 me-3">
                        <i class="bi bi-bookmark-check fs-3"></i>
                    </div>
                    <div>
                        <span class="small text-uppercase opacity-75 fw-bold">Customer Held / Reserved</span>
                        <h2 class="fw-bold mb-0">{{ $totalCustomerHeldQty }} Units</h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Incoming Stock Transfers Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Expected Incoming Shipments</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-3">Transfer #</th>
                            <th>Source & GSTIN</th>
                            <th>Destination & GSTIN</th>
                            <th>Tax Type</th>
                            <th>Status</th>
                            <th>Expected Batches & Products</th>
                            <th class="text-center text-danger">Pending In-Transit</th>
                            <th class="text-center text-warning">Customer Hold</th>
                            <th>Dispatch Date</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomingTransfers as $transfer)
                        <tr>
                            <td class="ps-3 fw-bold text-primary">
                                <a href="{{ route('outlet.incoming-stock.show', $transfer->id) }}" class="text-decoration-none">
                                    {{ $transfer->transfer_number }}
                                </a>
                            </td>
                            <td>
                                <strong class="d-block text-dark">{{ $transfer->source_outlet_name }}</strong>
                                <span class="small text-muted">GST: {{ $transfer->source_gstin ?: 'N/A' }}</span>
                            </td>
                            <td>
                                <strong class="d-block text-dark">{{ $transfer->destination_outlet_name }}</strong>
                                <span class="small text-muted">GST: {{ $transfer->destination_gstin ?: 'N/A' }}</span>
                            </td>
                            <td>
                                @if($transfer->transfer_type == 'SAME_GST')
                                    <span class="badge bg-light text-dark border">SAME GST</span>
                                @else
                                    <span class="badge bg-purple text-white" style="background-color: #6f42c1;">DIFFERENT GST</span>
                                @endif
                            </td>
                            <td>
                                @if($transfer->status == 'PARTIAL_RECEIPT')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-pie-chart me-1"></i>PARTIAL RECEIPT</span>
                                @else
                                    <span class="badge bg-info text-dark"><i class="bi bi-truck me-1"></i>IN TRANSIT</span>
                                @endif
                            </td>
                            <td>
                                <ul class="list-unstyled mb-0 small">
                                    @foreach($transfer->items as $item)
                                        <li>
                                            <strong>{{ $item->product ? $item->product->name : 'Product' }}</strong>
                                            <span class="text-muted">({{ $item->batch_no }})</span>:
                                            <span class="text-danger fw-bold">{{ $item->pending_qty }} pending</span>
                                            @if($item->customer_hold_qty > 0)
                                                <span class="badge bg-warning text-dark ms-1">Hold: {{ $item->customer_hold_qty }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="text-center fw-bold text-danger fs-6">{{ $transfer->in_transit_qty }}</td>
                            <td class="text-center fw-bold text-warning">
                                @php
                                    $holdSum = $transfer->items->sum('customer_hold_qty');
                                @endphp
                                {{ $holdSum > 0 ? $holdSum : '-' }}
                            </td>
                            <td class="small text-muted">
                                {{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y H:i') : 'N/A' }}
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('outlet.incoming-stock.show', $transfer->id) }}" class="btn btn-sm btn-success fw-bold">
                                    <i class="bi bi-check-circle me-1"></i>ACCEPT STOCK
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No incoming stock shipments currently in-transit for this outlet. All dispatches accepted.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
