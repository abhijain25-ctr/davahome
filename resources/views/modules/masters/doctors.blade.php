@extends('layouts.app')

@section('title', 'Doctor Master - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-person-badge text-info me-2"></i> Prescribing Doctors Directory</h4>
            <p class="text-muted small mb-0">Register prescribing medical practitioners, Medical Council Registration Numbers, and Degree credentials.</p>
        </div>
        <button type="button" class="btn btn-info text-white fw-bold" data-bs-toggle="modal" data-bs-target="#newDoctorModal">
            <i class="bi bi-plus-lg me-1"></i> Register Doctor
        </button>
    </div>

    <!-- DOCTORS TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <h6 class="fw-bold m-0 text-dark">Medical Practitioners Master List</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Doctor Name</th>
                            <th>Qualification</th>
                            <th>Medical Reg. No</th>
                            <th>Hospital / Clinic</th>
                            <th>Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($doctors as $d)
                            <tr>
                                <td><strong class="text-dark fs-6">{{ $d->name }}</strong></td>
                                <td><span class="badge bg-info-subtle text-info border border-info-subtle">{{ $d->qualification ?? 'MBBS' }}</span></td>
                                <td><span class="font-monospace text-dark">{{ $d->registration_no ?? 'N/A' }}</span></td>
                                <td>{{ $d->hospital_name ?? 'Private Practice' }}</td>
                                <td>{{ $d->phone ?? 'N/A' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No doctors registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW DOCTOR MODAL -->
<div class="modal fade" id="newDoctorModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('masters.store-doctor') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-badge text-info me-2"></i> Register Prescribing Doctor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Doctor Name (with Dr. Title)</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Dr. Rajesh Sharma" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Qualification Degree</label>
                        <input type="text" name="qualification" class="form-control" placeholder="e.g. MD (Medicine)">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Medical Reg. Number</label>
                        <input type="text" name="registration_no" class="form-control" placeholder="e.g. DMC/R/14298">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Hospital / Clinic Affiliation</label>
                    <input type="text" name="hospital_name" class="form-control" placeholder="e.g. Max Super Speciality Hospital">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="+91 98111 22334">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-info text-white fw-bold">Save Doctor</button>
            </div>
        </form>
    </div>
</div>
@endsection
