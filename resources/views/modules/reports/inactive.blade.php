@extends('layouts.app')

@section('title', 'Customers Report - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    <x-breadcrumb :items="[
        ['label' => 'Reports & Logs', 'url' => route('reports.index')],
        ['label' => 'Customer Reports', 'url' => route('reports.customer-hub')],
        ['label' => 'Inactive Customers']
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2.5 rounded-3 border bg-warning-subtle text-dark">
                <i class="bi bi-person-x-fill fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">CUSTOMERS</h4>
                <p class="text-muted small mb-0">Inactive Customer Report & Customer Reactivation Analytics</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.inactive-customers.export', request()->query()) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
        </div>
    </div>

    <!-- 4 DYNAMIC SUMMARY KPI CARDS -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-secondary border-4">
                <small class="text-muted extra-small uppercase fw-bold">TOTAL REGISTERED CUSTOMERS</small>
                <h3 class="fw-extrabold font-monospace text-dark mb-0">{{ number_format($totalCustomers) }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-success border-4">
                <small class="text-success extra-small uppercase fw-bold"><i class="bi bi-check-circle me-1"></i> ACTIVE CUSTOMERS</small>
                <h3 class="fw-extrabold font-monospace text-success mb-0">{{ number_format($activeCount) }}</h3>
                <small class="extra-small text-muted">Purchased within selected period</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-warning border-4">
                <small class="text-dark extra-small uppercase fw-bold"><i class="bi bi-exclamation-triangle me-1"></i> INACTIVE CUSTOMERS</small>
                <h3 class="fw-extrabold font-monospace text-dark mb-0">{{ number_format($inactiveCount) }}</h3>
                <small class="extra-small text-muted">No purchases in selected period</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-danger border-4">
                <small class="text-danger extra-small uppercase fw-bold"><i class="bi bi-person-slash me-1"></i> NEVER PURCHASED</small>
                <h3 class="fw-extrabold font-monospace text-danger mb-0">{{ number_format($neverPurchasedCount) }}</h3>
                <small class="extra-small text-muted">0 completed sales recorded</small>
            </div>
        </div>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="card border-0 shadow-sm bg-white mb-3 p-3 rounded-3 border">
        <form method="GET" action="{{ route('reports.inactive-customers') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">INACTIVE FOR</label>
                <select name="preset" class="form-select form-select-sm fw-bold border-warning">
                    <option value="1_month" {{ $preset === '1_month' ? 'selected' : '' }}>1 Month (30 Days)</option>
                    <option value="2_months" {{ $preset === '2_months' ? 'selected' : '' }}>2 Months (60 Days)</option>
                    <option value="3_months" {{ $preset === '3_months' ? 'selected' : '' }}>3 Months (90 Days)</option>
                    <option value="6_months" {{ $preset === '6_months' ? 'selected' : '' }}>6 Months (180 Days)</option>
                    <option value="9_months" {{ $preset === '9_months' ? 'selected' : '' }}>9 Months (270 Days)</option>
                    <option value="12_months" {{ $preset === '12_months' ? 'selected' : '' }}>12 Months (365 Days)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">CUSTOMER STATUS</label>
                <select name="status" class="form-select form-select-sm fw-bold border-warning">
                    <option value="Inactive" {{ $statusFilter === 'Inactive' ? 'selected' : '' }}>Inactive & Never Purchased (Default)</option>
                    <option value="Never Purchased" {{ $statusFilter === 'Never Purchased' ? 'selected' : '' }}>Never Purchased Only</option>
                    <option value="Active" {{ $statusFilter === 'Active' ? 'selected' : '' }}>Active Customers Only</option>
                    <option value="All" {{ $statusFilter === 'All' ? 'selected' : '' }}>All Customers</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">SEARCH CUSTOMER NAME / MOBILE</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="e.g. Jonty / 9876543210" value="{{ $search }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold w-100" style="background-color: #F4B400; border-color: #F4B400;">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
                <a href="{{ route('reports.inactive-customers') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card border-0 shadow-sm bg-white rounded-3 border">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark font-monospace extra-small">
                        <tr>
                            <th>CUSTOMER ID</th>
                            <th>CUSTOMER NAME</th>
                            <th>MOBILE NUMBER</th>
                            <th>LAST PURCHASE DATE</th>
                            <th class="text-center">DAYS SINCE LAST PURCHASE</th>
                            <th class="text-center">TOTAL BILLS</th>
                            <th class="text-end">TOTAL PURCHASES (₹)</th>
                            <th>LAST BILL NUMBER</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-center">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customersList as $row)
                            <tr>
                                <td class="font-monospace fw-bold text-dark">{{ $row->customer_code }}</td>
                                <td><strong class="text-dark">{{ $row->name }}</strong></td>
                                <td class="font-monospace">{{ $row->phone }}</td>
                                <td>
                                    @if($row->status === 'NEVER PURCHASED')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Never Purchased</span>
                                    @else
                                        <span class="font-monospace text-dark">{{ $row->last_bill_date_formatted }}</span>
                                    @endif
                                </td>
                                <td class="text-center font-monospace fw-bold {{ $row->status === 'NEVER PURCHASED' ? 'text-muted' : 'text-warning' }}">
                                    {{ $row->days_inactive_text }}
                                </td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $row->total_bills }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->total_purchase, 2) }}</td>
                                <td class="font-monospace text-muted">{{ $row->last_bill_no }}</td>
                                <td class="text-center">
                                    @if($row->status === 'INACTIVE')
                                        <span class="badge bg-warning text-dark">Inactive</span>
                                    @elseif($row->status === 'NEVER PURCHASED')
                                        <span class="badge bg-danger text-white">Never Purchased</span>
                                    @else
                                        <span class="badge bg-success text-white">Active</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('billing.history', ['search' => $row->phone]) }}" class="btn btn-sm btn-outline-primary py-0 px-2 font-monospace extra-small fw-bold">
                                        <i class="bi bi-clock-history me-1"></i> VIEW HISTORY
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4 font-monospace">No inactive customers found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
