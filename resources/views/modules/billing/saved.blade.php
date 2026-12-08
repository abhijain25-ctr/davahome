@extends('layouts.app')

@section('title', 'Sales Drafts & Active Bills - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <!-- TOP PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3.5 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="text-white p-3 rounded-3 shadow-sm d-flex align-items-center justify-content-center" style="background-color: #F3B90E; color: #0F172A !important; width: 48px; height: 48px;">
                <i class="bi bi-bookmark-check-fill fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">Sales Drafts & Active Bills</h4>
                <p class="text-muted small mb-0">Unfinalized counter bills currently open and recoverable in real time.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('billing.index') }}" class="btn btn-success fw-bold px-3 py-2 shadow-sm d-flex align-items-center gap-1.5" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span>+ New Bill</span>
            </a>
        </div>
    </div>

    <!-- ACTIVE BILLS TABLE -->
    <div class="card dh-card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-2.5 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-warning"></i> Open In-Progress Draft Invoices
            </h6>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace fw-bold">Active Drafts: {{ $savedBills->total() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-3">Bill No.</th>
                            <th>Last Updated</th>
                            <th>Customer / Patient</th>
                            <th>Mobile</th>
                            <th>Doctor</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Net Payable</th>
                            <th class="text-center">Status / Notice</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($savedBills as $b)
                            @php
                                $isInactive = $b->status === 'Inactive' || \Carbon\Carbon::parse($b->updated_at)->lt(\Carbon\Carbon::now()->subHours(24));
                            @endphp
                            <tr id="draftRow_{{ $b->id }}" class="{{ $isInactive ? 'table-warning' : '' }}">
                                <td class="ps-3"><strong class="font-monospace text-dark">{{ $b->bill_no }}</strong></td>
                                <td><span class="text-secondary extra-small">{{ date('d-m-Y h:i A', strtotime($b->updated_at)) }}</span></td>
                                <td><strong>{{ $b->customer_name }}</strong></td>
                                <td><span class="font-monospace text-dark">{{ $b->customer_phone ?: 'N/A' }}</span></td>
                                <td><span class="small text-secondary">{{ $b->doctor_name ?: 'Dr. Self / Consultation' }}</span></td>
                                <td class="text-center"><span class="badge bg-light text-dark border font-monospace">{{ $b->items->count() }} Items</span></td>
                                <td class="text-end"><strong class="text-success fs-6 font-monospace">₹ {{ number_format($b->net_amount, 2) }}</strong></td>
                                <td class="text-center">
                                    @if($isInactive)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold" title="Inactive for over 24 hours">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i> INACTIVE (24h+)
                                        </span>
                                        <div class="extra-small text-danger fw-semibold mt-0.5">This bill has been inactive for 24 hours.</div>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold">ACTIVE DRAFT</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap pe-3">
                                    <a href="{{ route('billing.index', ['load' => $b->id]) }}" class="btn btn-sm btn-success fw-bold me-1 px-3 shadow-sm" style="background-color: #16833B; border-color: #16833B;">
                                        <i class="bi bi-play-fill me-1"></i> Resume
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="triggerDiscardDraftModal('{{ $b->id }}', '{{ $b->bill_no }}', '{{ $b->customer_name }}', '{{ number_format($b->net_amount, 2) }}')">
                                        <i class="bi bi-trash-fill me-1"></i> Discard
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-5">
                                    <i class="bi bi-folder-x fs-1 d-block mb-2 text-secondary"></i>
                                    <strong>No Active Draft Bills</strong>
                                    <p class="small text-muted mb-0">All counter billing receipts have been finalized or completed.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($savedBills->hasPages())
            <div class="card-footer bg-white p-2.5">
                {{ $savedBills->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>

<!-- DISCARD BILL CONFIRMATION MODAL -->
<div class="modal fade" id="discardBillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Discard Active Bill</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light text-center">
                <div class="text-danger mb-3">
                    <i class="bi bi-trash3-fill" style="font-size: 3rem;"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Are you sure you want to discard this bill?</h5>
                <p class="text-muted small mb-3">
                    This bill has not been finalized and will <strong>NOT</strong> be recorded as a sale, added to sales history, or affect stock/reports.
                </p>
                <div class="bg-white p-3 rounded border text-start mb-3 shadow-sm">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted extra-small font-monospace">BILL NO:</span>
                        <strong id="discardModalBillNo" class="font-monospace text-dark"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted extra-small">CUSTOMER:</span>
                        <strong id="discardModalCustomer" class="text-dark"></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted extra-small">NET AMOUNT:</span>
                        <strong id="discardModalAmount" class="text-danger font-monospace"></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white d-flex justify-content-between">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmDiscardBtn" class="btn btn-danger btn-sm fw-bold px-4">Discard Bill</button>
            </div>
        </div>
    </div>
</div>

<script>
let activeDiscardId = null;

function triggerDiscardDraftModal(id, billNo, customer, amount) {
    activeDiscardId = id;
    document.getElementById('discardModalBillNo').innerText = billNo;
    document.getElementById('discardModalCustomer').innerText = customer;
    document.getElementById('discardModalAmount').innerText = '₹ ' + amount;

    var modal = new bootstrap.Modal(document.getElementById('discardBillModal'));
    modal.show();
}

document.getElementById('confirmDiscardBtn').addEventListener('click', function() {
    if (!activeDiscardId) return;

    window.showDavaHomeFullPageLoader('Discarding active bill...');
    fetch(`/billing/api/active-bills/${activeDiscardId}/discard`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        window.hideDavaHomeFullPageLoader();
        var modalEl = document.getElementById('discardBillModal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        if (data.success) {
            const row = document.getElementById(`draftRow_${activeDiscardId}`);
            if (row) row.remove();
            
            if (typeof updateActiveBillsBadge === 'function') {
                updateActiveBillsBadge();
            }
        } else {
            alert(data.message || 'Failed to discard bill.');
        }
    })
    .catch(err => {
        window.hideDavaHomeFullPageLoader();
        alert('Error connecting to server.');
    });
});
</script>
@endsection
