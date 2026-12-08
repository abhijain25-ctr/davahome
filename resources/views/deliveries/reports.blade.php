@extends('layouts.app')

@section('title', 'Delivery Reports — DavaHome ERP')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-file-earmark-bar-graph text-emerald-600 me-2"></i>Home Delivery Reports & Analytics</h4>
            <p class="text-muted small mb-0">Delivery registers, rider performance audits & COD collection reconciliations</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('deliveries.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Delivery Center</a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('deliveries.reports') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-0">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-0">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                @if(Auth::user()->isAdmin())
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-0">Outlet</label>
                    <select name="outlet_id" class="form-select form-select-sm">
                        <option value="">All Chain Outlets</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ $selectedOutletId == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->store_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-3 d-flex align-items-end gap-1 mt-3">
                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i>Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reports Nav Tabs -->
    <ul class="nav nav-tabs mb-3" id="reportTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-semibold" id="register-tab" data-bs-toggle="tab" data-bs-target="#register" type="button"><i class="bi bi-journal-text me-1"></i>Delivery Register</button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" id="rider-tab" data-bs-toggle="tab" data-bs-target="#rider" type="button"><i class="bi bi-person-badge me-1"></i>Rider Performance</button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" id="outlet-tab" data-bs-toggle="tab" data-bs-target="#outlet" type="button"><i class="bi bi-shop me-1"></i>Outlet Summary</button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" id="cod-tab" data-bs-toggle="tab" data-bs-target="#cod" type="button"><i class="bi bi-cash-stack me-1"></i>COD Collections</button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold text-danger" id="failed-tab" data-bs-toggle="tab" data-bs-target="#failed" type="button"><i class="bi bi-exclamation-triangle me-1"></i>Failed Deliveries</button>
        </li>
    </ul>

    <div class="tab-content" id="reportTabsContent">
        <!-- 1. Delivery Register -->
        <div class="tab-pane fade show active" id="register" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                            <thead class="table-light text-uppercase text-muted small">
                                <tr>
                                    <th class="ps-3">Order #</th>
                                    <th>Outlet</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th>Rider</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($deliveries as $d)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $d->order_number }}</td>
                                    <td>{{ $d->outlet->store_name ?? 'Outlet' }}</td>
                                    <td>{{ $d->customer->name ?? 'Customer' }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format($d->total_amount, 2) }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $d->payment_status }}</span></td>
                                    <td>{{ $d->rider->name ?? 'Unassigned' }}</td>
                                    <td><span class="badge {{ $d->status_badge }}">{{ $d->status }}</span></td>
                                    <td class="small text-muted">{{ $d->created_at->format('d M Y H:i') }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">No delivery records found for selected period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Rider Performance -->
        <div class="tab-pane fade" id="rider" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                            <thead class="table-light text-uppercase text-muted small">
                                <tr>
                                    <th class="ps-3">Rider Name</th>
                                    <th>Employee Code</th>
                                    <th>Total Assigned</th>
                                    <th>Delivered</th>
                                    <th>Failed</th>
                                    <th>Delivered Value</th>
                                    <th>COD Collected</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($riderPerformance as $rp)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $rp->rider_name }}</td>
                                    <td><code>{{ $rp->employee_code }}</code></td>
                                    <td class="fw-bold">{{ number_format($rp->total_assigned) }}</td>
                                    <td class="text-success fw-bold">{{ number_format($rp->total_delivered) }}</td>
                                    <td class="text-danger fw-bold">{{ number_format($rp->total_failed) }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format($rp->delivered_value, 2) }}</td>
                                    <td class="fw-bold text-primary">₹{{ number_format($rp->cod_collected, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No rider activity recorded for selected period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Outlet Summary -->
        <div class="tab-pane fade" id="outlet" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                            <thead class="table-light text-uppercase text-muted small">
                                <tr>
                                    <th class="ps-3">Outlet Store Name</th>
                                    <th>Total Orders</th>
                                    <th>Delivered Orders</th>
                                    <th>Failed Orders</th>
                                    <th>Total Order Value</th>
                                    <th>Total COD Collected</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($outletSummary as $os)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $os->store_name }}</td>
                                    <td class="fw-bold">{{ number_format($os->total_orders) }}</td>
                                    <td class="text-success fw-bold">{{ number_format($os->delivered_orders) }}</td>
                                    <td class="text-danger fw-bold">{{ number_format($os->failed_orders) }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format($os->total_value, 2) }}</td>
                                    <td class="fw-bold text-primary">₹{{ number_format($os->total_cod_collected, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No outlet summary data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. COD Collections -->
        <div class="tab-pane fade" id="cod" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                            <thead class="table-light text-uppercase text-muted small">
                                <tr>
                                    <th class="ps-3">Order #</th>
                                    <th>Outlet</th>
                                    <th>Customer</th>
                                    <th>Rider</th>
                                    <th>COD Amount Collected</th>
                                    <th>Payment Mode</th>
                                    <th>Collection Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($codCollections as $cc)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $cc->order_number }}</td>
                                    <td>{{ $cc->outlet->store_name ?? 'Outlet' }}</td>
                                    <td>{{ $cc->customer->name ?? 'Customer' }}</td>
                                    <td>{{ $cc->rider->name ?? 'Rider' }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format($cc->cod_amount_collected, 2) }}</td>
                                    <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ $cc->payment_mode }}</span></td>
                                    <td class="small text-muted">{{ $cc->cod_collected_at ? $cc->cod_collected_at->format('d M Y H:i') : 'N/A' }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No COD collections logged.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Failed Deliveries -->
        <div class="tab-pane fade" id="failed" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
                            <thead class="table-light text-uppercase text-muted small">
                                <tr>
                                    <th class="ps-3">Order #</th>
                                    <th>Outlet</th>
                                    <th>Customer & Phone</th>
                                    <th>Rider</th>
                                    <th>Failure Reason</th>
                                    <th>Notes</th>
                                    <th>Failed Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($failedDeliveries as $fd)
                                <tr>
                                    <td class="ps-3 fw-bold text-danger">{{ $fd->order_number }}</td>
                                    <td>{{ $fd->outlet->store_name ?? 'Outlet' }}</td>
                                    <td>{{ $fd->customer->name ?? 'Customer' }} ({{ $fd->customer->phone ?? '' }})</td>
                                    <td>{{ $fd->rider->name ?? 'Unassigned' }}</td>
                                    <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $fd->failure_reason }}</span></td>
                                    <td class="small text-muted">{{ $fd->notes }}</td>
                                    <td class="small text-muted">{{ $fd->failed_at ? $fd->failed_at->format('d M Y H:i') : 'N/A' }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No failed delivery orders recorded for selected period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
