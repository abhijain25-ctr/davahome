@extends('layouts.app')

@section('title', 'Prescription Register & Clinical Verification - DAVAHOME')

@push('styles')
<style>
.rx-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.rx-tab-btn {
    font-weight: 700;
    font-size: 0.8rem;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
}
.rx-tab-btn:hover, .rx-tab-btn.active {
    color: #ffffff !important;
    background: #16833B !important;
    border-color: #16833B !important;
}
</style>
@endpush

@section('content')
<div class="container-fluid p-4" style="max-width: 1320px; margin: 0 auto;">

    <!-- Header Banner -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold text-dark mb-1" style="color: #0f172a;">📋 Clinical Prescription Register</h3>
            <p class="text-muted small mb-0">Upload, verify, and link medical prescriptions to customer billing records</p>
        </div>
        <div>
            <button class="btn btn-emerald fw-bold text-white px-3 py-2 shadow-sm" style="background-color: #16833B;" data-bs-toggle="modal" data-bs-target="#uploadRxModal">
                <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload New Prescription
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Status Filter Tabs & Search -->
    <div class="rx-card p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex gap-2">
                <a href="{{ route('prescriptions.index', ['status' => 'All']) }}" class="rx-tab-btn {{ request('status', 'All') === 'All' ? 'active' : '' }}">All Prescriptions</a>
                <a href="{{ route('prescriptions.index', ['status' => 'PENDING']) }}" class="rx-tab-btn {{ request('status') === 'PENDING' ? 'active' : '' }}">Pending Verification</a>
                <a href="{{ route('prescriptions.index', ['status' => 'VERIFIED']) }}" class="rx-tab-btn {{ request('status') === 'VERIFIED' ? 'active' : '' }}">Verified</a>
                <a href="{{ route('prescriptions.index', ['status' => 'REJECTED']) }}" class="rx-tab-btn {{ request('status') === 'REJECTED' ? 'active' : '' }}">Rejected</a>
            </div>

            <form action="{{ route('prescriptions.index') }}" method="GET" class="d-flex gap-2" style="max-width: 380px;">
                <input type="hidden" name="status" value="{{ request('status', 'All') }}">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Rx #, Customer, Doctor..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-sm btn-dark px-3 fw-bold">Search</button>
            </form>
        </div>
    </div>

    <!-- Prescriptions Table -->
    <div class="rx-card p-0 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-secondary text-uppercase small">
                    <tr>
                        <th class="ps-4">Rx Number</th>
                        <th>Customer / Patient</th>
                        <th>Prescribing Doctor</th>
                        <th>Rx Date</th>
                        <th>Status</th>
                        <th>Uploaded By</th>
                        <th>File Document</th>
                        <th class="pe-4 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prescriptions as $rx)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">{{ $rx->prescription_number }}</td>
                            <td>
                                <div><strong class="text-dark">{{ $rx->customer ? $rx->customer->name : 'Walk-in' }}</strong></div>
                                <small class="text-muted">{{ $rx->customer ? $rx->customer->phone : '' }}</small>
                            </td>
                            <td>
                                <div><strong class="text-dark">{{ $rx->doctor_name ?: 'Ref. Doctor' }}</strong></div>
                                <small class="text-muted">Reg: {{ $rx->doctor_reg_no ?: 'N/A' }}</small>
                            </td>
                            <td>{{ $rx->prescription_date ? $rx->prescription_date->format('d/m/Y') : 'N/A' }}</td>
                            <td>
                                @if($rx->status === 'VERIFIED')
                                    <span class="badge bg-success"><i class="bi bi-shield-check me-1"></i> VERIFIED</span>
                                @elseif($rx->status === 'REJECTED')
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> REJECTED</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> PENDING</span>
                                @endif
                            </td>
                            <td><small class="text-muted">{{ $rx->creator ? $rx->creator->name : 'System' }}</small></td>
                            <td>
                                @if($rx->file_path)
                                    <a href="{{ route('prescriptions.file', $rx->id) }}" target="_blank" class="btn btn-xs btn-outline-primary fw-bold">
                                        <i class="bi bi-file-earmark-medical me-1"></i> View Document
                                    </a>
                                @else
                                    <span class="text-muted small">No File</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                @if($rx->status === 'PENDING')
                                    <form action="{{ route('prescriptions.verify', $rx->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="VERIFIED">
                                        <button type="submit" class="btn btn-sm btn-success fw-bold py-1 px-2 me-1">
                                            <i class="bi bi-check-lg me-1"></i> Verify
                                        </button>
                                    </form>
                                    <form action="{{ route('prescriptions.verify', $rx->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="REJECTED">
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold py-1 px-2">
                                            <i class="bi bi-x-lg me-1"></i> Reject
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">Verified by {{ $rx->verifier ? $rx->verifier->name : 'Pharmacist' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x fs-1 d-block mb-2"></i>
                                No prescriptions found matching criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($prescriptions->hasPages())
            <div class="p-3 border-top bg-light">
                {{ $prescriptions->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Upload Rx Modal -->
<div class="modal fade" id="uploadRxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('prescriptions.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cloud-arrow-up-fill me-2"></i> Upload Customer Prescription</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select" required>
                            <option value="">-- Choose Customer --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Doctor Name</label>
                            <input type="text" name="doctor_name" class="form-control" placeholder="Dr. Sharma">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Doctor Reg. No</label>
                            <input type="text" name="doctor_reg_no" class="form-control" placeholder="MCI-12345">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Prescription Date <span class="text-danger">*</span></label>
                        <input type="date" name="prescription_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Prescription Document File (PDF / JPG / PNG)</label>
                        <input type="file" name="prescription_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Files stored securely in private encrypted server storage.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Clinical Notes / Diagnosis</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Chronic Hypertension Medication, 30 days supply"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-emerald text-white fw-bold" style="background-color: #16833B;">Upload & Record Rx</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
