@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 text-primary font-weight-bold"><i class="fas fa-warehouse mr-2"></i>Central Procurement & Supplier PO Consolidation</h4>
            <small class="text-muted">Consolidate outlet indents, detect stock shortfalls, and issue supplier-wise POs</small>
        </div>
        <div>
            <form action="{{ route('admin.central_procurement.create') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success font-weight-bold">
                    <i class="fas fa-layer-group mr-1"></i> Generate Consolidated Procurement Run
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="row">
        <!-- Unfulfilled Outlet Demand Summary -->
        <div class="col-md-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-light font-weight-bold text-dark">
                    <i class="fas fa-shopping-cart text-warning mr-1"></i> Open Outlet Indents / Demand Summary
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Product SKU</th>
                                    <th class="text-center">Total Indent Qty</th>
                                    <th class="text-center">Central WH Stock</th>
                                    <th class="text-center">Shortfall</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pendingIndents as $indent)
                                    @php
                                        $shortfall = max(0, $indent['total_requested_qty'] - $indent['central_available_stock']);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold">{{ $indent['product_name'] }}</div>
                                            <small class="text-muted">SKU: {{ $indent['product_code'] ?? 'N/A' }}</small>
                                        </td>
                                        <td class="text-center"><span class="badge badge-info">{{ number_format($indent['total_requested_qty']) }}</span></td>
                                        <td class="text-center"><span class="badge badge-secondary">{{ number_format($indent['central_available_stock']) }}</span></td>
                                        <td class="text-center">
                                            @if($shortfall > 0)
                                                <span class="badge badge-danger font-weight-bold">{{ number_format($shortfall) }}</span>
                                            @else
                                                <span class="badge badge-success">Fulfilled</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i> No open outlet indents requiring central procurement.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Procurement Runs History -->
        <div class="col-md-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light font-weight-bold text-dark">
                    <i class="fas fa-file-invoice text-primary mr-1"></i> Consolidated Procurement Runs
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Run Number</th>
                                    <th class="text-center">SKUs</th>
                                    <th class="text-center">Total Shortfall</th>
                                    <th class="text-right">Est. Value</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($runs as $run)
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold text-primary">{{ $run->run_number }}</div>
                                            <small class="text-muted">{{ $run->created_at->format('d M Y, h:i A') }}</small>
                                        </td>
                                        <td class="text-center"><span class="badge badge-light border">{{ $run->total_skus }}</span></td>
                                        <td class="text-center"><span class="badge badge-warning font-weight-bold">{{ number_format($run->total_shortfall_qty) }}</span></td>
                                        <td class="text-right font-weight-bold">₹{{ number_format($run->total_estimated_amount, 2) }}</td>
                                        <td class="text-center">
                                            @if($run->status === 'APPROVED')
                                                <span class="badge badge-success">APPROVED</span>
                                            @elseif($run->status === 'DRAFT_PO')
                                                <span class="badge badge-secondary">DRAFT PO</span>
                                            @else
                                                <span class="badge badge-info">{{ $run->status }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.central_procurement.show', $run->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye mr-1"></i> View / Review
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fas fa-clipboard-list fa-2x mb-2 d-block"></i> No procurement runs created yet. Click "Generate Consolidated Procurement Run" above.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
