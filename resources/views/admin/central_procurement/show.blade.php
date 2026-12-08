@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ route('admin.central_procurement.index') }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="fas fa-arrow-left mr-1"></i> Back to Procurement Runs</a>
            <h4 class="mb-0 text-primary font-weight-bold">
                Procurement Run #{{ $run->run_number }}
                @if($run->status === 'APPROVED')
                    <span class="badge badge-success ml-2">APPROVED</span>
                @else
                    <span class="badge badge-secondary ml-2">{{ $run->status }}</span>
                @endif
            </h4>
            <small class="text-muted">Created: {{ $run->created_at->format('d M Y, h:i A') }} | SKUs: {{ $run->total_skus }} | Total Shortfall: {{ number_format($run->total_shortfall_qty) }} units</small>
        </div>
        <div>
            @if($run->status !== 'APPROVED')
                <button type="submit" form="approve-run-form" class="btn btn-success font-weight-bold">
                    <i class="fas fa-check-circle mr-1"></i> Approve & Generate Supplier POs
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <form id="approve-run-form" action="{{ route('admin.central_procurement.approve', $run->id) }}" method="POST">
        @csrf
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-light font-weight-bold">
                <i class="fas fa-tasks text-primary mr-1"></i> Consolidated Procurement Items & Supplier Mapping
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>Product / SKU</th>
                                <th class="text-center">Outlet Demand</th>
                                <th class="text-center">WH Allocated</th>
                                <th class="text-center">Shortfall</th>
                                <th style="width: 200px;">Assigned Supplier</th>
                                <th style="width: 120px;" class="text-center">Proposed PO Qty</th>
                                <th style="width: 120px;" class="text-right">Unit Price (₹)</th>
                                <th class="text-right">Line Total (₹)</th>
                                <th>Source Demand Breakdown</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($run->items as $idx => $item)
                                <tr @if($item->status === 'SUPPLIER_MAPPING_REQUIRED') class="table-warning" @endif>
                                    <td>
                                        <div class="font-weight-bold">{{ $item->product_name }}</div>
                                        @if($item->status === 'SUPPLIER_MAPPING_REQUIRED')
                                            <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Supplier Mapping Required</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ number_format($item->total_demand_qty) }}</td>
                                    <td class="text-center">{{ number_format($item->central_stock_allocated_qty) }}</td>
                                    <td class="text-center font-weight-bold text-danger">{{ number_format($item->shortfall_qty) }}</td>
                                    <td>
                                        <input type="hidden" name="items[{{ $idx }}][item_id]" value="{{ $item->id }}">
                                        @if($run->status === 'APPROVED')
                                            <span class="font-weight-bold text-dark">{{ $item->supplier ? $item->supplier->name : 'N/A' }}</span>
                                        @else
                                            <select name="items[{{ $idx }}][supplier_id]" class="form-control form-control-sm">
                                                <option value="">-- Select Supplier --</option>
                                                @foreach($activeSuppliers as $supp)
                                                    <option value="{{ $supp->id }}" @if($item->supplier_id == $supp->id) selected @endif>
                                                        {{ $supp->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($run->status === 'APPROVED')
                                            <span class="font-weight-bold">{{ number_format($item->proposed_qty) }}</span>
                                        @else
                                            <input type="number" name="items[{{ $idx }}][proposed_qty]" class="form-control form-control-sm text-center" value="{{ $item->proposed_qty }}" min="1">
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if($run->status === 'APPROVED')
                                            ₹{{ number_format($item->unit_price, 2) }}
                                        @else
                                            <input type="number" step="0.01" name="items[{{ $idx }}][unit_price]" class="form-control form-control-sm text-right" value="{{ $item->unit_price }}">
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">₹{{ number_format($item->total_amount, 2) }}</td>
                                    <td>
                                        <small class="d-block text-muted">
                                            @if(is_array($item->outlet_demand_breakdown))
                                                @foreach($item->outlet_demand_breakdown as $bd)
                                                    <span class="badge badge-light border mr-1">{{ $bd['outlet_name'] ?? 'Outlet' }}: {{ $bd['requested_qty'] ?? 0 }}</span>
                                                @endforeach
                                            @else
                                                Traceable Outlet Demand
                                            @endif
                                        </small>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="3" class="text-right">Totals:</td>
                                <td class="text-center text-danger">{{ number_format($run->total_shortfall_qty) }}</td>
                                <td colspan="3"></td>
                                <td class="text-right text-success">₹{{ number_format($run->total_estimated_amount, 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
