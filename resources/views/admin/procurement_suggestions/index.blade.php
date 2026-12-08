@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <!-- Workspace Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 text-primary font-weight-bold">
                <i class="fas fa-robot mr-2"></i>Automated Purchase Order Suggestions
            </h4>
            <small class="text-muted">Auto-generated procurement requirements based on reorder levels, reserved stock, and outlet demand</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.central_procurement.index') }}" class="btn btn-outline-secondary font-weight-bold mr-2">
                <i class="fas fa-warehouse mr-1"></i> Central Procurement
            </a>
            <form action="{{ route('admin.procurement_suggestions.generate') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary font-weight-bold">
                    <i class="fas fa-sync-alt mr-1"></i> Run Reorder Scan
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

    <!-- Summary Stats Cards -->
    <div class="row mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-3">
                    <div class="text-muted small font-weight-bold uppercase">Pending Suggestions</div>
                    <div class="h3 font-weight-bold text-primary mb-0">{{ number_format($totalPending) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-3">
                    <div class="text-muted small font-weight-bold uppercase">Mapping Required</div>
                    <div class="h3 font-weight-bold text-warning mb-0">{{ number_format($mappingRequiredCount) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-3">
                    <div class="text-muted small font-weight-bold uppercase">Total Suggested Qty</div>
                    <div class="h3 font-weight-bold text-info mb-0">{{ number_format($totalSuggestedQty) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-3">
                    <div class="text-muted small font-weight-bold uppercase">Dismissed (Audit Log)</div>
                    <div class="h3 font-weight-bold text-secondary mb-0">{{ number_format($dismissedCount) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('admin.procurement_suggestions.index') }}" class="row align-items-center">
                <div class="col-md-3 my-1">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Product / SKU..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 my-1">
                    <select name="supplier_id" class="form-control form-control-sm">
                        <option value="">All Suppliers</option>
                        @foreach($activeSuppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 my-1">
                    <select name="priority" class="form-control form-control-sm">
                        <option value="">All Priorities</option>
                        <option value="CRITICAL" {{ request('priority') == 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                        <option value="HIGH" {{ request('priority') == 'HIGH' ? 'selected' : '' }}>HIGH</option>
                        <option value="MEDIUM" {{ request('priority') == 'MEDIUM' ? 'selected' : '' }}>MEDIUM</option>
                        <option value="LOW" {{ request('priority') == 'LOW' ? 'selected' : '' }}>LOW</option>
                    </select>
                </div>
                <div class="col-md-2 my-1">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">Pending Suggestions</option>
                        <option value="SUGGESTED" {{ request('status') == 'SUGGESTED' ? 'selected' : '' }}>SUGGESTED</option>
                        <option value="MAPPING_REQUIRED" {{ request('status') == 'MAPPING_REQUIRED' ? 'selected' : '' }}>MAPPING REQUIRED</option>
                        <option value="ALREADY_IN_PO" {{ request('status') == 'ALREADY_IN_PO' ? 'selected' : '' }}>ALREADY IN PO</option>
                        <option value="DRAFT_CREATED" {{ request('status') == 'DRAFT_CREATED' ? 'selected' : '' }}>DRAFT PO CREATED</option>
                        <option value="DISMISSED" {{ request('status') == 'DISMISSED' ? 'selected' : '' }}>DISMISSED</option>
                    </select>
                </div>
                <div class="col-md-3 my-1 d-flex align-items-center gap-2">
                    <button type="submit" class="btn btn-sm btn-dark mr-2"><i class="fas fa-filter mr-1"></i> Filter</button>
                    <a href="{{ route('admin.procurement_suggestions.index') }}" class="btn btn-sm btn-outline-secondary mr-2">Reset</a>
                    <div class="form-check form-check-inline mb-0 ml-2">
                        <input type="checkbox" name="show_all" value="1" class="form-check-input" id="showAllCheck" {{ request('show_all') ? 'checked' : '' }} onchange="this.form.submit()">
                        <label class="form-check-label small" for="showAllCheck">Show All</label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Suggestions Table Form -->
    <form action="{{ route('admin.procurement_suggestions.create_draft_pos') }}" method="POST" id="draftPoForm">
        @csrf
        <div class="card shadow-sm border-0">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <span class="font-weight-bold text-dark"><i class="fas fa-list text-primary mr-1"></i> Purchase Order Suggestions</span>
                <button type="submit" class="btn btn-sm btn-success font-weight-bold" onclick="return confirm('Generate Draft POs for selected suggestions?')">
                    <i class="fas fa-file-invoice-dollar mr-1"></i> CREATE DRAFT PO FOR SELECTED
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th width="40" class="text-center">
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Product / SKU</th>
                                <th>Supplier</th>
                                <th class="text-center">Current Stock</th>
                                <th class="text-center">Reserved</th>
                                <th class="text-center">Available</th>
                                <th class="text-center">Min / Target</th>
                                <th class="text-center">Suggested Qty</th>
                                <th class="text-center">Priority</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($suggestions as $sugg)
                                <tr>
                                    <td class="text-center">
                                        @if(in_array($sugg->status, ['SUGGESTED', 'ALREADY IN DRAFT PO']) && $sugg->supplier_id)
                                            <input type="checkbox" name="suggestion_ids[]" value="{{ $sugg->id }}" class="sugg-checkbox">
                                        @else
                                            <input type="checkbox" disabled title="Supplier mapping required or inactive status">
                                        @endif
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $sugg->product ? $sugg->product->name : 'N/A' }}</div>
                                        <small class="text-muted">SKU: {{ $sugg->sku ?: ($sugg->product->product_code ?? 'N/A') }}</small>
                                    </td>
                                    <td>
                                        @if($sugg->supplier)
                                            <span class="font-weight-bold text-primary"><i class="fas fa-truck mr-1"></i>{{ $sugg->supplier->name }}</span>
                                        @else
                                            <span class="badge badge-warning"><i class="fas fa-exclamation-triangle mr-1"></i>MAPPING REQUIRED</span>
                                            <button type="button" class="btn btn-xs btn-outline-primary ml-1" data-toggle="modal" data-target="#assignModal{{ $sugg->id }}">
                                                Assign
                                            </button>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="badge badge-secondary">{{ number_format($sugg->current_stock) }}</span></td>
                                    <td class="text-center"><span class="badge badge-light border">{{ number_format($sugg->reserved_stock) }}</span></td>
                                    <td class="text-center">
                                        @if($sugg->available_stock <= 0)
                                            <span class="badge badge-danger font-weight-bold">0</span>
                                        @else
                                            <span class="badge badge-info">{{ number_format($sugg->available_stock) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <small class="text-muted">{{ $sugg->min_stock_level }} / {{ $sugg->target_stock_level }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-success font-weight-bold h6 mb-0">{{ number_format($sugg->suggested_qty) }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($sugg->priority === 'CRITICAL')
                                            <span class="badge badge-danger">CRITICAL</span>
                                        @elseif($sugg->priority === 'HIGH')
                                            <span class="badge badge-warning text-dark">HIGH</span>
                                        @elseif($sugg->priority === 'MEDIUM')
                                            <span class="badge badge-info">MEDIUM</span>
                                        @else
                                            <span class="badge badge-secondary">LOW</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($sugg->status === 'SUGGESTED')
                                            <span class="badge badge-primary">SUGGESTED</span>
                                        @elseif($sugg->status === 'MAPPING REQUIRED')
                                            <span class="badge badge-warning">MAPPING REQUIRED</span>
                                        @elseif($sugg->status === 'ALREADY IN DRAFT PO')
                                            <span class="badge badge-info">ALREADY IN DRAFT PO</span>
                                        @elseif($sugg->status === 'DRAFT PO CREATED')
                                            <span class="badge badge-success">DRAFT PO CREATED</span>
                                        @elseif($sugg->status === 'DISMISSED')
                                            <span class="badge badge-secondary">DISMISSED</span>
                                        @else
                                            <span class="badge badge-dark">{{ $sugg->status }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            @if(!empty($sugg->outlet_demand_breakdown))
                                                <button type="button" class="btn btn-outline-info" data-toggle="modal" data-target="#demandModal{{ $sugg->id }}" title="View Source Outlet Demand">
                                                    <i class="fas fa-store mr-1"></i> Demand
                                                </button>
                                            @endif

                                            @if($sugg->status !== 'DISMISSED' && $sugg->status !== 'DRAFT PO CREATED')
                                                <button type="button" class="btn btn-outline-danger" data-toggle="modal" data-target="#dismissModal{{ $sugg->id }}" title="Ignore / Dismiss Suggestion">
                                                    <i class="fas fa-times"></i> Dismiss
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Assign Supplier Modal -->
                                <div class="modal fade" id="assignModal{{ $sugg->id }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                        <div class="modal-content">
                                            <form action="{{ route('admin.procurement_suggestions.assign_supplier', $sugg->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title font-weight-bold">Assign Supplier for {{ $sugg->product ? $sugg->product->name : '' }}</h5>
                                                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="form-group">
                                                        <label class="font-weight-bold">Select Active Supplier</label>
                                                        <select name="supplier_id" class="form-control" required>
                                                            <option value="">-- Choose Supplier --</option>
                                                            @foreach($activeSuppliers as $sup)
                                                                <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->company_name }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Save Supplier Mapping</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Outlet Demand Breakdown Modal -->
                                @if(!empty($sugg->outlet_demand_breakdown))
                                    <div class="modal fade" id="demandModal{{ $sugg->id }}" tabindex="-1" role="dialog">
                                        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title font-weight-bold text-dark">
                                                        <i class="fas fa-store text-info mr-1"></i> Source Outlet Demand Contribution: {{ $sugg->product ? $sugg->product->name : '' }}
                                                    </h5>
                                                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                                </div>
                                                <div class="modal-body p-0">
                                                    <table class="table table-striped mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Outlet</th>
                                                                <th>PO / Indent #</th>
                                                                <th class="text-right">Requested Qty</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($sugg->outlet_demand_breakdown as $item)
                                                                <tr>
                                                                    <td>{{ $item['outlet_name'] ?? ('Outlet #' . ($item['outlet_id'] ?? '')) }}</td>
                                                                    <td><span class="badge badge-light border">{{ $item['po_number'] ?? 'N/A' }}</span></td>
                                                                    <td class="text-right font-weight-bold">{{ number_format($item['requested_qty'] ?? 0) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <!-- Dismiss Suggestion Modal -->
                                <div class="modal fade" id="dismissModal{{ $sugg->id }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                        <div class="modal-content">
                                            <form action="{{ route('admin.procurement_suggestions.dismiss', $sugg->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title font-weight-bold text-danger">
                                                        <i class="fas fa-times-circle mr-1"></i> Dismiss Suggestion #{{ $sugg->suggestion_number }}
                                                    </h5>
                                                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-muted small">Dismissing this suggestion will remove it from active procurement queues while preserving full audit history.</p>
                                                    <div class="form-group">
                                                        <label class="font-weight-bold">Dismissal Reason <span class="text-danger">*</span></label>
                                                        <textarea name="reason" class="form-control" rows="3" required placeholder="Enter explicit reason for ignoring this reorder suggestion..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger font-weight-bold">Confirm Dismissal</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="fas fa-check-circle fa-3x text-success mb-2 d-block"></i>
                                        No pending purchase order suggestions found. Click "Run Reorder Scan" to check stock levels.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($suggestions->hasPages())
                <div class="card-footer bg-light py-2">
                    {{ $suggestions->links() }}
                </div>
            @endif
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('selectAll');
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                const checkboxes = document.querySelectorAll('.sugg-checkbox');
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
            });
        }
    });
</script>
@endsection
