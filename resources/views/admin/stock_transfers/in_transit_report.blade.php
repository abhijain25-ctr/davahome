@extends('layouts.app')

@section('title', 'In-Transit Stock Report')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ route('admin.stock-transfers.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Transfers</a>
            <h3 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>In-Transit Stock Report</h3>
            <p class="text-muted small mb-0">Active Dispatches Currently In-Transit Between Outlets</p>
        </div>
    </div>

    <!-- Active In-Transit Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-3">Transfer #</th>
                            <th>Source Location</th>
                            <th>Destination Outlet</th>
                            <th>Status</th>
                            <th>Product & Batch Breakdown</th>
                            <th class="text-center">Dispatched Qty</th>
                            <th class="text-center text-success">Received Qty</th>
                            <th class="text-center text-danger">Pending In-Transit</th>
                            <th>Dispatched At</th>
                            <th>Ageing (Days)</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($inTransitTransfers as $transfer)
                        @php
                            $daysInTransit = $transfer->dispatched_at ? (int) $transfer->dispatched_at->diffInDays(now()) : 0;
                        @endphp
                        <tr>
                            <td class="ps-3 fw-bold text-primary">
                                <a href="{{ route('admin.stock-transfers.show', $transfer->id) }}" class="text-decoration-none">
                                    {{ $transfer->transfer_number }}
                                </a>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $transfer->source_outlet_name }}</span></td>
                            <td><span class="badge bg-light text-dark border">{{ $transfer->destination_outlet_name }}</span></td>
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
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="text-center fw-bold">{{ $transfer->total_dispatched_qty }}</td>
                            <td class="text-center fw-bold text-success">{{ $transfer->total_received_qty }}</td>
                            <td class="text-center fw-bold text-danger">
                                <span class="badge bg-warning text-dark fs-6">{{ $transfer->in_transit_qty }} Units</span>
                            </td>
                            <td class="small text-muted">
                                {{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y H:i') : 'N/A' }}
                            </td>
                            <td class="fw-bold text-center">
                                @if($daysInTransit > 3)
                                    <span class="badge bg-danger">{{ $daysInTransit }} days (OVERDUE)</span>
                                @else
                                    <span class="badge bg-secondary">{{ $daysInTransit }} days</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.stock-transfers.show', $transfer->id) }}" class="btn btn-sm btn-primary fw-bold">
                                    Confirm Receipt
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">No active stock transfers currently in-transit. All transfers received cleanly.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
