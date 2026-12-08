@extends('layouts.admin')

@section('title', 'Return Details ' . $adminReturn->return_no . ' - DAVAHOME Admin')

@push('styles')
<style>
    @media print {
        .no-print, .btn, form { display: none !important; }
        .card, .shadow-sm { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2 no-print">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Returns', 'url' => route('admin.returns.index')],
            ['label' => 'Return Details']
        ]" />
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 font-monospace fw-bold" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm mb-3 font-monospace fw-bold" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 font-monospace fw-bold" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- PAGE HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn no-print" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-dark m-0">RETURN TRANSACTION {{ $adminReturn->return_no }}</h5>
                    @if($adminReturn->return_type === 'STOCK_LOSS')
                        <span class="badge bg-amber bg-opacity-10 text-amber border border-warning px-2.5 py-1 fw-bold" style="color: #b45309; background-color: #fef3c7;">
                            <i class="bi bi-exclamation-diamond me-1"></i> STOCK LOSS / WRITE-OFF
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fw-bold">
                            <i class="bi bi-truck me-1"></i> SUPPLIER RETURN
                        </span>
                    @endif

                    @if($adminReturn->status === 'APPROVED')
                        <span class="badge bg-success text-white px-2 py-1 fw-bold">✓ APPROVED</span>
                    @elseif($adminReturn->status === 'PENDING_APPROVAL')
                        <span class="badge bg-warning text-dark px-2 py-1 fw-bold">⌛ PENDING APPROVAL</span>
                    @elseif($adminReturn->status === 'REJECTED')
                        <span class="badge bg-danger text-white px-2 py-1 fw-bold">❌ REJECTED</span>
                    @endif
                </div>
                <small class="text-muted">Recorded on {{ $adminReturn->return_date ? $adminReturn->return_date->format('d M Y') : '' }} by {{ $adminReturn->employee_name }} ({{ $adminReturn->employee_code }})</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 no-print">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> PRINT RETURN
            </button>
            <a href="{{ route('admin.returns.index') }}" class="btn btn-sm btn-secondary fw-bold">
                <i class="bi bi-arrow-left me-1"></i> Back to History
            </a>
        </div>
    </div>

    <!-- DETAILS SUMMARY CARD -->
    <div class="row g-3 mb-3">
        <div class="col-md-8 col-12">
            <div class="card border rounded-3 shadow-sm bg-white p-3 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                    <i class="bi bi-info-circle text-primary me-2"></i> TRANSACTION INFORMATION
                </h6>
                <div class="row g-2 extra-small">
                    <div class="col-sm-6">
                        <span class="text-muted d-block">STORE / OUTLET LOCATION:</span>
                        <strong class="text-dark fs-7">{{ $adminReturn->outlet->store_name ?? 'N/A' }}</strong>
                        <div class="text-muted font-monospace">{{ $adminReturn->outlet->store_code ?? '' }} • {{ $adminReturn->outlet->city ?? '' }}</div>
                    </div>

                    <div class="col-sm-6">
                        <span class="text-muted d-block">TRANSACTION TYPE & REASON:</span>
                        <strong class="text-dark fs-7">{{ $adminReturn->return_type }}</strong>
                        <div class="text-primary font-monospace fw-semibold">{{ $adminReturn->reason }}</div>
                    </div>

                    @if($adminReturn->return_type === 'SUPPLIER_RETURN')
                        <div class="col-sm-6 mt-3">
                            <span class="text-muted d-block">DISTRIBUTOR / SUPPLIER:</span>
                            <strong class="text-dark fs-7">{{ $adminReturn->supplier->name ?? 'N/A' }}</strong>
                            <div class="text-muted font-monospace">GSTIN: {{ $adminReturn->supplier->gstin ?? 'N/A' }}</div>
                        </div>

                        <div class="col-sm-6 mt-3">
                            <span class="text-muted d-block">LINKED PURCHASE INVOICE:</span>
                            @if($adminReturn->purchase)
                                <strong class="text-dark font-monospace fs-7">{{ $adminReturn->purchase->invoice_no }}</strong>
                                <div class="text-muted font-monospace">Dated: {{ $adminReturn->purchase->invoice_date }}</div>
                            @else
                                <span class="text-muted font-monospace">Unlinked / Direct Supplier Return</span>
                            @endif
                        </div>
                    @endif

                    <div class="col-12 mt-3">
                        <span class="text-muted d-block">SUBMITTER IDENTITY:</span>
                        <strong class="text-dark">{{ $adminReturn->employee_name }}</strong>
                        <span class="badge bg-light text-dark border font-monospace ms-2">{{ $adminReturn->employee_code }}</span>
                    </div>

                    @if($adminReturn->notes)
                        <div class="col-12 mt-2">
                            <span class="text-muted d-block">AUDIT NOTES / REMARKS:</span>
                            <div class="bg-light p-2 rounded border font-monospace text-dark">{{ $adminReturn->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4 col-12">
            <div class="card border rounded-3 shadow-sm bg-white p-3 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                    <i class="bi bi-calculator text-success me-2"></i> FINANCIAL SUMMARY
                </h6>
                <div class="extra-small font-monospace">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">SUBTOTAL:</span>
                        <strong class="text-dark">₹{{ number_format($adminReturn->subtotal_amount, 2) }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">TAXABLE AMOUNT:</span>
                        <strong class="text-dark">₹{{ number_format($adminReturn->taxable_amount, 2) }}</strong>
                    </div>

                    @if($adminReturn->return_type === 'SUPPLIER_RETURN')
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">CGST / SGST:</span>
                            <span class="text-dark">₹{{ number_format($adminReturn->cgst_amount + $adminReturn->sgst_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">IGST:</span>
                            <span class="text-dark">₹{{ number_format($adminReturn->igst_amount, 2) }}</span>
                        </div>
                    @else
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">ESTIMATED TAX:</span>
                            <span class="text-dark">₹{{ number_format($adminReturn->tax_amount, 2) }}</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-6">
                        <span class="fw-bold text-dark">TOTAL RETURN VALUE:</span>
                        <strong class="fw-bold {{ $adminReturn->return_type === 'STOCK_LOSS' ? 'text-amber' : 'text-success' }}" style="{{ $adminReturn->return_type === 'STOCK_LOSS' ? 'color: #d97706;' : '' }}">
                            ₹{{ number_format($adminReturn->total_amount, 2) }}
                        </strong>
                    </div>

                    @if($adminReturn->return_type === 'SUPPLIER_RETURN')
                        <div class="bg-success bg-opacity-10 border border-success rounded p-2 text-center mt-3">
                            <span class="extra-small text-muted d-block text-uppercase">EXPECTED SUPPLIER CREDIT</span>
                            <strong class="text-success fs-6">₹{{ number_format($adminReturn->expected_credit, 2) }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- ITEM DETAILS TABLE -->
    <div class="card border rounded-3 shadow-sm bg-white overflow-hidden mb-3">
        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-box-seam text-primary me-2"></i> RETURNED LINE ITEMS ({{ $adminReturn->items->count() }})
            </h6>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle extra-small mb-0">
                <thead class="bg-light text-uppercase fw-bold">
                    <tr>
                        <th>PRODUCT CODE & NAME</th>
                        <th style="width: 120px;">BATCH NO.</th>
                        <th style="width: 100px;">EXPIRY</th>
                        <th class="text-center" style="width: 80px;">QTY</th>
                        <th class="text-end" style="width: 100px;">RATE (₹)</th>
                        <th class="text-center" style="width: 70px;">GST %</th>
                        <th class="text-end" style="width: 110px;">TAXABLE (₹)</th>
                        <th class="text-end" style="width: 100px;">GST (₹)</th>
                        <th class="text-end" style="width: 110px;">LINE TOTAL (₹)</th>
                        <th>REASON</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($adminReturn->items as $item)
                        <tr>
                            <td>
                                <strong class="text-dark">{{ $item->product->name ?? 'Unknown Product' }}</strong>
                                <div class="extra-small text-muted font-monospace">{{ $item->product->product_code ?? '' }} • {{ $item->product->composition ?? '' }}</div>
                            </td>
                            <td class="font-monospace fw-bold text-primary">{{ $item->batch_no ?: 'N/A' }}</td>
                            <td class="font-monospace text-muted">{{ $item->expiry_date ? $item->expiry_date->format('d-m-Y') : 'N/A' }}</td>
                            <td class="text-center font-monospace fw-bold fs-7">{{ $item->quantity }}</td>
                            <td class="text-end font-monospace">₹{{ number_format($item->purchase_rate, 2) }}</td>
                            <td class="text-center font-monospace">{{ number_format($item->gst_rate, 1) }}%</td>
                            <td class="text-end font-monospace">₹{{ number_format($item->taxable_amount, 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹{{ number_format($item->gst_amount, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-dark fs-7">₹{{ number_format($item->total_amount, 2) }}</td>
                            <td class="text-muted">{{ $item->reason ?: $adminReturn->reason }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- APPROVAL / REJECTION WORKFLOW ACTION BOX -->
    @if($adminReturn->status === 'PENDING_APPROVAL')
        <div class="bg-warning bg-opacity-10 border border-warning rounded-3 p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 no-print">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning text-dark rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-shield-lock-fill fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">ADMIN APPROVAL REQUIRED</h6>
                    <div class="extra-small text-muted">
                        Approving will reduce batch inventory by <strong>{{ $adminReturn->items->sum('quantity') }} units</strong> and finalize tax/accounting adjustments.
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-danger fw-bold px-3" data-bs-toggle="modal" data-bs-target="#rejectModal">
                    <i class="bi bi-x-circle me-1"></i> REJECT RETURN
                </button>
                <form action="{{ route('admin.returns.approve', $adminReturn->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success fw-bold px-4" onclick="return confirm('Are you sure you want to APPROVE this return? Saleable batch inventory will be reduced automatically.')" style="background-color: #16833B !important;">
                        <i class="bi bi-check-circle-fill me-1"></i> APPROVE & REDUCE STOCK
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- AUDIT TRAIL TIMELINE -->
    <div class="card border rounded-3 shadow-sm bg-white p-3 mb-3">
        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
            <i class="bi bi-clock-history text-secondary me-2"></i> IMMUTABLE AUDIT TRAIL
        </h6>
        <div class="extra-small">
            <div class="d-flex align-items-center gap-3 mb-2">
                <span class="badge bg-primary rounded-circle p-1"><i class="bi bi-plus-lg"></i></span>
                <div>
                    <strong class="text-dark">Transaction Created & Submitted:</strong>
                    <span class="text-muted">{{ $adminReturn->created_at ? $adminReturn->created_at->format('d-m-Y H:i:s') : '' }}</span>
                    by <span class="fw-bold">{{ $adminReturn->employee_name }}</span> ({{ $adminReturn->employee_code }})
                </div>
            </div>

            @if($adminReturn->status === 'APPROVED')
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="badge bg-success rounded-circle p-1"><i class="bi bi-check-lg"></i></span>
                    <div>
                        <strong class="text-success">Return Approved & Stock Reduced:</strong>
                        <span class="text-muted">{{ $adminReturn->approved_at ? $adminReturn->approved_at->format('d-m-Y H:i:s') : '' }}</span>
                        by <span class="fw-bold">{{ $adminReturn->approver->name ?? 'Admin' }}</span>
                    </div>
                </div>
            @endif

            @if($adminReturn->status === 'REJECTED')
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="badge bg-danger rounded-circle p-1"><i class="bi bi-x-lg"></i></span>
                    <div>
                        <strong class="text-danger">Return Rejected:</strong>
                        <span class="text-muted">{{ $adminReturn->rejected_at ? $adminReturn->rejected_at->format('d-m-Y H:i:s') : '' }}</span>
                        by <span class="fw-bold">{{ $adminReturn->rejecter->name ?? 'Admin' }}</span>
                        <div class="text-danger font-monospace mt-1">Reason: {{ $adminReturn->rejection_reason }}</div>
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>

<!-- REJECTION MODAL -->
<div class="modal fade no-print" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.returns.reject', $adminReturn->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-danger text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Reject Return {{ $adminReturn->return_no }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <label class="form-label extra-small fw-bold text-dark mb-1">REJECTION REASON <span class="text-danger">*</span></label>
                <textarea name="rejection_reason" class="form-control form-control-sm" rows="3" placeholder="Provide clear reason why this return is rejected..." required></required>
                <small class="text-muted extra-small d-block mt-1">Rejecting this return will leave stock and accounting records completely unchanged.</small>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger fw-bold">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>
@endsection
