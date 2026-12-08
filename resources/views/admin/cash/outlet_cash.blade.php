@extends('layouts.admin')

@section('title', 'Outlet Cash Dashboard - ' . $outlet->store_name)

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Outlets / Stores', 'url' => route('admin.outlets.index')],
        ['label' => 'Store Cash: ' . $outlet->store_name]
    ]" />

    <!-- HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="bg-success text-white p-2.5 rounded-3 shadow-sm d-flex align-items-center justify-content-center" style="background-color: #16833B !important; width: 44px; height: 44px;">
                <i class="bi bi-bank fs-4"></i>
            </div>
            <div>
                <h5 class="fw-bold text-dark m-0">{{ $outlet->store_name }} ({{ $outlet->store_code }}) &bull; CASH MANAGEMENT</h5>
                <small class="text-muted">Location: {{ $outlet->city }}, {{ $outlet->state }} &bull; GSTIN: {{ $outlet->gstin }}</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.outlets.cash.export', ['id' => $outlet->id, 'month' => $month, 'year' => $year]) }}" class="btn btn-sm btn-outline-success font-monospace fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL (CSV)
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="admin-kpi-card border-success border-2">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-1">AVAILABLE PHYSICAL CASH</span>
                <h3 class="fw-extrabold text-success m-0 font-monospace">₹{{ number_format($availableCash, 2) }}</h3>
                <small class="text-success extra-small mt-1 d-block"><i class="bi bi-shield-check me-1"></i> Approved Balance</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-1">TODAY'S CASH SALES</span>
                <h3 class="fw-extrabold text-dark m-0 font-monospace">₹{{ number_format($collection['cash_sales'], 2) }}</h3>
                <small class="text-muted extra-small mt-1 d-block">Physical cash inflow today</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-1">TODAY'S DIGITAL SALES</span>
                <h3 class="fw-extrabold text-primary m-0 font-monospace">₹{{ number_format($collection['upi_sales'] + $collection['card_sales'], 2) }}</h3>
                <small class="text-muted extra-small mt-1 d-block">UPI: ₹{{ number_format($collection['upi_sales'], 2) }} | Card: ₹{{ number_format($collection['card_sales'], 2) }}</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card">
                <span class="text-muted extra-small uppercase fw-bold d-block mb-1">PENDING APPROVALS</span>
                <h3 class="fw-extrabold text-warning m-0 font-monospace">₹{{ number_format($pending['pending_deposits'] + $pending['pending_expenses'], 2) }}</h3>
                <small class="text-warning extra-small mt-1 d-block">Deposits: ₹{{ number_format($pending['pending_deposits'], 2) }} | Exp: ₹{{ number_format($pending['pending_expenses'], 2) }}</small>
            </div>
        </div>
    </div>

    <!-- LEDGER TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden mb-4">
        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0"><i class="bi bi-journal-text me-2 text-success"></i> Complete Outlet Cash Ledger</h6>
            <form action="{{ route('admin.outlets.cash', $outlet->id) }}" method="GET" class="d-flex gap-2">
                <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                    @for($m=1; $m<=12; $m++)
                        <option value="{{ sprintf('%02d', $m) }}" {{ $month == sprintf('%02d', $m) ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                    @endfor
                </select>
                <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="2026" {{ $year == '2026' ? 'selected' : '' }}>2026</option>
                    <option value="2025" {{ $year == '2025' ? 'selected' : '' }}>2025</option>
                </select>
            </form>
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
                        <th class="text-end">APPROVED BALANCE</th>
                        <th>USER</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerDisplay as $tx)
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
                            <td>{{ $tx->description }}</td>
                            <td class="text-end font-monospace text-success fw-bold">
                                {{ $tx->cash_in > 0 ? '₹' . number_format($tx->cash_in, 2) : '-' }}
                            </td>
                            <td class="text-end font-monospace text-danger fw-bold">
                                {{ $tx->cash_out > 0 ? '₹' . number_format($tx->cash_out, 2) : ($tx->status === 'PENDING' ? '₹' . number_format($tx->amount, 2) . ' (Pending)' : '-') }}
                            </td>
                            <td class="text-center">
                                @if($tx->status === 'APPROVED')
                                    <span class="badge bg-success text-white">APPROVED</span>
                                @elseif($tx->status === 'PENDING')
                                    <span class="badge bg-warning text-dark">PENDING</span>
                                @else
                                    <span class="badge bg-danger text-white">REJECTED</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-dark">
                                ₹{{ number_format($tx->running_balance, 2) }}
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $tx->submitter_name }}</div>
                                <small class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $tx->submitter_code }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No cash transactions recorded for {{ $outlet->store_name }} in selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
