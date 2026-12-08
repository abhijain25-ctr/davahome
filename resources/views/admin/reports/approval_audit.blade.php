@extends('layouts.admin')

@section('title', 'Approval Audit Log - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Cash Approvals', 'url' => route('admin.cash.approvals')],
        ['label' => 'Approval Audit Trail']
    ]" />

    <!-- PAGE HEADER -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold text-dark mb-0.5" style="letter-spacing: -0.3px;">APPROVAL AUDIT LOG</h4>
                    <p class="text-muted extra-small mb-0">
                        Complete Historical Audit Trail for Cash Deposits, Daily Expenses, & Purchase Indents
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.reports.approval-audit.export', request()->all()) }}" class="btn btn-sm btn-outline-success fw-bold font-monospace">
                    <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL (CSV)
                </a>
            </div>
        </div>
    </div>

    <!-- SEARCH & FILTERS CARD -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form action="{{ route('admin.reports.approval-audit') }}" method="GET" class="row g-2 align-items-end extra-small">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1">SEARCH REFERENCE NO / NOTE</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="DEP-2026-0001..." value="{{ $search }}">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">OUTLET</label>
                <select name="outlet_id" class="form-select form-select-sm">
                    <option value="All">All Outlets</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ $outletFilter == $o->id ? 'selected' : '' }}>{{ $o->store_name }} ({{ $o->store_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="All" {{ $statusFilter == 'All' ? 'selected' : '' }}>All Statuses</option>
                    <option value="PENDING" {{ $statusFilter == 'PENDING' ? 'selected' : '' }}>PENDING</option>
                    <option value="APPROVED" {{ $statusFilter == 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                    <option value="REJECTED" {{ $statusFilter == 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">TYPE</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="All" {{ $typeFilter == 'All' ? 'selected' : '' }}>All Types</option>
                    <option value="CASH_DEPOSIT" {{ $typeFilter == 'CASH_DEPOSIT' ? 'selected' : '' }}>CASH DEPOSIT</option>
                    <option value="CASH_EXPENSE" {{ $typeFilter == 'CASH_EXPENSE' ? 'selected' : '' }}>DAILY EXPENSE</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark fw-bold flex-grow-1 py-1.5">
                    <i class="bi bi-funnel me-1"></i> Filter Audit Log
                </button>
                <a href="{{ route('admin.reports.approval-audit') }}" class="btn btn-sm btn-outline-danger fw-bold py-1.5">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- AUDIT LOG TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0"><i class="bi bi-journal-check me-1.5 text-success"></i> Historical Approval Audit Records</h6>
            <span class="badge bg-secondary font-monospace">{{ $auditLogs->total() }} Records Found</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>STATUS</th>
                        <th>OUTLET</th>
                        <th>REF NO</th>
                        <th>TYPE</th>
                        <th>AMOUNT</th>
                        <th>SUBMITTED BY</th>
                        <th>SUBMITTED AT</th>
                        <th>ACTION BY</th>
                        <th>ACTION AT</th>
                        <th>REJECTION REASON</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td>
                                @if($log->status === 'APPROVED')
                                    <span class="badge-active"><i class="bi bi-check-circle-fill fs-8 me-1"></i> APPROVED</span>
                                @elseif($log->status === 'REJECTED')
                                    <span class="badge-inactive"><i class="bi bi-x-circle-fill fs-8 me-1"></i> REJECTED</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold"><i class="bi bi-clock me-1"></i> PENDING</span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $log->outlet->store_name ?? 'N/A' }}</strong>
                                <small class="text-muted font-monospace">{{ $log->outlet->store_code ?? '' }}</small>
                            </td>
                            <td>
                                <span class="font-monospace fw-bold text-dark">{{ $log->reference_no }}</span>
                            </td>
                            <td>
                                @if($log->transaction_type === 'CASH_DEPOSIT')
                                    <span class="badge bg-primary-subtle text-primary border extra-small">DEPOSIT</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border extra-small">EXPENSE</span>
                                @endif
                            </td>
                            <td>
                                <strong class="font-monospace fs-7 text-dark">₹{{ number_format($log->amount, 2) }}</strong>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $log->submitter_name }}</div>
                                <small class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $log->submitter_code }}</small>
                            </td>
                            <td>
                                <span class="font-monospace text-muted">{{ \Carbon\Carbon::parse($log->submitted_at)->format('d/m/Y h:i A') }}</span>
                            </td>
                            <td>
                                <strong class="text-dark">{{ $log->approver->name ?? ($log->rejecter->name ?? 'N/A') }}</strong>
                            </td>
                            <td>
                                <span class="font-monospace text-muted">{{ \Carbon\Carbon::parse($log->updated_at)->format('d/m/Y h:i A') }}</span>
                            </td>
                            <td>
                                @if($log->rejection_reason)
                                    <span class="text-danger fw-semibold">{{ $log->rejection_reason }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">No approval audit records found matching your query.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-light border-top">
            {{ $auditLogs->links() }}
        </div>
    </div>

</div>
@endsection
