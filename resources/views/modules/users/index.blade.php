@extends('layouts.app')

@section('title', 'User Management - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-danger text-white p-3 rounded-3 shadow-sm">
                <i class="bi bi-shield-lock fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 text-dark">User Management & Authorization</h4>
                <p class="text-muted small mb-0">Create staff accounts, assign roles (Admin vs Pharmacist) and activate/deactivate accounts.</p>
            </div>
        </div>

        <button type="button" class="btn btn-danger fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newUserModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add Staff Account
        </button>
    </div>

    <!-- USERS TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-people me-2 text-danger"></i> Active Software Staff User Accounts
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Assigned Role</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td><span class="font-monospace text-muted">#USR-0{{ $u->id }}</span></td>
                                <td><strong>{{ $u->name }}</strong></td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $u->username }}</span></td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    @if ($u->isAdmin())
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2">Administrator</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2">Pharmacist</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->status === 'active')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i> Active</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($u->id !== Auth::id())
                                        <form action="{{ route('users.toggle', $u->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $u->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }} py-0">
                                                {{ $u->status === 'active' ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="badge bg-light text-muted border">Current Session</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW USER MODAL -->
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus text-danger me-2"></i> Add Staff Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Amit Kumar" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="amit.k" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="pharmacist">Pharmacist</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="amit@davahome.com" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Min 6 chars" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+91 98100 11223">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger fw-bold">Create Staff Account</button>
            </div>
        </form>
    </div>
</div>
@endsection
