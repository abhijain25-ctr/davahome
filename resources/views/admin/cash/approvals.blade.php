@extends('layouts.admin')

@section('title', 'Admin Cash Approvals - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    
    <!-- HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0">🔔 CASH APPROVAL CENTER</h5>
                <small class="text-muted">Review, Approve, or Reject pending cash deposits & outlet expenses</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark font-monospace px-3 py-2 fs-7">
                <i class="bi bi-clock-history me-1"></i> {{ $pendingCount }} Pending Approvals
            </span>
            <a href="{{ route('admin.cash.overview') }}" class="btn btn-sm btn-outline-dark fw-bold">
                <i class="bi bi-shop me-1"></i> All Outlets Cash Overview
            </a>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form action="{{ route('admin.cash.approvals') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label extra-small fw-bold text-muted mb-1">STATUS</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="PENDING" {{ $statusFilter === 'PENDING' ? 'selected' : '' }}>PENDING APPROVAL ONLY</option>
                    <option value="APPROVED" {{ $statusFilter === 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                    <option value="REJECTED" {{ $statusFilter === 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
                    <option value="All" {{ $statusFilter === 'All' ? 'selected' : '' }}>ALL STATUSES</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label extra-small fw-bold text-muted mb-1">OUTLET</label>
                <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="All">All Outlets</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ $outletFilter == $o->id ? 'selected' : '' }}>{{ $o->store_name }} ({{ $o->store_code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <a href="{{ route('admin.cash.approvals') }}" class="btn btn-sm btn-outline-danger w-100 fw-bold">Reset Filters</a>
            </div>
        </form>
    </div>

    <!-- TABS: DEPOSITS & EXPENSES -->
    <ul class="nav nav-tabs drawer-nav-tabs mb-3" id="approvalTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" id="deposits-tab" data-bs-toggle="tab" data-bs-target="#deposits-pane" type="button">
                💰 CASH DEPOSITS ({{ $deposits->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="expenses-tab" data-bs-toggle="tab" data-bs-target="#expenses-pane" type="button">
                💸 DAILY EXPENSES ({{ $expenses->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="approvalTabContent">
        
        <!-- TAB 1: DEPOSITS -->
        <div class="tab-pane fade show active" id="deposits-pane" role="tabpanel">
            <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle extra-small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>OUTLET</th>
                                <th>REFERENCE</th>
                                <th>AMOUNT (₹)</th>
                                <th>DATE</th>
                                <th>SUBMITTED BY</th>
                                <th>RECEIPT SLIP</th>
                                <th>STATUS</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($deposits as $d)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $d->outlet ? $d->outlet->store_name : 'N/A' }}</strong>
                                        <span class="store-code-badge py-0 px-1">{{ $d->outlet ? $d->outlet->store_code : '' }}</span>
                                    </td>
                                    <td class="font-monospace fw-bold">{{ $d->reference_no }}</td>
                                    <td class="font-monospace fs-7 text-primary fw-bold">₹{{ number_format($d->amount, 2) }}</td>
                                    <td class="font-monospace">{{ $d->transaction_date }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $d->submitter_name }}</div>
                                        <small class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $d->submitter_code }}</small>
                                    </td>
                                    <td>
                                        @if($d->receipt_path)
                                            <a href="{{ route('admin.cash.receipt', $d->id) }}" target="_blank" class="btn btn-xs btn-outline-primary fw-bold">
                                                <i class="bi bi-paperclip me-1"></i> View Receipt
                                            </a>
                                        @else
                                            <span class="text-muted">No Receipt</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($d->status === 'APPROVED')
                                            <span class="badge bg-success py-1 px-2">APPROVED</span>
                                        @elseif($d->status === 'PENDING')
                                            <span class="badge bg-warning text-dark py-1 px-2">PENDING APPROVAL</span>
                                        @else
                                            <span class="badge bg-danger py-1 px-2">REJECTED</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if($d->status === 'PENDING')
                                            <button type="button" class="btn btn-xs btn-success fw-bold me-1" onclick='openApproveModal({{ $d->id }}, {{ json_encode($d->reference_no) }}, {{ json_encode(number_format($d->amount, 2)) }}, {{ json_encode($d->outlet ? $d->outlet->store_name : "N/A") }}, {{ json_encode($d->outlet ? $d->outlet->store_code : "") }}, {{ json_encode($d->transaction_type) }})'>
                                                <i class="bi bi-check-lg me-1"></i> APPROVE
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger fw-bold" onclick='openRejectModal({{ $d->id }}, {{ json_encode($d->reference_no) }}, {{ json_encode(number_format($d->amount, 2)) }}, {{ json_encode($d->outlet ? $d->outlet->store_name : "N/A") }}, {{ json_encode($d->outlet ? $d->outlet->store_code : "") }}, {{ json_encode($d->transaction_type) }})'>
                                                <i class="bi bi-x-lg me-1"></i> REJECT
                                            </button>
                                        @else
                                            <span class="text-muted extra-small">
                                                Processed by: {{ $d->approver ? $d->approver->name : ($d->rejecter ? $d->rejecter->name : 'Admin') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No cash deposits found matching criteria.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: EXPENSES -->
        <div class="tab-pane fade" id="expenses-pane" role="tabpanel">
            <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle extra-small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>OUTLET</th>
                                <th>REFERENCE</th>
                                <th>CATEGORY</th>
                                <th>AMOUNT (₹)</th>
                                <th>DATE</th>
                                <th>SUBMITTED BY</th>
                                <th>RECEIPT BILL</th>
                                <th>STATUS</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $e)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $e->outlet ? $e->outlet->store_name : 'N/A' }}</strong>
                                        <span class="store-code-badge py-0 px-1">{{ $e->outlet ? $e->outlet->store_code : '' }}</span>
                                    </td>
                                    <td class="font-monospace fw-bold">{{ $e->reference_no }}</td>
                                    <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $e->expense_type }}</span></td>
                                    <td class="font-monospace fs-7 text-danger fw-bold">₹{{ number_format($e->amount, 2) }}</td>
                                    <td class="font-monospace">{{ $e->transaction_date }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $e->submitter_name }}</div>
                                        <small class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $e->submitter_code }}</small>
                                    </td>
                                    <td>
                                        @if($e->receipt_path)
                                            <a href="{{ route('admin.cash.receipt', $e->id) }}" target="_blank" class="btn btn-xs btn-outline-primary fw-bold">
                                                <i class="bi bi-paperclip me-1"></i> View Bill
                                            </a>
                                        @else
                                            <span class="text-muted">No Receipt</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($e->status === 'APPROVED')
                                            <span class="badge bg-success py-1 px-2">APPROVED</span>
                                        @elseif($e->status === 'PENDING')
                                            <span class="badge bg-warning text-dark py-1 px-2">PENDING APPROVAL</span>
                                        @else
                                            <span class="badge bg-danger py-1 px-2">REJECTED</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if($e->status === 'PENDING')
                                            <button type="button" class="btn btn-xs btn-success fw-bold me-1" onclick='openApproveModal({{ $e->id }}, {{ json_encode($e->reference_no) }}, {{ json_encode(number_format($e->amount, 2)) }}, {{ json_encode($e->outlet ? $e->outlet->store_name : "N/A") }}, {{ json_encode($e->outlet ? $e->outlet->store_code : "") }}, {{ json_encode($e->transaction_type) }})'>
                                                <i class="bi bi-check-lg me-1"></i> APPROVE
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger fw-bold" onclick='openRejectModal({{ $e->id }}, {{ json_encode($e->reference_no) }}, {{ json_encode(number_format($e->amount, 2)) }}, {{ json_encode($e->outlet ? $e->outlet->store_name : "N/A") }}, {{ json_encode($e->outlet ? $e->outlet->store_code : "") }}, {{ json_encode($e->transaction_type) }})'>
                                                <i class="bi bi-x-lg me-1"></i> REJECT
                                            </button>
                                        @else
                                            <span class="text-muted extra-small">
                                                Processed by: {{ $e->approver ? $e->approver->name : ($e->rejecter ? $e->rejecter->name : 'Admin') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No daily expenses found matching criteria.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- 1. DYNAMIC APPROVAL CONFIRMATION MODAL -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <!-- Modal Header -->
            <div class="modal-header bg-success text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white text-success p-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                        <i class="bi bi-check-lg fs-6 fw-bold"></i>
                    </div>
                    <h6 class="modal-title fw-bold m-0" id="approveModalLabel">Confirm Cash Approval</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Form -->
            <form id="approveForm" method="POST" onsubmit="handleApproveSubmit(event)">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-secondary extra-small mb-3">You are about to approve the following cash transaction. Please review the details below before proceeding:</p>

                    <!-- Transaction Summary Card -->
                    <div class="bg-light rounded-3 p-3 border mb-3">
                        <div class="row g-2 extra-small">
                            <div class="col-6">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">TYPE</span>
                                <strong id="approve_tx_type" class="text-dark font-monospace fw-bold fs-7">CASH DEPOSIT</strong>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">REFERENCE</span>
                                <strong id="approve_ref_no" class="text-dark font-monospace fw-bold fs-7">DEP-2026-0005</strong>
                            </div>
                            <div class="col-12"><hr class="my-1 opacity-25"></div>
                            <div class="col-6">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">OUTLET</span>
                                <span id="approve_outlet_name" class="fw-bold text-dark d-block text-truncate">Davahome Udaipur</span>
                                <span id="approve_outlet_code" class="store-code-badge py-0 px-1">UDA001</span>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">TRANSACTION AMOUNT</span>
                                <span id="approve_amount" class="font-monospace fs-5 text-success fw-bold">₹4,500.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Cash Impact Notice -->
                    <div class="bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-3 p-3 d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <div class="fw-bold extra-small text-uppercase mb-0.5" style="letter-spacing: 0.3px;">Cash Balance Impact</div>
                            <small id="approve_cash_impact" class="d-block text-dark fw-medium" style="font-size: 0.775rem;">
                                Physical Cash at <span id="approve_impact_code" class="fw-bold">UDA001</span> will decrease by <span id="approve_impact_amount" class="fw-bold text-danger">₹4,500.00</span>.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-bold px-3" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" id="btnConfirmApprove" class="btn btn-sm btn-success fw-bold px-4">
                        <i class="bi bi-check-circle-fill me-1.5"></i> APPROVE DEPOSIT
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. DYNAMIC REJECTION CONFIRMATION MODAL -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <!-- Modal Header -->
            <div class="modal-header bg-danger text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white text-danger p-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                        <i class="bi bi-x-lg fs-6 fw-bold"></i>
                    </div>
                    <h6 class="modal-title fw-bold m-0" id="rejectModalLabel">Confirm Cash Rejection</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Form -->
            <form id="rejectForm" method="POST" onsubmit="handleRejectSubmit(event)">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-secondary extra-small mb-3">You are rejecting the following transaction request. Available Cash at the outlet will remain unchanged.</p>

                    <!-- Transaction Summary Card -->
                    <div class="bg-light rounded-3 p-3 border mb-3">
                        <div class="row g-2 extra-small">
                            <div class="col-6">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">TYPE</span>
                                <strong id="reject_tx_type" class="text-dark font-monospace fw-bold fs-7">CASH DEPOSIT</strong>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">REFERENCE</span>
                                <strong id="reject_ref_no_display" class="text-dark font-monospace fw-bold fs-7">DEP-2026-0005</strong>
                            </div>
                            <div class="col-12"><hr class="my-1 opacity-25"></div>
                            <div class="col-6">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">OUTLET</span>
                                <span id="reject_outlet_name" class="fw-bold text-dark d-block text-truncate">Davahome Udaipur</span>
                                <span id="reject_outlet_code" class="store-code-badge py-0 px-1">UDA001</span>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted d-block text-uppercase extra-small" style="font-size: 0.65rem; letter-spacing: 0.5px;">TRANSACTION AMOUNT</span>
                                <span id="reject_amount" class="font-monospace fs-5 text-danger fw-bold">₹4,500.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Rejection Reason Input -->
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold text-dark mb-1">REJECTION REASON (REQUIRED) *</label>
                        <select id="reason_preset" class="form-select form-select-sm mb-2" onchange="handleReasonPresetChange(this)">
                            <option value="Receipt unreadable">Receipt unreadable</option>
                            <option value="Amount mismatch">Amount mismatch</option>
                            <option value="Wrong deposit slip">Wrong deposit slip</option>
                            <option value="Incorrect outlet">Incorrect outlet</option>
                            <option value="Duplicate entry">Duplicate entry</option>
                            <option value="Other">Other Reason...</option>
                        </select>
                        <textarea name="rejection_reason" id="reason_custom" class="form-control form-control-sm" rows="2" placeholder="State specific reason for rejection..." required>Receipt unreadable</textarea>
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-bold px-3" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" id="btnConfirmReject" class="btn btn-sm btn-danger fw-bold px-4">
                        <i class="bi bi-x-circle-fill me-1.5"></i> REJECT DEPOSIT
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let lastFocusedElement = null;

function openApproveModal(id, refNo, amount, outletName, outletCode, type) {
    lastFocusedElement = document.activeElement;
    
    const form = document.getElementById('approveForm');
    form.action = '/admin/cash-approvals/' + id + '/approve';

    const isDeposit = type === 'CASH_DEPOSIT' || (refNo && refNo.startsWith('DEP'));
    const typeLabel = isDeposit ? 'CASH DEPOSIT' : 'CASH EXPENSE';
    const actionLabel = isDeposit ? 'APPROVE DEPOSIT' : 'APPROVE EXPENSE';
    const headerTitle = isDeposit ? 'Confirm Cash Deposit Approval' : 'Confirm Cash Expense Approval';

    document.getElementById('approveModalLabel').innerText = headerTitle;
    document.getElementById('approve_tx_type').innerText = typeLabel;
    document.getElementById('approve_ref_no').innerText = refNo;
    document.getElementById('approve_outlet_name').innerText = outletName || 'N/A';
    document.getElementById('approve_outlet_code').innerText = outletCode || '';
    document.getElementById('approve_amount').innerText = '₹' + amount;
    document.getElementById('approve_impact_code').innerText = outletCode || outletName || 'Outlet';
    document.getElementById('approve_impact_amount').innerText = '₹' + amount;
    
    const btnApprove = document.getElementById('btnConfirmApprove');
    btnApprove.disabled = false;
    btnApprove.innerHTML = `<i class="bi bi-check-circle-fill me-1.5"></i> ${actionLabel}`;

    const modalEl = document.getElementById('approveModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

function openRejectModal(id, refNo, amount, outletName, outletCode, type) {
    lastFocusedElement = document.activeElement;
    
    const form = document.getElementById('rejectForm');
    form.action = '/admin/cash-approvals/' + id + '/reject';

    const isDeposit = type === 'CASH_DEPOSIT' || (refNo && refNo.startsWith('DEP'));
    const typeLabel = isDeposit ? 'CASH DEPOSIT' : 'CASH EXPENSE';
    const actionLabel = isDeposit ? 'REJECT DEPOSIT' : 'REJECT EXPENSE';
    const headerTitle = isDeposit ? 'Confirm Cash Deposit Rejection' : 'Confirm Cash Expense Rejection';

    document.getElementById('rejectModalLabel').innerText = headerTitle;
    document.getElementById('reject_tx_type').innerText = typeLabel;
    document.getElementById('reject_ref_no_display').innerText = refNo;
    document.getElementById('reject_outlet_name').innerText = outletName || 'N/A';
    document.getElementById('reject_outlet_code').innerText = outletCode || '';
    document.getElementById('reject_amount').innerText = '₹' + amount;

    // Reset preset & textarea
    const preset = document.getElementById('reason_preset');
    const custom = document.getElementById('reason_custom');
    preset.value = 'Receipt unreadable';
    custom.value = 'Receipt unreadable';

    const btnReject = document.getElementById('btnConfirmReject');
    btnReject.disabled = false;
    btnReject.innerHTML = `<i class="bi bi-x-circle-fill me-1.5"></i> ${actionLabel}`;

    const modalEl = document.getElementById('rejectModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

function handleReasonPresetChange(selectEl) {
    const custom = document.getElementById('reason_custom');
    if (selectEl.value === 'Other') {
        custom.value = '';
        custom.focus();
    } else {
        custom.value = selectEl.value;
    }
}

function handleApproveSubmit(event) {
    const btn = document.getElementById('btnConfirmApprove');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span> Approving...`;
}

function handleRejectSubmit(event) {
    const btn = document.getElementById('btnConfirmReject');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span> Rejecting...`;
}

document.addEventListener('DOMContentLoaded', function() {
    ['approveModal', 'rejectModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('hidden.bs.modal', function () {
                if (lastFocusedElement) {
                    try { lastFocusedElement.focus(); } catch(e){}
                }
            });
        }
    });
});
</script>
@endsection
