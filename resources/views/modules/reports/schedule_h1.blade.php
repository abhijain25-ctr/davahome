@extends('layouts.app')

@section('title', 'Schedule H / H1 Statutory Regulatory Register - DAVAHOME')

@section('content')
<div class="container-fluid p-4" style="max-width: 1320px; margin: 0 auto;">

    <!-- Header Banner -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-journal-medical me-2 text-danger"></i> Schedule H / H1 Regulatory Register</h3>
            <p class="text-muted small mb-0">Statutory audit trail of restricted prescription drugs sold across pharmacy outlets</p>
        </div>
        <div>
            <a href="{{ route('reports.schedule-h1.export', request()->all()) }}" class="btn btn-emerald fw-bold text-white shadow-sm" style="background-color: #16833B;">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Register (Excel/CSV)
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-3 p-3 mb-4">
        <form action="{{ route('reports.schedule-h1') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Schedule Category</label>
                <select name="schedule" class="form-select form-select-sm">
                    <option value="All" {{ $scheduleFilter === 'All' ? 'selected' : '' }}>All (H, H1, X)</option>
                    <option value="H" {{ $scheduleFilter === 'H' ? 'selected' : '' }}>Schedule H</option>
                    <option value="H1" {{ $scheduleFilter === 'H1' ? 'selected' : '' }}>Schedule H1</option>
                    <option value="X" {{ $scheduleFilter === 'X' ? 'selected' : '' }}>Schedule X</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Search Medicine / Invoice / Patient</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search drug, doctor, patient..." value="{{ $search }}">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-sm btn-dark w-100 fw-bold">Filter</button>
            </div>
        </form>
    </div>

    <!-- Register Table -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-secondary text-uppercase small">
                    <tr>
                        <th class="ps-4">Date / Time</th>
                        <th>Invoice No</th>
                        <th>Patient Name & Contact</th>
                        <th>Prescribing Doctor</th>
                        <th>Medicine & Schedule</th>
                        <th>Batch / Expiry</th>
                        <th class="text-center">Qty Sold</th>
                        <th class="pe-4 text-end">Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">
                                {{ $row->bill ? Carbon\Carbon::parse($row->bill->bill_date)->format('d/m/Y h:i A') : 'N/A' }}
                            </td>
                            <td><span class="badge bg-light text-dark border fw-bold">{{ $row->bill ? $row->bill->bill_no : 'N/A' }}</span></td>
                            <td>
                                <div><strong class="text-dark">{{ $row->bill ? $row->bill->customer_name : 'Walk-in' }}</strong></div>
                                <small class="text-muted">{{ $row->bill ? $row->bill->customer_phone : '' }}</small>
                            </td>
                            <td>
                                <div><strong class="text-primary">{{ $row->bill && $row->bill->doctor_name ? $row->bill->doctor_name : 'Ref. Doctor' }}</strong></div>
                            </td>
                            <td>
                                <div><strong class="text-dark">{{ $row->product ? $row->product->name : 'Medicine' }}</strong></div>
                                <span class="badge bg-danger text-uppercase" style="font-size: 0.7rem;">Schedule {{ $row->product ? ($row->product->schedule ?? 'H') : 'H' }}</span>
                            </td>
                            <td>
                                <div><code>{{ $row->batch_no }}</code></div>
                                <small class="text-muted">Exp: {{ $row->expiry_date ? Carbon\Carbon::parse($row->expiry_date)->format('m/Y') : 'N/A' }}</small>
                            </td>
                            <td class="text-center fw-bold text-dark fs-6">{{ $row->quantity }}</td>
                            <td class="pe-4 text-end fw-bold text-dark">₹{{ number_format($row->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                No Schedule H/H1 restricted drug sales recorded in this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="p-3 border-top bg-light">
                {{ $items->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
