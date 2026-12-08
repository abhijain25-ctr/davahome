@extends('layouts.app')

@section('title', 'Franchise Ledger - ' . $outlet->store_name)

@section('content')
<div class="container-fluid px-4 py-3">

    <!-- HEADER & BREADCRUMB -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <div class="mb-1">
                <a href="{{ route('admin.franchise.index') }}" class="text-decoration-none text-muted small">
                    <i class="bi bi-arrow-left me-1"></i> Back to Franchise Registry
                </a>
            </div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-journal-text text-primary me-2"></i> {{ $outlet->store_name }} — Financial Ledger
            </h4>
            <span class="badge bg-secondary mt-1">{{ $outlet->franchise_code }}</span>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#calcSettlementModal">
                <i class="bi bi-calculator me-1"></i> Generate Settlement
            </button>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- LEDGER ENTRIES -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Append-Only Financial Ledger</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Reference</th>
                                    <th class="text-end">Amount (₹)</th>
                                    <th class="text-end">Balance After (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ledgers as $entry)
                                    <tr>
                                        <td>{{ $entry->created_at->format('d M Y, H:i') }}</td>
                                        <td>
                                            @if($entry->type === 'ROYALTY_DEBIT')
                                                <span class="badge bg-danger">DEBIT</span>
                                            @elseif($entry->type === 'PAYMENT_RECEIVED')
                                                <span class="badge bg-success">PAYMENT</span>
                                            @else
                                                <span class="badge bg-info">{{ $entry->type }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small fw-bold">{{ $entry->reason }}</div>
                                            <div class="text-muted extra-small">{{ $entry->reference_type }} #{{ $entry->reference_id }}</div>
                                        </td>
                                        <td class="text-end fw-bold {{ $entry->type === 'PAYMENT_RECEIVED' ? 'text-success' : 'text-danger' }}">
                                            {{ $entry->type === 'PAYMENT_RECEIVED' ? '-' : '+' }}₹{{ number_format($entry->amount, 2) }}
                                        </td>
                                        <td class="text-end fw-bold">₹{{ number_format($entry->balance_after, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No ledger transactions recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- SETTLEMENTS & QUICK PAYMENT -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Period Settlements</h5>
                </div>
                <div class="card-body p-3">
                    @forelse($settlements as $st)
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark">{{ $st->period_name }}</span>
                                <span class="badge {{ $st->status === 'PAID' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $st->status }}</span>
                            </div>
                            <div class="small text-muted mb-2">
                                Sales Base: ₹{{ number_format($st->eligible_sales_base, 2) }} | Rate: {{ $st->royalty_rate_applied }}%
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2">
                                <div>
                                    <span class="small text-muted">Payable:</span>
                                    <strong class="text-dark">₹{{ number_format($st->total_payable, 2) }}</strong>
                                </div>
                                <div>
                                    <span class="small text-muted">Due:</span>
                                    <strong class="text-danger">₹{{ number_format($st->outstanding_amount, 2) }}</strong>
                                </div>
                            </div>
                            @if($st->outstanding_amount > 0)
                                <form action="{{ route('admin.franchise.settlement.payment', $st->id) }}" method="POST" class="mt-3">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" name="amount" class="form-control" value="{{ $st->outstanding_amount }}" max="{{ $st->outstanding_amount }}" required>
                                        <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small text-center my-3">No settlements generated yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CALCULATE SETTLEMENT MODAL -->
<div class="modal fade" id="calcSettlementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.franchise.settlement.calculate', $outlet->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Generate Period Royalty Settlement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold">Period Name / Code</label>
                        <input type="text" name="period_name" class="form-control" value="{{ date('Y-m') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Start Date</label>
                        <input type="date" name="period_start" class="form-control" value="{{ date('Y-m-01') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">End Date</label>
                        <input type="date" name="period_end" class="form-control" value="{{ date('Y-m-t') }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Calculate & Generate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
