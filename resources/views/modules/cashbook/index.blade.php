@extends('layouts.app')

@section('title', 'Cashbook Management - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white p-3 rounded-3 shadow-sm" style="background-color: #2E7D32 !important;">
                <i class="bi bi-journal-bookmark-fill fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 text-dark">Pharmacy Cashbook Register</h4>
                <p class="text-muted small mb-0">Track cash sales, deposits, expenses, withdrawals, and closing balances.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newCashEntryModal">
                <i class="bi bi-plus-circle me-1"></i> Add Cash Entry
            </button>
            <a href="{{ route('cashbook.export', request()->query()) }}" class="btn btn-outline-success fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
        </div>
    </div>

    <!-- METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-success">
                <div class="card-body p-3">
                    <span class="text-muted small uppercase fw-bold d-block">Today's Counter Cash Sales</span>
                    <h3 class="fw-bold text-success font-monospace m-0">₹ {{ number_format($cashSalesToday, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-primary">
                <div class="card-body p-3">
                    <span class="text-muted small uppercase fw-bold d-block">Total Cash Received (In)</span>
                    <h3 class="fw-bold text-primary font-monospace m-0">₹ {{ number_format($totalCashIn, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-danger">
                <div class="card-body p-3">
                    <span class="text-muted small uppercase fw-bold d-block">Total Cash Paid Out</span>
                    <h3 class="fw-bold text-danger font-monospace m-0">₹ {{ number_format($totalCashOut, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-warning">
                <div class="card-body p-3">
                    <span class="text-muted small uppercase fw-bold d-block">Net Cash Balance</span>
                    <h3 class="fw-bold text-dark font-monospace m-0">₹ {{ number_format($netClosingCash, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER CARD -->
    <div class="card dh-card mb-4 shadow-sm">
        <div class="card-body p-3 bg-light">
            <form action="{{ route('cashbook.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Transaction Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All Transactions</option>
                        <option value="deposit" {{ $type === 'deposit' ? 'selected' : '' }}>Deposit / Cash In</option>
                        <option value="expense" {{ $type === 'expense' ? 'selected' : '' }}>Expense</option>
                        <option value="withdrawal" {{ $type === 'withdrawal' ? 'selected' : '' }}>Withdrawal</option>
                        <option value="adjustment" {{ $type === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                    </select>
                </div>
                <div class="col-md-3 mt-4">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">Filter Register</button>
                </div>
            </form>
        </div>
    </div>

    <!-- CASHBOOK TABLE -->
    <div class="card dh-card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Reference No</th>
                            <th>Description</th>
                            <th class="text-end">Cash In (₹)</th>
                            <th class="text-end">Cash Out (₹)</th>
                            <th class="text-end">Running Balance (₹)</th>
                            <th>Created By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $e)
                            <tr>
                                <td>{{ date('d-m-Y', strtotime($e->entry_date)) }}</td>
                                <td>
                                    <span class="badge {{ in_array($e->type, ['deposit', 'sale', 'adjustment']) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} border">
                                        {{ strtoupper($e->type) }}
                                    </span>
                                </td>
                                <td><span class="font-monospace text-muted">{{ $e->reference_no ?? 'N/A' }}</span></td>
                                <td><strong>{{ $e->description }}</strong></td>
                                <td class="text-end text-success font-monospace">₹ {{ number_format($e->cash_in, 2) }}</td>
                                <td class="text-end text-danger font-monospace">₹ {{ number_format($e->cash_out, 2) }}</td>
                                <td class="text-end fw-bold text-dark font-monospace">₹ {{ number_format($e->running_balance, 2) }}</td>
                                <td><span class="small text-secondary">{{ $e->creator->name ?? 'System' }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No cashbook transactions recorded for selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD CASH ENTRY MODAL -->
<div class="modal fade" id="newCashEntryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('cashbook.store') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-journal-plus me-2"></i> Record Cash Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Date</label>
                    <input type="date" name="entry_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Transaction Type</label>
                    <select name="type" class="form-select" required>
                        <option value="expense">Expense / Cash Paid</option>
                        <option value="deposit">Deposit / Cash Added</option>
                        <option value="withdrawal">Withdrawal</option>
                        <option value="adjustment">Cash Adjustment</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Description / Purpose</label>
                    <input type="text" name="description" class="form-control" placeholder="e.g. Petty cash expense / Electricity bill" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Amount (₹)</label>
                    <input type="number" name="amount" class="form-control" placeholder="Amount in ₹" min="0.01" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Reference No (Optional)</label>
                    <input type="text" name="reference_no" class="form-control" placeholder="e.g. Receipt / Bill / Voucher No.">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">Save Cash Entry</button>
            </div>
        </form>
    </div>
</div>
@endsection
