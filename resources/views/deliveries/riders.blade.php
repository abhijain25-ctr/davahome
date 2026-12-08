@extends('layouts.app')

@section('title', 'Delivery Riders Management — DavaHome ERP')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-person-badge text-emerald-600 me-2"></i>Rider Management Master</h4>
            <p class="text-muted small mb-0">Manage delivery personnel, assignments & operational status per outlet</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('deliveries.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Delivery Center</a>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addRiderModal">
                <i class="bi bi-person-plus-fill me-1"></i>Add New Rider
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th class="ps-3">Rider Name & Code</th>
                            <th>Outlet</th>
                            <th>Contact Phone</th>
                            <th>Linked User Account</th>
                            <th>Status</th>
                            <th>Total Deliveries</th>
                            <th>Completed / Failed</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riders as $rider)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">
                                <div><i class="bi bi-person-fill text-primary me-1"></i>{{ $rider->name }}</div>
                                <div class="small text-muted">Code: {{ $rider->employee_code }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $rider->outlet->store_name ?? 'Outlet' }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><i class="bi bi-telephone text-success me-1"></i>{{ $rider->phone }}</div>
                            </td>
                            <td>
                                @if($rider->user)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle"><i class="bi bi-shield-check me-1"></i>{{ $rider->user->username }} (Rider)</span>
                                @else
                                    <span class="text-muted small">No Login Account</span>
                                @endif
                            </td>
                            <td>
                                @if($rider->status === 'ACTIVE')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">ACTIVE</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">INACTIVE</span>
                                @endif
                            </td>
                            <td class="fw-bold text-dark">
                                {{ number_format($rider->total_deliveries) }}
                            </td>
                            <td>
                                <span class="text-success fw-bold">{{ number_format($rider->completed_deliveries) }}</span> /
                                <span class="text-danger fw-bold">{{ number_format($rider->failed_deliveries) }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <form method="POST" action="{{ route('deliveries.riders.toggle', $rider->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $rider->status === 'ACTIVE' ? 'btn-outline-danger' : 'btn-outline-success' }} px-2 py-0">
                                        {{ $rider->status === 'ACTIVE' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No riders registered yet. Click <strong>Add New Rider</strong> to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Rider Modal -->
<div class="modal fade" id="addRiderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('deliveries.riders.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Register New Delivery Rider</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if(Auth::user()->isAdmin())
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Assign Outlet</label>
                        <select name="outlet_id" class="form-select" required>
                            @foreach($outlets as $outlet)
                                <option value="{{ $outlet->id }}">{{ $outlet->store_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Rider Full Name</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Ramesh Kumar">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mobile Number</label>
                        <input type="text" name="phone" class="form-control" required placeholder="10-digit mobile number">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Employee / Rider Code</label>
                        <input type="text" name="employee_code" class="form-control" required value="RDR-{{ rand(100, 999) }}">
                    </div>
                    <div class="mb-3 form-check ms-1">
                        <input type="checkbox" name="create_user_account" value="1" id="createUserCheck" class="form-check-input" onchange="toggleUserAccountFields(this.checked)">
                        <label class="form-check-label fw-semibold" for="createUserCheck">Create Login Account for Rider Workspace</label>
                    </div>

                    <div id="userAccountFields" class="d-none border rounded p-3 bg-light mb-3">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control form-control-sm" placeholder="e.g. ramesh_rider">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="rider@davahome.in">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Login Password</label>
                            <input type="password" name="password" class="form-control form-control-sm" placeholder="Minimum 6 characters">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm">Save Rider</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function toggleUserAccountFields(checked) {
    var div = document.getElementById('userAccountFields');
    if(checked) {
        div.classList.remove('d-none');
    } else {
        div.classList.add('d-none');
    }
}
</script>
@endsection
