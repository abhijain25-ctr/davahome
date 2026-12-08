@extends('layouts.app')

@section('title', 'Transfer ' . $transfer->transfer_number)

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ route('admin.stock-transfers.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Transfers</a>
            <h3 class="fw-bold mb-0 text-dark">Transfer: {{ $transfer->transfer_number }}</h3>
        </div>
        <div class="d-flex gap-2">
            @if(in_array($transfer->status, ['DRAFT', 'APPROVED']))
                <form action="{{ route('admin.stock-transfers.dispatch', $transfer->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to dispatch this stock transfer? Stock will be decremented from source and moved to In-Transit.');">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">
                        <i class="bi bi-truck me-1"></i>Dispatch Stock to In-Transit
                    </button>
                </form>
                <form action="{{ route('admin.stock-transfers.cancel', $transfer->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this transfer?');">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold">
                        <i class="bi bi-x-circle me-1"></i>Cancel Transfer
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Details Card -->
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Transfer Overview</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="small text-muted d-block">Source Location</span>
                            <span class="fw-bold text-dark fs-6">{{ $transfer->source_outlet_name }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="small text-muted d-block">Destination Outlet</span>
                            <span class="fw-bold text-dark fs-6">{{ $transfer->destination_outlet_name }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Current Status</span>
                            @if($transfer->status == 'RECEIVED')
                                <span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i>RECEIVED</span>
                            @elseif($transfer->status == 'PARTIAL_RECEIPT')
                                <span class="badge bg-warning text-dark fs-6"><i class="bi bi-pie-chart me-1"></i>PARTIAL RECEIPT</span>
                            @elseif(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT']))
                                <span class="badge bg-info text-dark fs-6"><i class="bi bi-truck me-1"></i>IN TRANSIT</span>
                            @elseif($transfer->status == 'CANCELLED')
                                <span class="badge bg-danger fs-6"><i class="bi bi-x-circle me-1"></i>CANCELLED</span>
                            @else
                                <span class="badge bg-secondary fs-6">{{ $transfer->status }}</span>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Dispatched Date</span>
                            <span class="fw-semibold">{{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y H:i') : 'Not Dispatched' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Received Date</span>
                            <span class="fw-semibold">{{ $transfer->received_at ? $transfer->received_at->format('d M Y H:i') : 'Not Received' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-light">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">In-Transit Ledger Summary</h6>
                    <ul class="list-group list-group-flush bg-transparent small">
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span>Dispatched Quantity:</span>
                            <span class="fw-bold">{{ $transfer->total_dispatched_qty }}</span>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span>Received Quantity:</span>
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

    <!-- Item Breakdown & Receive Form -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Item Breakdown & Receipt Confirmation</h5>
        </div>
        <div class="card-body p-0">
            @if(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT', 'PARTIAL_RECEIPT']))
            <form action="{{ route('admin.stock-transfers.receive', $transfer->id) }}" method="POST">
                @csrf
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-3">Product Name</th>
                            <th>Batch No</th>
                            <th>Expiry Date</th>
                            <th class="text-center">Dispatched Qty</th>
                            <th class="text-center">Previously Received</th>
                            <th class="text-center">Pending Qty</th>
                            @if(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT', 'PARTIAL_RECEIPT']))
                                <th class="text-center bg-primary bg-opacity-10 text-primary">Receive Input Qty</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transfer->items as $item)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $item->product ? $item->product->name : 'Unknown Product' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $item->batch_no }}</span></td>
                            <td>{{ $item->expiry_date }}</td>
                            <td class="text-center fw-bold">{{ $item->transfer_qty }}</td>
                            <td class="text-center fw-bold text-success">{{ $item->received_qty }}</td>
                            <td class="text-center fw-bold text-danger">{{ $item->pending_qty }}</td>

                            @if(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT', 'PARTIAL_RECEIPT']))
                            <td class="text-center bg-primary bg-opacity-10">
                                <input type="hidden" name="items[{{ $loop->index }}][item_id]" value="{{ $item->id }}">
                                <input type="number" 
                                       name="items[{{ $loop->index }}][received_qty]" 
                                       value="{{ $item->pending_qty }}" 
                                       min="0" 
                                       max="{{ $item->pending_qty }}" 
                                       class="form-control form-control-sm text-center fw-bold border-primary mx-auto" 
                                       style="max-width: 100px;"
                                       {{ $item->pending_qty == 0 ? 'disabled' : '' }}>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT', 'PARTIAL_RECEIPT']))
                <div class="p-3 bg-light border-top d-flex justify-content-end">
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check-circle me-1"></i>Confirm Receipt of Stock
                    </button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
