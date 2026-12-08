@extends('layouts.app')

@section('title', 'Outlet Cash Management - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    
    <!-- HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white p-2.5 rounded-3 shadow-sm d-flex align-items-center justify-content-center" style="background-color: #16833B !important; width: 46px; height: 46px;">
                <i class="bi bi-wallet2 fs-3"></i>
            </div>
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Cash Management']
                ]" />
                <h4 class="fw-bold text-dark m-0">💰 OUTLET CASH MANAGEMENT</h4>
                <small class="text-muted">
                    Assigned Outlet: <strong>{{ $outlet->store_name }} ({{ $outlet->store_code }})</strong> &bull; Date: <strong>{{ $today }}</strong>
                </small>
            </div>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="d-flex align-items-center gap-2">
            <!-- OUTLET NOTIFICATION BELL -->
            <button type="button" class="btn btn-outline-secondary btn-sm position-relative fw-bold me-1" data-bs-toggle="modal" data-bs-target="#notificationsModal" title="Outlet Notifications Center">
                <i class="bi bi-bell-fill text-warning fs-6"></i>
                @if(isset($unreadNotifications) && $unreadNotifications->count() > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        {{ $unreadNotifications->count() }}
                    </span>
                @endif
            </button>

            <button type="button" class="btn btn-success fw-bold font-monospace btn-sm px-3" style="background-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#cashDepositModal">
                <i class="bi bi-plus-circle me-1"></i> CASH DEPOSIT
            </button>

            <button type="button" class="btn btn-warning fw-bold font-monospace text-dark btn-sm px-3" data-bs-toggle="modal" data-bs-target="#dailyExpenseModal">
                <i class="bi bi-receipt me-1"></i> 💸 DAILY EXPENSE
            </button>
            <button type="button" class="btn btn-dark fw-bold font-monospace btn-sm px-3" data-bs-toggle="modal" data-bs-target="#dailyClosingModal">
                <i class="bi bi-card-checklist me-1"></i> DAILY CLOSING
            </button>
        </div>
    </div>

    <!-- UNREAD APPROVAL / REJECTION NOTIFICATION BANNERS -->
    @if(isset($unreadNotifications) && $unreadNotifications->count() > 0)
        @foreach($unreadNotifications as $notif)
            <div class="alert {{ str_contains($notif->type, 'approved') ? 'alert-success border-success-subtle' : 'alert-danger border-danger-subtle' }} alert-dismissible fade show shadow-sm mb-3 d-flex align-items-center justify-content-between" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <div class="rounded-circle {{ str_contains($notif->type, 'approved') ? 'bg-success text-white' : 'bg-danger text-white' }} p-1.5 d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 32px; height: 32px;">
                        <i class="bi {{ str_contains($notif->type, 'approved') ? 'bi-check-lg fs-5' : 'bi-x-lg fs-5' }}"></i>
                    </div>
                    <div>
                        <div class="fw-bold extra-small text-uppercase mb-0.5" style="letter-spacing: 0.3px;">
                            {{ $notif->title }}
                        </div>
                        <div class="extra-small text-dark fw-medium" style="white-space: pre-line;">{{ $notif->message }}</div>
                    </div>
                </div>
                <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="m-0 ms-3">
                    @csrf
                    <button type="submit" class="btn btn-xs btn-outline-dark fw-bold text-nowrap px-3 py-1">Mark as Read</button>
                </form>
            </div>
        @endforeach
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i> Please fix the following submission errors:</div>
            <ul class="mb-0 ps-3 extra-small">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <style>
    /* PREMIUM KPI CARD HOVER INTERACTIONS */
    .dh-kpi-card {
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), 
                    box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), 
                    border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
        position: relative;
        outline: none;
    }

    /* 1. Available Cash Hover */
    .dh-kpi-available-cash:hover,
    .dh-kpi-available-cash:focus-visible {
        transform: translateY(-4px) !important;
        border-color: #16833B !important;
        box-shadow: 0 10px 24px rgba(22, 131, 59, 0.15), 0 0 0 1px rgba(22, 131, 59, 0.2) !important;
    }
    .dh-kpi-available-cash:hover .dh-kpi-value {
        color: #16833B !important;
        text-shadow: 0 0 12px rgba(22, 131, 59, 0.15);
    }
    .dh-kpi-available-cash:hover .dh-badge {
        background-color: #16833B !important;
        color: #ffffff !important;
        border-color: #16833B !important;
        transition: all 0.2s ease;
    }

    /* 2. Today's Collection Breakdown Hover */
    .dh-kpi-collection:hover,
    .dh-kpi-collection:focus-visible {
        transform: translateY(-4px) !important;
        border-color: #2563EB !important;
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.15), 0 0 0 1px rgba(37, 99, 235, 0.2) !important;
    }
    .dh-kpi-collection:hover .dh-icon {
        transform: scale(1.18);
        display: inline-block;
        transition: transform 0.2s ease;
    }

    /* 3. Pending Approvals Hover */
    .dh-kpi-pending:hover,
    .dh-kpi-pending:focus-visible {
        transform: translateY(-4px) !important;
        border-color: #D97706 !important;
        box-shadow: 0 10px 24px rgba(217, 119, 6, 0.15), 0 0 0 1px rgba(217, 119, 6, 0.2) !important;
    }
    .dh-kpi-pending:hover .dh-icon {
        transform: scale(1.18);
        display: inline-block;
        transition: transform 0.2s ease;
    }

    /* Focus visible accessibility */
    .dh-kpi-card:focus-visible {
        outline: 2px solid #16833B !important;
        outline-offset: 2px !important;
    }

    /* Reduced motion preference */
    @media (prefers-reduced-motion: reduce) {
        .dh-kpi-card,
        .dh-kpi-card:hover,
        .dh-kpi-card .dh-icon {
            transform: none !important;
            transition: none !important;
        }
    }
    </style>

    <!-- FINANCIAL CARDS GRID -->
    <div class="row g-3 mb-4">
        <!-- 1. AVAILABLE PHYSICAL CASH -->
        <div class="col-md-4">
            <div class="card border-success border-2 shadow-sm rounded-3 bg-white p-3 h-100 dh-kpi-card dh-kpi-available-cash" tabindex="0" style="cursor: pointer;" onclick="document.getElementById('cashLedgerSection').scrollIntoView({behavior: 'smooth'})" title="Click to view transaction ledger">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted extra-small uppercase fw-bold">AVAILABLE CASH AT OUTLET</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle extra-small dh-badge">PHYSICAL CASH</span>
                </div>
                <h2 class="fw-extrabold text-success m-0 font-monospace dh-kpi-value">₹{{ number_format($availableCash, 2) }}</h2>
                <small class="text-muted extra-small mt-1 d-block">
                    Only approved physical cash transactions contribute to this balance.
                </small>
            </div>
        </div>

        <!-- 2. TODAY'S COLLECTION BREAKDOWN -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 border h-100 dh-kpi-card dh-kpi-collection" tabindex="0" style="cursor: pointer;" onclick="window.location.href='{{ route('billing.history', ['filter' => 'today']) }}'" title="Click to view Today's Sales Collection History">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-2">TODAY'S COLLECTION BREAKDOWN</span>
                <div class="d-flex align-items-center justify-content-between extra-small mb-1">
                    <span class="text-dark"><i class="bi bi-cash-stack text-success me-1 dh-icon"></i> Cash Sales:</span>
                    <strong class="font-monospace text-success fs-7">₹{{ number_format($collection['cash_sales'], 2) }}</strong>
                </div>
                <div class="d-flex align-items-center justify-content-between extra-small mb-1">
                    <span class="text-dark"><i class="bi bi-qr-code text-primary me-1 dh-icon"></i> UPI Sales:</span>
                    <strong class="font-monospace text-primary fs-7">₹{{ number_format($collection['upi_sales'], 2) }}</strong>
                </div>
                <div class="d-flex align-items-center justify-content-between extra-small">
                    <span class="text-dark"><i class="bi bi-credit-card text-info me-1 dh-icon"></i> Card Sales:</span>
                    <strong class="font-monospace text-info fs-7">₹{{ number_format($collection['card_sales'], 2) }}</strong>
                </div>
                <div class="border-top pt-1 mt-1 d-flex align-items-center justify-content-between extra-small fw-bold">
                    <span>Total Sales Today:</span>
                    <span class="font-monospace text-dark">₹{{ number_format($collection['total_sales'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- 3. PENDING APPROVALS SUMMARY -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 border h-100 dh-kpi-card dh-kpi-pending" tabindex="0" style="cursor: pointer;" onclick="document.getElementById('cashLedgerSection').scrollIntoView({behavior: 'smooth'})" title="Click to view pending approval transactions">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-2">PENDING APPROVALS</span>
                <div class="d-flex align-items-center justify-content-between extra-small mb-1">
                    <span class="text-muted"><i class="bi bi-clock-history text-warning me-1 dh-icon"></i> Pending Deposits:</span>
                    <strong class="font-monospace text-warning fs-7">₹{{ number_format($pending['pending_deposits'], 2) }}</strong>
                </div>
                <div class="d-flex align-items-center justify-content-between extra-small mb-2">
                    <span class="text-muted"><i class="bi bi-clock-history text-danger me-1 dh-icon"></i> Pending Expenses:</span>
                    <strong class="font-monospace text-danger fs-7">₹{{ number_format($pending['pending_expenses'], 2) }}</strong>
                </div>
                <small class="text-muted extra-small border-top pt-1 d-block" style="font-size: 0.675rem;">
                    <i class="bi bi-info-circle me-1"></i> Pending amounts do NOT reduce available cash until approved by Admin.
                </small>
            </div>
        </div>
    </div>

    <!-- CASH TRANSACTION LEDGER -->
    <div id="cashLedgerSection" class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0"><i class="bi bi-journal-text me-2 text-success"></i> Outlet Cash Transaction Ledger</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>DATE</th>
                        <th>TYPE</th>
                        <th>REFERENCE</th>
                        <th>DESCRIPTION</th>
                        <th class="text-end">CASH IN</th>
                        <th class="text-end">CASH OUT</th>
                        <th class="text-center">STATUS</th>
                        <th>SUBMITTED BY</th>
                        <th class="text-center">RECEIPT</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="font-monospace">{{ $tx->transaction_date }}</td>
                            <td>
                                @if($tx->transaction_type === 'CASH_SALE')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">CASH SALE</span>
                                @elseif($tx->transaction_type === 'CASH_DEPOSIT')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">CASH DEPOSIT</span>
                                @elseif($tx->transaction_type === 'CASH_EXPENSE')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">EXPENSE</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $tx->transaction_type }}</span>
                                @endif
                            </td>
                            <td class="font-monospace fw-bold">{{ $tx->reference_no }}</td>
                            <td>
                                <div>{{ $tx->description }}</div>
                                @if($tx->expense_type)
                                    <small class="text-muted">Category: <strong>{{ $tx->expense_type }}</strong></small>
                                @endif
                                @if($tx->rejection_reason)
                                    <small class="text-danger d-block">Reason: {{ $tx->rejection_reason }}</small>
                                @endif
                            </td>
                            <td class="text-end font-monospace text-success fw-bold">
                                {{ $tx->cash_in > 0 ? '₹' . number_format($tx->cash_in, 2) : '-' }}
                            </td>
                            <td class="text-end font-monospace text-danger fw-bold">
                                {{ $tx->cash_out > 0 ? '₹' . number_format($tx->cash_out, 2) : ($tx->status === 'PENDING' ? '₹' . number_format($tx->amount, 2) . ' (Pending)' : '-') }}
                            </td>
                            <td class="text-center">
                                @if($tx->status === 'APPROVED')
                                    <span class="badge bg-success text-white py-1 px-2"><i class="bi bi-check-circle me-1"></i> APPROVED</span>
                                @elseif($tx->status === 'PENDING')
                                    <span class="badge bg-warning text-dark py-1 px-2"><i class="bi bi-hourglass-split me-1"></i> PENDING APPROVAL</span>
                                @else
                                    <span class="badge bg-danger text-white py-1 px-2"><i class="bi bi-x-circle me-1"></i> REJECTED</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $tx->submitter_name }}</div>
                                <small class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $tx->submitter_code }}</small>
                            </td>
                            <td class="text-center">
                                @if($tx->receipt_path)
                                    <a href="{{ route('pharmacist.cash.receipt', $tx->id) }}" target="_blank" class="btn btn-xs btn-outline-primary fw-bold">
                                        <i class="bi bi-paperclip me-1"></i> View Slip
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No cash transactions recorded for this outlet yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-2 border-top bg-light">
            {{ $transactions->links() }}
        </div>
    </div>

</div>

<!-- 1. CASH DEPOSIT MODAL -->
<div class="modal fade" id="cashDepositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-warning"></i> Cash Deposit Entry</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="cashDepositForm" action="{{ route('pharmacist.cash.deposit') }}" method="POST" enctype="multipart/form-data" onsubmit="handleDepositSubmit(this)">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">DEPOSIT AMOUNT (₹) *</label>
                        <input type="number" step="0.01" name="amount" class="form-control form-control-sm font-monospace fs-6 text-success fw-bold" placeholder="e.g. 5000.00" value="{{ old('amount') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">DEPOSIT DATE</label>
                        <input type="text" class="form-control form-control-sm font-monospace bg-light" value="{{ $today }}" readonly>
                    </div>


                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">DEPOSIT RECEIPT UPLOAD (ATM Slip / Bank Deposit Receipt) *</label>
                        <input type="file" name="receipt" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf,.webp" required>
                        <small class="text-muted d-block mt-0.5" style="font-size: 0.65rem;">Accepted formats: JPG, PNG, WEBP, PDF (Max 10MB)</small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">NOTES / BANK DETAILS</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="e.g. Deposited in SBI A/C 38290XXXXXX via ATM counter...">{{ old('notes') }}</textarea>
                    </div>

                    <div class="alert alert-warning border-warning extra-small p-2 m-0 mt-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Note:</strong> Submitted deposit enters <strong>PENDING APPROVAL</strong> state. Available Cash will reduce ONLY after Admin approves.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="submitDepositBtn" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Submit Deposit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. DAILY EXPENSE MODAL -->
<div class="modal fade" id="dailyExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-receipt me-2 text-warning"></i> Daily Expense Entry</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pharmacist.cash.expense') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">EXPENSE TYPE *</label>
                        <select name="expense_type" class="form-select form-select-sm" required>
                            <option value="Electricity">Electricity</option>
                            <option value="Courier">Courier</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Stationery">Stationery</option>
                            <option value="Petty Cash">Petty Cash</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Tea/Water">Tea/Water</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">EXPENSE AMOUNT (₹) *</label>
                        <input type="number" step="0.01" name="amount" class="form-control form-control-sm font-monospace fs-6 text-danger fw-bold" placeholder="e.g. 1200.00" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">EXPENSE DATE</label>
                        <input type="text" class="form-control form-control-sm font-monospace bg-light" value="{{ $today }}" readonly>
                    </div>


                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">BILL / RECEIPT UPLOAD *</label>
                        <input type="file" name="receipt" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">DESCRIPTION</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="e.g. Paid cash for outlet office cleaning..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold text-dark px-4">Submit Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. DAILY CASH CLOSING MODAL -->
<div class="modal fade" id="dailyClosingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-card-checklist me-2 text-warning"></i> Daily Cash Closing Count</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pharmacist.cash.closing') }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">EXPECTED SYSTEM CASH (₹)</label>
                        <input type="text" class="form-control form-control-sm font-monospace bg-light text-success fw-bold" value="₹{{ number_format($availableCash, 2) }}" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted mb-1">ACTUAL PHYSICAL CASH COUNT (₹) *</label>
                        <input type="number" step="0.01" name="physical_cash" class="form-control form-control-sm font-monospace fs-6 fw-bold" placeholder="e.g. 18500.00" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">REASON FOR DIFFERENCE (IF ANY)</label>
                        <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="Describe reason if physical cash count does not match expected cash..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark btn-sm fw-bold px-4">Record Daily Closing</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- OUTLET NOTIFICATIONS CENTER MODAL -->
<div class="modal fade" id="notificationsModal" tabindex="-1" aria-labelledby="notificationsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-dark text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-bell-fill text-warning fs-5"></i>
                    <h6 class="modal-title fw-bold m-0" id="notificationsModalLabel">
                        Outlet Notifications Center — {{ $outlet->store_name }} ({{ $outlet->store_code }})
                    </h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @if(isset($unreadNotifications) && $unreadNotifications->count() > 0)
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                        <span class="badge bg-danger px-2.5 py-1.5 fs-7">{{ $unreadNotifications->count() }} Unread Notifications</span>
                        <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-outline-secondary fw-bold">Mark All as Read</button>
                        </form>
                    </div>
                @endif

                @if(isset($notifications) && $notifications->count() > 0)
                    <div class="list-group list-group-flush">
                        @foreach($notifications as $n)
                            <div class="list-group-item px-3 py-3 rounded-2 mb-2 border {{ $n->is_read ? 'bg-light opacity-75' : 'bg-white shadow-sm border-primary-subtle' }}">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold extra-small text-uppercase mb-1">
                                            <i class="bi {{ str_contains($n->type, 'approved') ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} me-1"></i>
                                            {{ $n->title }}
                                        </div>
                                        <div class="text-dark extra-small mb-1.5" style="white-space: pre-line;">{{ $n->message }}</div>
                                        <small class="text-muted font-monospace extra-small" style="font-size: 0.68rem;">
                                            <i class="bi bi-clock me-1"></i> {{ $n->created_at ? $n->created_at->diffForHumans() : 'Recently' }}
                                        </small>
                                    </div>
                                    @if(!$n->is_read)
                                        <form action="{{ route('notifications.read', $n->id) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-success fw-bold text-nowrap">Mark Read</button>
                                        </form>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary extra-small">Read</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-bell-slash fs-2 d-block mb-2 text-secondary"></i>
                        No notifications recorded for {{ $outlet->store_name }}.
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function handleDepositSubmit(form) {
    const btn = form.querySelector('#submitDepositBtn') || form.querySelector('button[type="submit"]');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Submitting...';
    }
}
</script>

@endsection
