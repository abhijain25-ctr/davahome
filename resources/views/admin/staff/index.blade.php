@extends('layouts.admin')

@section('title', 'Staff Management - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <!-- PAGE HEADER -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold text-dark mb-0.5" style="letter-spacing: -0.3px;">STAFF MANAGEMENT</h4>
                    <p class="text-muted extra-small mb-0">
                        Employee Directory, Outlet Assignments, & Access Control
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-success fw-bold font-monospace px-3" style="background-color: #16833B !important; border-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#createStaffModal">
                    <i class="bi bi-person-plus-fill me-1"></i> + ADD STAFF
                </button>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show extra-small py-2 px-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show extra-small py-2 px-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- FILTERS & SEARCH -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form action="{{ route('admin.staff.index') }}" method="GET" class="row g-2 align-items-end extra-small">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1">SEARCH NAME / EMP ID / PHONE</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="Rahul / EMP-0001..." value="{{ $search }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1">ASSIGNED OUTLET</label>
                <select name="outlet_id" class="form-select form-select-sm">
                    <option value="All">All Outlets</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ $outletFilter == $o->id ? 'selected' : '' }}>{{ $o->store_name }} ({{ $o->store_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">ROLE</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="All" {{ $roleFilter == 'All' ? 'selected' : '' }}>All Roles</option>
                    <option value="Store Incharge" {{ $roleFilter == 'Store Incharge' ? 'selected' : '' }}>Store Incharge</option>
                    <option value="Pharmacist" {{ $roleFilter == 'Pharmacist' ? 'selected' : '' }}>Pharmacist</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="All" {{ $statusFilter == 'All' ? 'selected' : '' }}>All Statuses</option>
                    <option value="ACTIVE" {{ $statusFilter == 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                    <option value="INACTIVE" {{ $statusFilter == 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark fw-bold flex-grow-1 py-1.5">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('admin.staff.index') }}" class="btn btn-sm btn-outline-danger fw-bold py-1.5">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- STAFF DIRECTORY TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>EMPLOYEE ID</th>
                        <th>NAME</th>
                        <th>ROLE</th>
                        <th>OUTLET</th>
                        <th>PHONE</th>
                        <th>EMAIL</th>
                        <th>DATE OF JOINING</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $s)
                        <tr>
                            <td>
                                <span class="font-monospace fw-bold text-dark">{{ $s->employee_id }}</span>
                            </td>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $s->name }}</strong>
                            </td>
                            <td>
                                @if(strtolower($s->role) === 'store incharge')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold"><i class="bi bi-award-fill me-1"></i> STORE INCHARGE</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold"><i class="bi bi-capsule me-1"></i> PHARMACIST</span>
                                @endif
                            </td>
                            <td>
                                @if($s->outlet)
                                    <strong class="text-dark font-monospace">{{ $s->outlet->store_name }}</strong>
                                    <small class="text-muted d-block font-monospace">({{ $s->outlet->store_code }})</small>
                                @else
                                    <span class="text-muted italic">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace">{{ $s->phone ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="font-monospace text-muted">{{ $s->email ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="font-monospace">
                                    {{ $s->date_of_joining ? \Carbon\Carbon::parse($s->date_of_joining)->format('d/m/Y') : '-' }}
                                </span>
                            </td>
                            <td>
                                @if(strtoupper($s->status) === 'ACTIVE')
                                    <span class="badge-active py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                                @else
                                    <span class="badge-inactive py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> INACTIVE</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-xs btn-light border text-dark dropdown-toggle py-1 px-2 font-monospace" type="button" data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm extra-small">
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" type="button" onclick="openEditStaffModal({{ $s->id }})">
                                                <i class="bi bi-pencil text-warning"></i> Edit Staff
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            @if(strtoupper($s->status) === 'ACTIVE')
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-danger fw-bold" type="button" onclick="openToggleStaffStatusModal({{ $s->id }}, '{{ addslashes($s->name) }}', 'INACTIVE')">
                                                    <i class="bi bi-slash-circle"></i> Deactivate
                                                </button>
                                            @else
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-success fw-bold" type="button" onclick="openToggleStaffStatusModal({{ $s->id }}, '{{ addslashes($s->name) }}', 'ACTIVE')">
                                                    <i class="bi bi-check-circle"></i> Activate
                                                </button>
                                            @endif
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-person-badge fs-2 text-secondary d-block mb-2"></i>
                                No staff members found matching your query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-light border-top">
            {{ $staffMembers->links() }}
        </div>
    </div>

</div>

<!-- CREATE NEW STAFF MODAL -->
<div class="modal fade" id="createStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2 text-success"></i> Add New Staff Member</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.staff.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">1. STAFF DETAILS</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMPLOYEE ID *</label>
                            <input type="text" name="employee_id" class="form-control form-control-sm font-monospace" placeholder="EMP-001" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">FULL NAME *</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Amit Kumar" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PHONE NUMBER *</label>
                            <input type="text" name="phone" class="form-control form-control-sm font-monospace" placeholder="98XXXXXXXX" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL ADDRESS</label>
                            <input type="email" name="email" class="form-control form-control-sm font-monospace" placeholder="amit@davahome.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">DATE OF JOINING *</label>
                            <input type="date" name="date_of_joining" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">2. ROLE & OUTLET ASSIGNMENT</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">ROLE *</label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="Pharmacist">Pharmacist</option>
                                <option value="Store Incharge">Store Incharge</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">ASSIGNED OUTLET *</label>
                            <select name="outlet_id" class="form-select form-select-sm" required>
                                <option value="">Select Outlet...</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="INACTIVE">INACTIVE</option>
                            </select>
                        </div>
                    </div>

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">3. OPTIONAL LOGIN ACCOUNT CREATION</h6>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="create_login" value="1" id="createLoginCheckbox" onchange="toggleLoginAccountFields(this.checked)">
                        <label class="form-check-label fw-bold text-dark" for="createLoginCheckbox">
                            Create Login Account for Pharmacist Panel Access
                        </label>
                    </div>

                    <div class="row g-2 d-none" id="loginAccountFields">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">USERNAME / LOGIN ID *</label>
                            <input type="text" name="username" class="form-control form-control-sm font-monospace" placeholder="amit_udaipur">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">PASSWORD *</label>
                            <input type="password" name="password" class="form-control form-control-sm font-monospace" placeholder="Min 6 characters...">
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Save Staff Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT STAFF MODAL -->
<div class="modal fade" id="editStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-warning"></i> Edit Staff Details</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editStaffForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3 extra-small">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMPLOYEE ID *</label>
                            <input type="text" name="employee_id" id="edit_employee_id" class="form-control form-control-sm font-monospace" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">FULL NAME *</label>
                            <input type="text" name="name" id="edit_name" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PHONE *</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control form-control-sm font-monospace" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL</label>
                            <input type="email" name="email" id="edit_email" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">DATE OF JOINING *</label>
                            <input type="date" name="date_of_joining" id="edit_date_of_joining" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">ROLE *</label>
                            <select name="role" id="edit_role" class="form-select form-select-sm" required>
                                <option value="Pharmacist">Pharmacist</option>
                                <option value="Store Incharge">Store Incharge</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">ASSIGNED OUTLET *</label>
                            <select name="outlet_id" id="edit_outlet_id" class="form-select form-select-sm" required>
                                <option value="">Select Outlet...</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" id="edit_status" class="form-select form-select-sm" required>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="INACTIVE">INACTIVE</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Update Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TOGGLE STATUS MODAL -->
<div class="modal fade" id="toggleStaffStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold" id="staffStatusModalTitle">Change Status</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="toggleStaffStatusForm" method="POST">
                @csrf
                <input type="hidden" name="status" id="staffStatusModalValue">
                <div class="modal-body p-3 extra-small">
                    <p class="text-dark fs-7 mb-2 fw-bold" id="staffStatusModalPrompt"></p>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm fw-bold px-4" id="staffStatusModalSubmitBtn">CONFIRM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleLoginAccountFields(checked) {
    const fields = document.getElementById('loginAccountFields');
    if (checked) {
        fields.classList.remove('d-none');
    } else {
        fields.classList.add('d-none');
    }
}

function openEditStaffModal(id) {
    fetch('/admin/staff/' + id + '/json')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const s = data.staff;
                document.getElementById('editStaffForm').action = '/admin/staff/' + s.id;
                document.getElementById('edit_employee_id').value = s.employee_id || '';
                document.getElementById('edit_name').value = s.name || '';
                document.getElementById('edit_phone').value = s.phone || '';
                document.getElementById('edit_email').value = s.email || '';
                document.getElementById('edit_date_of_joining').value = s.date_of_joining || '';
                document.getElementById('edit_role').value = s.role || 'Pharmacist';
                document.getElementById('edit_outlet_id').value = s.outlet_id || '';
                document.getElementById('edit_status').value = s.status || 'ACTIVE';

                var modal = new bootstrap.Modal(document.getElementById('editStaffModal'));
                modal.show();
            }
        });
}

function openToggleStaffStatusModal(id, name, targetStatus) {
    const form = document.getElementById('toggleStaffStatusForm');
    form.action = '/admin/staff/' + id + '/toggle-status';
    document.getElementById('staffStatusModalValue').value = targetStatus;

    const title = document.getElementById('staffStatusModalTitle');
    const prompt = document.getElementById('staffStatusModalPrompt');
    const btn = document.getElementById('staffStatusModalSubmitBtn');

    if (targetStatus === 'INACTIVE') {
        title.innerHTML = '<i class="bi bi-slash-circle me-2 text-danger"></i> Deactivate Staff Member';
        prompt.innerText = 'Deactivate staff record for ' + name + '?';
        btn.className = 'btn btn-danger btn-sm fw-bold px-4';
        btn.innerText = 'DEACTIVATE';
    } else {
        title.innerHTML = '<i class="bi bi-check-circle me-2 text-success"></i> Activate Staff Member';
        prompt.innerText = 'Activate staff record for ' + name + '?';
        btn.className = 'btn btn-success btn-sm fw-bold px-4';
        btn.innerText = 'ACTIVATE';
    }

    var modal = new bootstrap.Modal(document.getElementById('toggleStaffStatusModal'));
    modal.show();
}
</script>
@endsection
