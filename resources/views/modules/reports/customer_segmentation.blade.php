@extends('layouts.app')

@section('title', 'Customer Segmentation Report - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-pie-chart-fill text-success me-2"></i> Customer Segmentation Performance Report</h4>
            <p class="text-muted small mb-0">Sales revenue, member counts, outstanding balances, and last purchase date by Customer Group and Tag.</p>
        </div>
        <a href="{{ route('masters.customers') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Customer Analytics
        </a>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="card dh-card mb-4 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.customer-segmentation') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label extra-small uppercase text-muted fw-bold mb-1">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm fw-semibold" value="{{ $startDate ? $startDate->format('Y-m-d') : '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label extra-small uppercase text-muted fw-bold mb-1">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm fw-semibold" value="{{ $endDate ? $endDate->format('Y-m-d') : '' }}">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-success fw-bold w-100">
                        <i class="bi bi-filter me-1"></i> Filter Report
                    </button>
                    <a href="{{ route('reports.customer-segmentation') }}" class="btn btn-sm btn-light border w-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- REPORT TABLE -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark"><i class="bi bi-table me-2 text-success"></i> Segmentation Summary Breakdown</h6>
            <span class="badge bg-secondary-subtle text-secondary border">{{ count($segmentationData) }} Segment Entities</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Classification Type</th>
                            <th>Segment Name</th>
                            <th class="text-center">Total Customers</th>
                            <th class="text-center">Active Customers</th>
                            <th class="text-end">Total Sales (₹)</th>
                            <th class="text-end">Total Outstanding (₹)</th>
                            <th class="text-center">Last Purchase Date</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($segmentationData as $item)
                            <tr>
                                <td>
                                    @if($item['type'] === 'Group')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-folder-fill me-1"></i> GROUP</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-tag-fill me-1"></i> TAG</span>
                                    @endif
                                </td>
                                <td><strong class="text-dark fs-6">{{ $item['name'] }}</strong></td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $item['total_customers'] }}</td>
                                <td class="text-center font-monospace fw-bold text-success">{{ $item['active_customers'] }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($item['total_sales'], 2) }}</td>
                                <td class="text-end font-monospace fw-semibold text-danger">₹ {{ number_format($item['total_outstanding'], 2) }}</td>
                                <td class="text-center small">{{ $item['last_purchase_date'] }}</td>
                                <td class="text-center">
                                    @if($item['status'] === 'ACTIVE' || $item['status'] === 'active')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">INACTIVE</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No groups or tags found in segmentation report.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
