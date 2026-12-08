@extends('layouts.app')

@section('title', 'Accept Incoming Stock ' . $transfer->transfer_number)

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ route('outlet.incoming-stock.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Incoming Stock</a>
            <h3 class="fw-bold mb-0 text-dark">Accept Shipment: {{ $transfer->transfer_number }}</h3>
        </div>
    </div>

    <!-- Header Details -->
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Shipment Overview</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="small text-muted d-block">Source Warehouse / Outlet</span>
                            <span class="fw-bold text-dark fs-6">{{ $transfer->source_outlet_name }}</span>
                            <span class="small text-muted d-block">GSTIN: {{ $transfer->source_gstin ?: 'N/A' }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="small text-muted d-block">Destination Outlet</span>
                            <span class="fw-bold text-dark fs-6">{{ $transfer->destination_outlet_name }}</span>
                            <span class="small text-muted d-block">GSTIN: {{ $transfer->destination_gstin ?: 'N/A' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Transfer Tax Classification</span>
                            <span class="badge bg-light text-dark border fs-6">{{ $transfer->transfer_type }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Dispatch Date</span>
                            <span class="fw-semibold">{{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y H:i') : 'N/A' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Current Status</span>
                            <span class="badge bg-info text-dark fs-6">{{ $transfer->status }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-light">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">Pending In-Transit Summary</h6>
                    <ul class="list-group list-group-flush bg-transparent small">
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span>Dispatched Quantity:</span>
                            <span class="fw-bold">{{ $transfer->total_dispatched_qty }}</span>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span>Already Accepted:</span>
                            <span class="fw-bold text-success">{{ $transfer->total_received_qty }}</span>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span>Pending In-Transit:</span>
                            <span class="fw-bold text-danger">{{ $transfer->in_transit_qty }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Acceptance Form -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Confirm Physical Item Acceptance</h5>
        </div>
        <div class="card-body p-0">
            <form action="{{ route('outlet.incoming-stock.accept', $transfer->id) }}" method="POST">
                @csrf
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3">Product Name</th>
                                <th>Batch No</th>
                                <th>Expiry Date</th>
                                <th>MRP / PTR</th>
                                <th class="text-center">Dispatched Qty</th>
                                <th class="text-center text-success">Already Received</th>
                                <th class="text-center text-danger">Pending In-Transit</th>
                                <th class="text-center text-warning">Customer Hold</th>
                                <th class="text-center bg-success bg-opacity-10 text-success">Accept Qty Input</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transfer->items as $item)
                            <tr>
                                <td class="ps-3 fw-bold">{{ $item->product ? $item->product->name : 'Unknown Product' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $item->batch_no }}</span></td>
                                <td>{{ $item->expiry_date }}</td>
                                <td>
                                    @php $origB = $item->batch; @endphp
                                    <span class="small fw-semibold">₹{{ $origB ? $origB->mrp : 100 }} / ₹{{ $origB ? $origB->purchase_rate : 70 }}</span>
                                </td>
                                <td class="text-center fw-bold">{{ $item->transfer_qty }}</td>
                                <td class="text-center fw-bold text-success">{{ $item->received_qty }}</td>
                                <td class="text-center fw-bold text-danger">{{ $item->pending_qty }}</td>
                                <td class="text-center fw-bold text-warning">
                                    {{ $item->customer_hold_qty > 0 ? $item->customer_hold_qty . ' (' . $item->customer_name . ')' : '-' }}
                                </td>
                                <td class="text-center bg-success bg-opacity-10">
                                    <input type="hidden" name="items[{{ $loop->index }}][item_id]" value="{{ $item->id }}">
                                    <input type="number" 
                                           name="items[{{ $loop->index }}][received_qty]" 
                                           value="{{ $item->pending_qty }}" 
                                           min="0" 
                                           max="{{ $item->pending_qty }}" 
                                           class="form-control form-control-sm text-center fw-bold border-success mx-auto" 
                                           style="max-width: 100px;"
                                           {{ $item->pending_qty == 0 ? 'disabled' : '' }}>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light border-top d-flex justify-content-end">
                    <button type="submit" class="btn btn-success fw-bold px-4 py-2">
                        <i class="bi bi-check-lg me-1"></i>[ ACCEPT STOCK ]
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
