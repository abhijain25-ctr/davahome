@extends('layouts.admin')

@section('title', 'Users & Roles - DAVAHOME Admin')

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
                    <h4 class="fw-bold text-dark mb-0.5" style="letter-spacing: -0.3px;">USERS & ROLES MANAGEMENT</h4>
                    <p class="text-muted extra-small mb-0">
                        Manage Store Incharges, Pharmacists, Outlet Assignments, & Access Security
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-success fw-bold font-monospace px-3" style="background-color: #16833B !important; border-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus-fill me-1"></i> + CREATE NEW USER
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
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 align-items-end extra-small">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1">SEARCH NAME / USERNAME / EMP ID</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="Rahul Sharma / EMP-0001..." value="{{ $search }}">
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
                    <option value="store_incharge" {{ $roleFilter == 'store_incharge' ? 'selected' : '' }}>Store Incharge</option>
                    <option value="pharmacist" {{ $roleFilter == 'pharmacist' ? 'selected' : '' }}>Pharmacist</option>
                    <option value="admin" {{ $roleFilter == 'admin' ? 'selected' : '' }}>Administrator</option>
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
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-danger fw-bold py-1.5">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- USERS DIRECTORY TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>EMP ID</th>
                        <th>NAME</th>
                        <th>ROLE</th>
                        <th>ASSIGNED OUTLET</th>
                        <th>USERNAME</th>
                        <th>PHONE</th>
                        <th>STATUS</th>
                        <th>LAST LOGIN</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>
                                <span class="font-monospace fw-bold text-dark">{{ $u->employee_id ?: 'EMP-' . str_pad($u->id, 4, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $u->name }}</strong>
                                <small class="text-muted font-monospace">{{ $u->email ?: 'No Email' }}</small>
                            </td>
                            <td>
                                @if($u->isAdmin())
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold"><i class="bi bi-shield-lock-fill me-1"></i> ADMIN</span>
                                @elseif($u->isStoreIncharge())
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold"><i class="bi bi-award-fill me-1"></i> STORE INCHARGE</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold"><i class="bi bi-capsule me-1"></i> PHARMACIST</span>
                                @endif
                            </td>
                            <td>
                                @if($u->outlet)
                                    <strong class="text-dark font-monospace">{{ $u->outlet->store_name }}</strong>
                                    <small class="text-muted d-block font-monospace">({{ $u->outlet->store_code }})</small>
                                @else
                                    <span class="text-muted italic">Central System / All Outlets</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace fw-semibold text-dark">{{ $u->username }}</span>
                            </td>
                            <td>
                                <span class="font-monospace">{{ $u->phone ?: '-' }}</span>
                            </td>
                            <td>
                                @if(strtolower($u->status) === 'active')
                                    <span class="badge-active py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                                @else
                                    <span class="badge-inactive py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> INACTIVE</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace text-muted">
                                    {{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->format('d/m/Y h:i A') : 'Never' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-xs btn-light border text-dark dropdown-toggle py-1 px-2 font-monospace" type="button" data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm extra-small">
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" type="button" onclick="openEditUserModal({{ $u->id }})">
                                                <i class="bi bi-pencil text-warning"></i> Edit User Details
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" type="button" onclick="openResetPasswordModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->username) }}')">
                                                <i class="bi bi-key text-primary"></i> Reset Password
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            @if(strtolower($u->status) === 'active')
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-danger fw-bold" type="button" onclick="openToggleUserStatusModal({{ $u->id }}, '{{ addslashes($u->name) }}', 'inactive')">
                                                    <i class="bi bi-slash-circle"></i> Deactivate Account
                                                </button>
                                            @else
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-success fw-bold" type="button" onclick="openToggleUserStatusModal({{ $u->id }}, '{{ addslashes($u->name) }}', 'active')">
                                                    <i class="bi bi-check-circle"></i> Activate Account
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
                                <i class="bi bi-people fs-2 text-secondary d-block mb-2"></i>
                                No user accounts found matching your query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-light border-top">
            {{ $users->links() }}
        </div>
    </div>

</div>

<!-- CREATE NEW USER MODAL -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2 text-success"></i> Create New User Account</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">1. EMPLOYEE & CONTACT DETAILS</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMPLOYEE ID</label>
                            <input type="text" name="employee_id" class="form-control form-control-sm font-monospace" placeholder="Auto-generated (e.g. EMP-0010)">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">FULL NAME *</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Rahul Sharma" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PHONE NUMBER</label>
                            <input type="text" name="phone" class="form-control form-control-sm font-monospace" placeholder="98XXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL ADDRESS</label>
                            <input type="email" name="email" class="form-control form-control-sm font-monospace" placeholder="rahul@davahome.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">DATE OF JOINING</label>
                            <input type="date" name="date_of_joining" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">2. ROLE & OUTLET ASSIGNMENT</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">OPERATIONAL ROLE *</label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="pharmacist">PHARMACIST (Full Outlet Panel Access)</option>
                                <option value="store_incharge">STORE INCHARGE (Full Outlet Panel Access)</option>
                                <option value="admin">SYSTEM ADMINISTRATOR (Central Admin Access)</option>
                            </select>
                            <small class="text-muted d-block mt-1">Note: Both Store Incharge and Pharmacist have identical full access to their assigned outlet panel.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ASSIGNED OUTLET *</label>
                            <select name="outlet_id" class="form-select form-select-sm">
                                <option value="">Select Assigned Outlet...</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">3. LOGIN CREDENTIALS & STATUS</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">USERNAME / LOGIN ID *</label>
                            <input type="text" name="username" class="form-control form-control-sm font-monospace" placeholder="rahul_mrt" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PASSWORD *</label>
                            <input type="password" name="password" class="form-control form-control-sm font-monospace" placeholder="Min 6 characters..." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">ACCOUNT STATUS *</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="active">ACTIVE (Allowed Access)</option>
                                <option value="inactive">INACTIVE (Access Blocked)</option>
                            </select>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Create User Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-warning"></i> Edit User Account</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editUserForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3 extra-small">

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMPLOYEE ID</label>
                            <input type="text" name="employee_id" id="edit_employee_id" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">FULL NAME *</label>
                            <input type="text" name="name" id="edit_name" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PHONE</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL</label>
                            <input type="email" name="email" id="edit_email" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">DATE OF JOINING</label>
                            <input type="date" name="date_of_joining" id="edit_date_of_joining" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">OPERATIONAL ROLE *</label>
                            <select name="role" id="edit_role" class="form-select form-select-sm" required>
                                <option value="pharmacist">PHARMACIST (Full Outlet Panel Access)</option>
                                <option value="store_incharge">STORE INCHARGE (Full Outlet Panel Access)</option>
                                <option value="admin">SYSTEM ADMINISTRATOR (Central Admin Access)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ASSIGNED OUTLET</label>
                            <select name="outlet_id" id="edit_outlet_id" class="form-select form-select-sm">
                                <option value="">Select Assigned Outlet...</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">USERNAME / LOGIN ID *</label>
                            <input type="text" name="username" id="edit_username" class="form-control form-control-sm font-monospace" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ACCOUNT STATUS *</label>
                            <select name="status" id="edit_status" class="form-select form-select-sm" required>
                                <option value="active">ACTIVE (Allowed Access)</option>
                                <option value="inactive">INACTIVE (Access Blocked)</option>
                            </select>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Update Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-key me-2 text-primary"></i> Reset User Password</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="resetPasswordForm" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="alert alert-info border-info p-2.5 mb-3">
                        Resetting password for <strong id="reset_user_name" class="text-dark"></strong> (<span id="reset_username" class="font-monospace fw-bold"></span>).
                    </div>
                    <label class="form-label fw-bold text-muted mb-1">NEW SECURE PASSWORD *</label>
                    <input type="password" name="password" class="form-control form-control-sm font-monospace" placeholder="Enter new password (min 6 chars)..." required>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-4">RESET PASSWORD</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TOGGLE STATUS MODAL -->
<div class="modal fade" id="toggleUserStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold" id="statusModalTitle">Change Account Status</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="toggleUserStatusForm" method="POST">
                @csrf
                <input type="hidden" name="status" id="statusModalValue">
                <div class="modal-body p-3 extra-small">
                    <p class="text-dark fs-7 mb-2 fw-bold" id="statusModalPrompt"></p>
                    <div class="alert alert-warning border-warning p-2.5 mb-0" id="statusModalExplain">
                        If set to INACTIVE, this user's login access will be blocked immediately.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm fw-bold px-4" id="statusModalSubmitBtn">CONFIRM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditUserModal(id) {
    fetch('/admin/users/' + id + '/json')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const u = data.user;
                document.getElementById('editUserForm').action = '/admin/users/' + u.id;
                document.getElementById('edit_employee_id').value = u.employee_id || '';
                document.getElementById('edit_name').value = u.name || '';
                document.getElementById('edit_phone').value = u.phone || '';
                document.getElementById('edit_email').value = u.email || '';
                document.getElementById('edit_date_of_joining').value = u.date_of_joining || '';
                document.getElementById('edit_role').value = u.role || 'pharmacist';
                document.getElementById('edit_outlet_id').value = u.outlet_id || '';
                document.getElementById('edit_username').value = u.username || '';
                document.getElementById('edit_status').value = u.status || 'active';

                var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
                modal.show();
            }
        });
}

function openResetPasswordModal(id, name, username) {
    document.getElementById('resetPasswordForm').action = '/admin/users/' + id + '/reset-password';
    document.getElementById('reset_user_name').innerText = name;
    document.getElementById('reset_username').innerText = username;

    var modal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
    modal.show();
}

function openToggleUserStatusModal(id, name, targetStatus) {
    const form = document.getElementById('toggleUserStatusForm');
    form.action = '/admin/users/' + id + '/toggle-status';
    document.getElementById('statusModalValue').value = targetStatus;

    const title = document.getElementById('statusModalTitle');
    const prompt = document.getElementById('statusModalPrompt');
    const explain = document.getElementById('statusModalExplain');
    const btn = document.getElementById('statusModalSubmitBtn');

    if (targetStatus === 'inactive') {
        title.innerHTML = '<i class="bi bi-slash-circle me-2 text-danger"></i> Deactivate Account';
        prompt.innerText = 'Deactivate account for ' + name + '?';
        explain.innerText = 'The user will be set to INACTIVE and login access will be blocked immediately.';
        btn.className = 'btn btn-danger btn-sm fw-bold px-4';
        btn.innerText = 'DEACTIVATE';
    } else {
        title.innerHTML = '<i class="bi bi-check-circle me-2 text-success"></i> Activate Account';
        prompt.innerText = 'Activate account for ' + name + '?';
        explain.innerText = 'The user account will become ACTIVE and login access will be restored.';
        btn.className = 'btn btn-success btn-sm fw-bold px-4';
        btn.innerText = 'ACTIVATE';
    }

    var modal = new bootstrap.Modal(document.getElementById('toggleUserStatusModal'));
    modal.show();
}
</script>
@endsection
