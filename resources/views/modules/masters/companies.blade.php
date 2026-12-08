@extends('layouts.app')

@section('title', 'Company Master - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-building text-primary me-2"></i> Pharmaceutical Companies Master</h4>
            <p class="text-muted small mb-0">Manage pharmaceutical manufacturer directory (Cipla, Sun Pharma, GSK, etc.).</p>
        </div>
        <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newCompanyModal">
            <i class="bi bi-plus-lg me-1"></i> Add Pharma Company
        </button>
    </div>

    <!-- COMPANIES TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <h6 class="fw-bold m-0 text-dark">Registered Manufacturer Companies</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Company Name</th>
                            <th>Code</th>
                            <th>Contact Person</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Registered Products</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companies as $c)
                            <tr>
                                <td><strong class="text-dark fs-6">{{ $c->name }}</strong></td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $c->code ?? 'N/A' }}</span></td>
                                <td>{{ $c->contact_person ?? 'N/A' }}</td>
                                <td>{{ $c->phone ?? 'N/A' }}</td>
                                <td>{{ $c->email ?? 'N/A' }}</td>
                                <td><span class="badge bg-success-subtle text-success border">{{ $c->products_count }} Products</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No pharma companies registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW COMPANY MODAL -->
<div class="modal fade" id="newCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('masters.store-company') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-building text-primary me-2"></i> Add Pharma Company</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Company Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Cipla Ltd" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Company Code</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. CIPLA">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" placeholder="e.g. Rajeev Kumar">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="+91 98100 00000">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="sales@company.com">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">Save Company</button>
            </div>
        </form>
    </div>
</div>
@endsection
