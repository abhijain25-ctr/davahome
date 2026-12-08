@extends('layouts.app')

@section('title', 'Supplier Master - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-truck text-warning me-2"></i> Vendor & Wholesale Supplier Master</h4>
            <p class="text-muted small mb-0">Manage medicine distributors, Indian GSTIN numbers, Drug Licenses (20B/21B), and opening ledgers.</p>
        </div>
        <button type="button" class="btn btn-warning fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#newSupplierModal">
            <i class="bi bi-plus-lg me-1"></i> Register Supplier
        </button>
    </div>

    <!-- SUPPLIERS TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <h6 class="fw-bold m-0 text-dark">Wholesale Distributors Ledger</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Supplier Name</th>
                            <th>GSTIN Number</th>
                            <th>DL Number</th>
                            <th>Phone</th>
                            <th>City / State</th>
                            <th>Opening Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $s)
                            <tr>
                                <td>
                                    <strong class="text-dark fs-6">{{ $s->name }}</strong>
                                    @if($s->company_name)<small class="text-muted d-block">{{ $s->company_name }}</small>@endif
                                </td>
                                <td><span class="font-monospace text-dark">{{ $s->gstin ?? 'N/A' }}</span></td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $s->dl_number ?? 'N/A' }}</span></td>
                                <td>{{ $s->phone }}</td>
                                <td>{{ $s->city }}, {{ $s->state }}</td>
                                <td><strong>{{ inr_format($s->opening_balance) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No wholesale suppliers registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW SUPPLIER MODAL -->
<div class="modal fade" id="newSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('masters.store-supplier') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-truck text-warning me-2"></i> Register Wholesale Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Supplier / Dist Agency Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. New Delhi Medicos" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Company Name</label>
                        <input type="text" name="company_name" class="form-control" placeholder="e.g. New Delhi Medicos Pvt Ltd">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Indian GSTIN Number</label>
                        <input type="text" name="gstin" class="form-control" placeholder="e.g. 07AAAAA0000A1Z5">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Drug License Number (DL 20B/21B)</label>
                        <input type="text" name="dl_number" class="form-control" placeholder="e.g. DL-20B-10924/20A-10925">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+91 11 2386 1122" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">City</label>
                        <input type="text" name="city" class="form-control" value="Delhi">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Opening Ledger Balance (₹)</label>
                        <input type="number" name="opening_balance" class="form-control" step="0.01" value="0.00">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="1423, Bhagirath Palace, Chandni Chowk"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning fw-bold text-dark">Save Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
