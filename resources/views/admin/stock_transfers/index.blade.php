@extends('layouts.app')

@section('title', 'Stock Transfers & In-Transit Ledger')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0 text-dark"><i class="bi bi-truck me-2 text-primary"></i>Stock Transfers & In-Transit Ledger</h3>
            <p class="text-muted small mb-0">Controlled Inter-Outlet Inventory Movement & In-Transit Audit Ledger</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.stock-transfers.in-transit-report') }}" class="btn btn-outline-primary btn-sm fw-bold">
                <i class="bi bi-clock-history me-1"></i>In-Transit Report
            </a>
            <a href="{{ route('admin.stock-transfers.create') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="bi bi-plus-lg me-1"></i>New Inter-Outlet Transfer
            </a>
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white p-3 rounded-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 me-3">
                        <i class="bi bi-box-seam fs-3"></i>
                    </div>
                    <div>
                        <span class="small text-uppercase opacity-75 fw-bold">Active In-Transit</span>
                        <h2 class="fw-bold mb-0">{{ $inTransitCount }}</h2>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white p-3 rounded-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 me-3">
                        <i class="bi bi-check-circle fs-3"></i>
                    </div>
                    <div>
                        <span class="small text-uppercase opacity-75 fw-bold">Fully Received</span>
                        <h2 class="fw-bold mb-0">{{ $receivedCount }}</h2>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-dark text-white p-3 rounded-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 me-3">
                        <i class="bi bi-journal-text fs-3"></i>
                    </div>
                    <div>
                        <span class="small text-uppercase opacity-75 fw-bold">Total Transfers</span>
                        <h2 class="fw-bold mb-0">{{ $totalCount }}</h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card border-0 shadow-sm mb-4 rounded-3">
        <div class="card-body p-3">
            <form action="{{ route('admin.stock-transfers.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="DRAFT" {{ request('status') == 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                        <option value="APPROVED" {{ request('status') == 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                        <option value="DISPATCHED" {{ request('status') == 'DISPATCHED' ? 'selected' : '' }}>DISPATCHED</option>
                        <option value="IN_TRANSIT" {{ request('status') == 'IN_TRANSIT' ? 'selected' : '' }}>IN_TRANSIT</option>
                        <option value="PARTIAL_RECEIPT" {{ request('status') == 'PARTIAL_RECEIPT' ? 'selected' : '' }}>PARTIAL RECEIPT</option>
                        <option value="RECEIVED" {{ request('status') == 'RECEIVED' ? 'selected' : '' }}>RECEIVED</option>
                        <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Source Outlet</label>
                    <select name="source_outlet_id" class="form-select form-select-sm">
                        <option value="">All Sources</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ request('source_outlet_id') == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->store_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Destination Outlet</label>
                    <select name="destination_outlet_id" class="form-select form-select-sm">
                        <option value="">All Destinations</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ request('destination_outlet_id') == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->store_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold w-100"><i class="bi bi-filter me-1"></i>Filter</button>
                    <a href="{{ route('admin.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i>Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Transfers Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-3">Transfer #</th>
                            <th>Source</th>
                            <th>Destination</th>
                            <th>Status</th>
                            <th class="text-center">Dispatched</th>
                            <th class="text-center">Received</th>
                            <th class="text-center">In-Transit / Pending</th>
                            <th>Dispatched At</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $transfer)
                        <tr>
                            <td class="ps-3 fw-bold text-primary">
                                <a href="{{ route('admin.stock-transfers.show', $transfer->id) }}" class="text-decoration-none">
                                    {{ $transfer->transfer_number }}
                                </a>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $transfer->source_outlet_name }}</span></td>
                            <td><span class="badge bg-light text-dark border">{{ $transfer->destination_outlet_name }}</span></td>
                            <td>
                                @if($transfer->status == 'RECEIVED')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>RECEIVED</span>
                                @elseif($transfer->status == 'PARTIAL_RECEIPT')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-pie-chart me-1"></i>PARTIAL RECEIPT</span>
                                @elseif(in_array($transfer->status, ['DISPATCHED', 'IN_TRANSIT']))
                                    <span class="badge bg-info text-dark"><i class="bi bi-truck me-1"></i>IN TRANSIT</span>
                                @elseif($transfer->status == 'APPROVED')
                                    <span class="badge bg-primary"><i class="bi bi-hand-thumbs-up me-1"></i>APPROVED</span>
                                @elseif($transfer->status == 'CANCELLED')
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>CANCELLED</span>
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-pencil me-1"></i>{{ $transfer->status }}</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold">{{ $transfer->total_dispatched_qty }}</td>
                            <td class="text-center fw-bold text-success">{{ $transfer->total_received_qty }}</td>
                            <td class="text-center fw-bold text-danger">
                                @if($transfer->in_transit_qty > 0)
                                    <span class="badge bg-warning text-dark">{{ $transfer->in_transit_qty }} Units</span>
                                @else
                                    <span class="text-muted">0</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                {{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y H:i') : 'Not Dispatched' }}
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.stock-transfers.show', $transfer->id) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                    View Details
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No stock transfers found matching criteria.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                {{ $transfers->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
