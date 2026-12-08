@extends('layouts.app')

@section('title', 'Distributors & Suppliers - DAVAHOME RX POS')

@section('content')
<div class="container-fluid px-3 py-2">

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-truck text-warning me-2"></i> Distributors & Suppliers Master
            </h5>
            <small class="text-muted">Manage Pharma Wholesale Suppliers & Track Outstanding Payables</small>
        </div>
        <button class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addDistributorModal">
            <i class="bi bi-plus-circle me-1"></i> Add New Distributor
        </button>
    </div>

    <!-- DISTRIBUTORS TABLE -->
    <div class="card dh-card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Distributor Name</th>
                            <th>Contact Person</th>
                            <th>Mobile / Phone</th>
                            <th>GSTIN</th>
                            <th>State</th>
                            <th class="text-center">Total Orders</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $idx => $s)
                            <tr>
                                <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                                <td>
                                    <strong class="text-dark d-block">{{ $s->name }}</strong>
                                    <small class="text-muted">{{ Str::limit($s->address, 40) }}</small>
                                </td>
                                <td><span class="fw-semibold">{{ $s->contact_person ?? 'N/A' }}</span></td>
                                <td><span class="font-monospace text-success"><i class="bi bi-phone me-1"></i> {{ $s->phone ?? 'N/A' }}</span></td>
                                <td><span class="font-monospace fw-bold text-dark">{{ $s->gst_number ?? 'URP' }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $s->state ?? 'Rajasthan' }}</span></td>
                                <td class="text-center font-monospace"><span class="badge bg-primary">{{ $s->purchases_count }} Orders</span></td>
                                <td class="text-center">
                                    @if($s->status === 'active')
                                        <span class="badge bg-success font-monospace">Active</span>
                                    @else
                                        <span class="badge bg-secondary font-monospace">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('purchase.distributor-ledger', $s->id) }}" class="btn btn-xs btn-sm btn-outline-info fw-bold py-0 px-2">
                                        <i class="bi bi-book-half me-1"></i> View Ledger
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">No distributors registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($suppliers->hasPages())
            <div class="card-footer bg-light p-2">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>

</div>

<!-- ADD DISTRIBUTOR MODAL -->
<div class="modal fade" id="addDistributorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-building-add me-2"></i> Add New Distributor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('masters.store-supplier') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold mb-1">Distributor Name *</label>
                        <input type="text" class="form-control form-control-sm" name="name" required placeholder="e.g. Apollo Pharma Wholesalers">
                    </div>
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold mb-1">Contact Person</label>
                        <input type="text" class="form-control form-control-sm" name="contact_person" placeholder="e.g. Suresh Verma">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label extra-small fw-bold mb-1">Mobile Number</label>
                            <input type="text" class="form-control form-control-sm" name="phone" placeholder="10-digit mobile">
                        </div>
                        <div class="col-6">
                            <label class="form-label extra-small fw-bold mb-1">GSTIN</label>
                            <input type="text" class="form-control form-control-sm" name="gst_number" placeholder="08AAAAA0000A1Z5">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold mb-1">Address</label>
                        <textarea class="form-control form-control-sm" name="address" rows="2" placeholder="Full address..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold">Save Distributor</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
