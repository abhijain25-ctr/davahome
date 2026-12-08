@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Tally XML Accounting Export</h1>
            <p class="text-muted small mb-0">Tally XML generated for offline accounting handoff.</p>
        </div>
        <div>
            <button type="button" class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#ledgerMappingModal">
                <i class="bi bi-gear me-1"></i> Configure Ledger Mappings
            </button>
            <a href="{{ route('admin.tally.history') }}" class="btn btn-secondary">
                <i class="bi bi-clock-history me-1"></i> Export History
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Export Configuration & Filters -->
        <div class="col-lg-5 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0 fw-bold"><i class="bi bi-funnel me-2 text-primary"></i>Export Parameters</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.tally.generate') }}" method="POST" id="tallyExportForm">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold">From Date</label>
                                <input type="date" class="form-control" name="from_date" id="from_date" value="{{ $fromDate }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">To Date</label>
                                <input type="date" class="form-control" name="to_date" id="to_date" value="{{ $toDate }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Outlet Filter</label>
                            <select class="form-select" name="outlet_id" id="outlet_id">
                                <option value="">-- All Outlets (Consolidated) --</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}" {{ $outletId == $o->id ? 'selected' : '' }}>
                                        {{ $o->name }} ({{ $o->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Transaction Type</label>
                            <select class="form-select" name="transaction_type" id="transaction_type">
                                <option value="">All Transactions (Sales, Returns, Purchases, Receipts, Payments, Expenses)</option>
                                <option value="sales" {{ ($filters['transaction_type'] ?? '') == 'sales' ? 'selected' : '' }}>Sales Invoices</option>
                                <option value="sales_returns" {{ ($filters['transaction_type'] ?? '') == 'sales_returns' ? 'selected' : '' }}>Sales Returns (Credit Notes)</option>
                                <option value="purchases" {{ ($filters['transaction_type'] ?? '') == 'purchases' ? 'selected' : '' }}>Purchase Invoices</option>
                                <option value="purchase_returns" {{ ($filters['transaction_type'] ?? '') == 'purchase_returns' ? 'selected' : '' }}>Purchase Returns (Debit Notes)</option>
                                <option value="customer_receipts" {{ ($filters['transaction_type'] ?? '') == 'customer_receipts' ? 'selected' : '' }}>Customer Receipts</option>
                                <option value="supplier_payments" {{ ($filters['transaction_type'] ?? '') == 'supplier_payments' ? 'selected' : '' }}>Supplier Payments</option>
                                <option value="expenses" {{ ($filters['transaction_type'] ?? '') == 'expenses' ? 'selected' : '' }}>Approved Expenses</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_duplicate" value="1" id="allow_duplicate">
                                <label class="form-check-label text-muted small" for="allow_duplicate">
                                    Allow re-exporting previously exported transactions
                                </label>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-outline-primary" id="btnValidatePreview">
                                <i class="bi bi-shield-check me-1"></i> Validate & Refresh Preview
                            </button>
                            <button type="submit" class="btn btn-success btn-lg" id="btnGenerateXml" {{ !$validation['valid'] ? 'disabled' : '' }}>
                                <i class="bi bi-download me-1"></i> Generate Tally XML
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Export Summary Preview -->
        <div class="col-lg-7 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold"><i class="bi bi-pie-chart me-2 text-primary"></i>Validation & Summary Preview</h5>
                    <span class="badge {{ $validation['valid'] ? 'bg-success' : 'bg-danger' }} fs-6" id="badgeValidationStatus">
                        {{ $validation['valid'] ? 'VALIDATION PASS' : 'VALIDATION FAIL' }}
                    </span>
                </div>
                <div class="card-body">
                    @if(!empty($validation['errors']))
                        <div class="alert alert-danger">
                            <h6 class="fw-bold"><i class="bi bi-x-circle-fill me-2"></i>Validation Errors:</h6>
                            <ul class="mb-0 small">
                                @foreach($validation['errors'] as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(!empty($validation['warnings']))
                        <div class="alert alert-warning">
                            <h6 class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Warnings:</h6>
                            <ul class="mb-0 small">
                                @foreach($validation['warnings'] as $warn)
                                    <li>{{ $warn }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row text-center mb-4">
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded">
                                <span class="text-muted small d-block">Total Vouchers</span>
                                <span class="h4 fw-bold text-dark" id="txtTotalVouchers">{{ $validation['summary']['total_transactions'] }}</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded">
                                <span class="text-muted small d-block">Total Amount</span>
                                <span class="h4 fw-bold text-success" id="txtTotalValue">₹{{ number_format($validation['summary']['total_value'], 2) }}</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded">
                                <span class="text-muted small d-block">Total Output Tax</span>
                                <span class="h4 fw-bold text-primary" id="txtTotalGst">₹{{ number_format(($validation['summary']['gst_totals']['cgst'] + $validation['summary']['gst_totals']['sgst'] + $validation['summary']['gst_totals']['igst']), 2) }}</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded">
                                <span class="text-muted small d-block">Duplicates</span>
                                <span class="h4 fw-bold text-warning" id="txtDuplicateCount">{{ $validation['summary']['duplicate_count'] }}</span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 border-bottom pb-2">Transaction Type Breakdown</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Transaction Category</th>
                                    <th>Voucher Type</th>
                                    <th class="text-end">Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Sales Invoices</td>
                                    <td><span class="badge bg-primary">Sales</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['sales'] }}</td>
                                </tr>
                                <tr>
                                    <td>Sales Returns</td>
                                    <td><span class="badge bg-info text-dark">Credit Note</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['sales_returns'] }}</td>
                                </tr>
                                <tr>
                                    <td>Purchase Invoices</td>
                                    <td><span class="badge bg-secondary">Purchase</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['purchases'] }}</td>
                                </tr>
                                <tr>
                                    <td>Purchase Returns</td>
                                    <td><span class="badge bg-warning text-dark">Debit Note</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['purchase_returns'] }}</td>
                                </tr>
                                <tr>
                                    <td>Customer Receipts</td>
                                    <td><span class="badge bg-success">Receipt</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['customer_receipts'] }}</td>
                                </tr>
                                <tr>
                                    <td>Supplier Payments</td>
                                    <td><span class="badge bg-dark">Payment</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['supplier_payments'] }}</td>
                                </tr>
                                <tr>
                                    <td>Approved Expenses</td>
                                    <td><span class="badge bg-danger">Payment</span></td>
                                    <td class="text-end fw-bold">{{ $validation['summary']['counts']['expenses'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold mb-2 border-bottom pb-2">GST Ledger Summary</h6>
                    <div class="row g-2 text-muted small">
                        <div class="col-4">CGST Total: <strong class="text-dark">₹{{ number_format($validation['summary']['gst_totals']['cgst'], 2) }}</strong></div>
                        <div class="col-4">SGST Total: <strong class="text-dark">₹{{ number_format($validation['summary']['gst_totals']['sgst'], 2) }}</strong></div>
                        <div class="col-4">IGST Total: <strong class="text-dark">₹{{ number_format($validation['summary']['gst_totals']['igst'], 2) }}</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Export Batches Table -->
    <div class="card shadow-sm border-0 mt-2">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Export Batches</h5>
            <a href="{{ route('admin.tally.history') }}" class="btn btn-sm btn-outline-secondary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Batch No</th>
                            <th>Date Range</th>
                            <th>Outlet</th>
                            <th>Vouchers</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Checksum</th>
                            <th>Generated At</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBatches as $b)
                            <tr>
                                <td class="fw-bold text-primary">{{ $b->batch_number }}</td>
                                <td>{{ $b->from_date->format('d/m/Y') }} - {{ $b->to_date->format('d/m/Y') }}</td>
                                <td>{{ $b->outlet ? $b->outlet->name : 'All Outlets' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $b->transaction_count }}</span></td>
                                <td class="fw-bold text-success">₹{{ number_format($b->total_value, 2) }}</td>
                                <td><span class="badge bg-success">{{ $b->status }}</span></td>
                                <td><code class="small" title="{{ $b->checksum }}">{{ substr($b->checksum, 0, 10) }}...</code></td>
                                <td>{{ $b->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.tally.download', $b->id) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-download me-1"></i> XML
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">No export batches generated yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Ledger Mapping Modal -->
<div class="modal fade" id="ledgerMappingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.tally.mappings') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-gear-fill me-2 text-primary"></i>Configure Tally Ledger Naming Mappings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" data-bs-target="#ledgerMappingModal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Specify exact Tally ledger names corresponding to DavaHome accounting accounts.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sales Ledger</label>
                            <input type="text" class="form-control" name="mappings[sales_ledger]" value="{{ $mappings['sales_ledger'] ?? 'Sales Account' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sales Return Ledger</label>
                            <input type="text" class="form-control" name="mappings[sales_return_ledger]" value="{{ $mappings['sales_return_ledger'] ?? 'Sales Return Account' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Purchase Ledger</label>
                            <input type="text" class="form-control" name="mappings[purchase_ledger]" value="{{ $mappings['purchase_ledger'] ?? 'Purchase Account' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Purchase Return Ledger</label>
                            <input type="text" class="form-control" name="mappings[purchase_return_ledger]" value="{{ $mappings['purchase_return_ledger'] ?? 'Purchase Return Account' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">CGST Output Ledger</label>
                            <input type="text" class="form-control" name="mappings[cgst_output_ledger]" value="{{ $mappings['cgst_output_ledger'] ?? 'Output CGST' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">SGST Output Ledger</label>
                            <input type="text" class="form-control" name="mappings[sgst_output_ledger]" value="{{ $mappings['sgst_output_ledger'] ?? 'Output SGST' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">IGST Output Ledger</label>
                            <input type="text" class="form-control" name="mappings[igst_output_ledger]" value="{{ $mappings['igst_output_ledger'] ?? 'Output IGST' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">CGST Input Ledger</label>
                            <input type="text" class="form-control" name="mappings[cgst_input_ledger]" value="{{ $mappings['cgst_input_ledger'] ?? 'Input CGST' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">SGST Input Ledger</label>
                            <input type="text" class="form-control" name="mappings[sgst_input_ledger]" value="{{ $mappings['sgst_input_ledger'] ?? 'Input SGST' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">IGST Input Ledger</label>
                            <input type="text" class="form-control" name="mappings[igst_input_ledger]" value="{{ $mappings['igst_input_ledger'] ?? 'Input IGST' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Cash Account Ledger</label>
                            <input type="text" class="form-control" name="mappings[cash_ledger]" value="{{ $mappings['cash_ledger'] ?? 'Cash Account' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Bank Account Ledger</label>
                            <input type="text" class="form-control" name="mappings[bank_ledger]" value="{{ $mappings['bank_ledger'] ?? 'Bank Account' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Debtors (Customers) Group</label>
                            <input type="text" class="form-control" name="mappings[debtors_ledger]" value="{{ $mappings['debtors_ledger'] ?? 'Sundry Debtors' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Creditors (Suppliers) Group</label>
                            <input type="text" class="form-control" name="mappings[creditors_ledger]" value="{{ $mappings['creditors_ledger'] ?? 'Sundry Creditors' }}" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">General Expense Ledger</label>
                            <input type="text" class="form-control" name="mappings[expense_ledger]" value="{{ $mappings['expense_ledger'] ?? 'General Expenses' }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Ledger Mappings</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
