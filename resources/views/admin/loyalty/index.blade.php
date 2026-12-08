@extends('layouts.app')

@section('title', 'Customer Loyalty & Membership Center - DAVAHOME')

@section('content')
<div class="container-fluid px-4 py-3">

    <!-- HEADER & BREADCRUMB -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-star-fill text-warning me-2"></i> Customer Loyalty & Membership Center
            </h4>
            <p class="text-muted small mb-0">Manage multi-outlet customer rewards, membership tiers, point ledgers, and program rules.</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge {{ $settings->is_enabled ? 'bg-success' : 'bg-danger' }} fs-6 px-3 py-2">
                <i class="bi bi-power me-1"></i> Program Status: {{ $settings->is_enabled ? 'ACTIVE' : 'INACTIVE' }}
            </span>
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

    <!-- OVERVIEW STATS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body">
                    <div class="text-white-50 extra-small font-monospace text-uppercase fw-bold mb-1">TOTAL LOYALTY MEMBERS</div>
                    <div class="fs-3 fw-bold">{{ number_format($totalMembers) }}</div>
                    <div class="small opacity-75 mt-1">Enrolled across all outlets</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body">
                    <div class="text-white-50 extra-small font-monospace text-uppercase fw-bold mb-1">TOTAL POINTS EARNED</div>
                    <div class="fs-3 fw-bold">{{ number_format($totalPointsEarned, 0) }}</div>
                    <div class="small opacity-75 mt-1">Lifetime points issued</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white h-100">
                <div class="card-body">
                    <div class="text-white-50 extra-small font-monospace text-uppercase fw-bold mb-1">TOTAL POINTS REDEEMED</div>
                    <div class="fs-3 fw-bold">{{ number_format($totalPointsRedeemed, 0) }}</div>
                    <div class="small opacity-75 mt-1">Points redeemed by customers</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-dark h-100">
                <div class="card-body">
                    <div class="text-dark-50 extra-small font-monospace text-uppercase fw-bold mb-1">OUTSTANDING POINTS LIABILITY</div>
                    <div class="fs-3 fw-bold">{{ number_format($outstandingBalance, 0) }} pts</div>
                    <div class="small fw-bold mt-1">Est. Value: ₹ {{ number_format($estimatedLiabilityValue, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- PROGRAM CONFIGURATION & TIERS -->
    <div class="row g-4 mb-4">

        <!-- PROGRAM SETTINGS -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-sliders me-2 text-primary"></i> Program Rules & Configuration
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.loyalty.settings.update') }}" method="POST">
                        @csrf
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_enabled" id="isEnabledToggle" value="1" {{ $settings->is_enabled ? 'checked' : '' }}>
                            <label class="form-check-input-label fw-bold ms-2" for="isEnabledToggle">Enable Loyalty Program</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label extra-small fw-bold text-muted">PROGRAM NAME</label>
                            <input type="text" name="program_name" class="form-control form-control-sm" value="{{ $settings->program_name }}" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label extra-small fw-bold text-muted">EARN RATE (₹ PER 1 POINT)</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="1" name="earn_amount_per_point" class="form-control" value="{{ $settings->earn_amount_per_point }}" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label extra-small fw-bold text-muted">REDEMPTION VALUE (VALUE PER POINT)</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="0.01" name="redemption_value_per_point" class="form-control" value="{{ $settings->redemption_value_per_point }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label extra-small fw-bold text-muted">MIN QUALIFYING BILL AMOUNT</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="1" name="min_qualifying_amount" class="form-control" value="{{ $settings->min_qualifying_amount }}" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label extra-small fw-bold text-muted">CROSS-OUTLET REDEMPTION</label>
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" name="allow_cross_outlet_redemption" value="1" {{ $settings->allow_cross_outlet_redemption ? 'checked' : '' }}>
                                    <span class="small ms-2">Allowed</span>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                            <i class="bi bi-save me-1"></i> Save Program Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- MEMBERSHIP TIERS -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-award-fill me-2 text-warning"></i> Membership Tiers</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 extra-small">
                            <thead class="bg-light">
                                <tr>
                                    <th>TIER</th>
                                    <th>MIN SPEND</th>
                                    <th>EARN MULTIPLIER</th>
                                    <th>TIER UP BONUS</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tiers as $tier)
                                    <tr>
                                        <td>
                                            <strong class="text-dark">{{ $tier->name }}</strong>
                                        </td>
                                        <td>₹ {{ number_format($tier->min_spend, 0) }}</td>
                                        <td><span class="badge bg-info-subtle text-info border fw-bold">{{ $tier->earn_multiplier }}x</span></td>
                                        <td>{{ number_format($tier->bonus_points_on_tier_up, 0) }} pts</td>
                                        <td>
                                            <span class="badge {{ $tier->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $tier->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- CUSTOMER LOYALTY LOOKUP & MANUAL ADJUSTMENT -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-people-fill me-2 text-primary"></i> Customer Loyalty Accounts</span>
            <button type="button" class="btn btn-sm btn-outline-warning fw-bold" data-bs-toggle="modal" data-bs-target="#manualAdjustModal">
                <i class="bi bi-pencil-square me-1"></i> Manual Point Adjustment
            </button>
        </div>
        <div class="card-body p-3 bg-light border-bottom">
            <form action="{{ route('admin.loyalty.index') }}" method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="customer_search" class="form-control form-control-sm" placeholder="Search by customer name or phone..." value="{{ request('customer_search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">Search</button>
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3">CUSTOMER</th>
                            <th>PHONE</th>
                            <th>TIER</th>
                            <th class="text-end">LIFETIME SPEND</th>
                            <th class="text-end">TOTAL EARNED</th>
                            <th class="text-end">TOTAL REDEEMED</th>
                            <th class="text-end pe-3">CURRENT BALANCE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $acc)
                            <tr>
                                <td class="ps-3 fw-bold text-dark">{{ $acc->customer ? $acc->customer->name : 'N/A' }}</td>
                                <td class="font-monospace">{{ $acc->customer ? $acc->customer->phone : 'N/A' }}</td>
                                <td>
                                    <span class="badge bg-warning-subtle text-dark border fw-bold">
                                        {{ $acc->tier ? $acc->tier->name : 'BASIC' }}
                                    </span>
                                </td>
                                <td class="text-end font-monospace">₹ {{ number_format($acc->total_spend, 2) }}</td>
                                <td class="text-end font-monospace text-success">+{{ number_format($acc->total_points_earned, 0) }}</td>
                                <td class="text-end font-monospace text-danger">-{{ number_format($acc->total_points_redeemed, 0) }}</td>
                                <td class="text-end pe-3 font-monospace fw-bold fs-6 text-primary">
                                    {{ number_format($acc->current_balance, 0) }} pts
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No loyalty accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($accounts->hasPages())
            <div class="card-footer bg-white">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>

    <!-- RECENT POINTS LEDGER LOG -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-journal-text me-2 text-secondary"></i> Audit Trail: Recent Point Ledger Activity
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0 extra-small">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3">DATE/TIME</th>
                            <th>CUSTOMER</th>
                            <th>OUTLET</th>
                            <th>TYPE</th>
                            <th class="text-end">POINTS</th>
                            <th class="text-end">BALANCE AFTER</th>
                            <th class="ps-3">REASON / REFERENCE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentLedgers as $leg)
                            <tr>
                                <td class="ps-3 font-monospace text-muted">{{ date('d-m-Y h:i A', strtotime($leg->created_at)) }}</td>
                                <td class="fw-bold text-dark">{{ $leg->customer ? $leg->customer->name : 'N/A' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $leg->outlet ? $leg->outlet->name : 'Main Store' }}</span></td>
                                <td>
                                    @if($leg->type === 'EARN')
                                        <span class="badge bg-success">EARN</span>
                                    @elseif($leg->type === 'REDEEM')
                                        <span class="badge bg-primary">REDEEM</span>
                                    @elseif($leg->type === 'REVERSAL')
                                        <span class="badge bg-danger">REVERSAL</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $leg->type }}</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace fw-bold {{ $leg->points > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $leg->points > 0 ? '+' : '' }}{{ number_format($leg->points, 2) }}
                                </td>
                                <td class="text-end font-monospace fw-bold">{{ number_format($leg->balance_after, 2) }}</td>
                                <td class="ps-3 text-muted">{{ $leg->reason }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No recent ledger activity recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- MANUAL POINT ADJUSTMENT MODAL -->
<div class="modal fade" id="manualAdjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Manual Point Adjustment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.loyalty.adjust') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="alert alert-info p-2 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Manual adjustments require an explicit reason and create an immutable audit ledger entry.
                    </div>
                    <div class="mb-3">
                        <label class="form-label extra-small fw-bold text-muted">SELECT CUSTOMER *</label>
                        <select name="customer_id" class="form-select form-select-sm" required>
                            <option value="">-- Choose Customer --</option>
                            @foreach($accounts as $acc)
                                @if($acc->customer)
                                    <option value="{{ $acc->customer->id }}">{{ $acc->customer->name }} ({{ $acc->customer->phone }}) - Bal: {{ $acc->current_balance }} pts</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label extra-small fw-bold text-muted">POINTS (Positive to Add, Negative to Deduct) *</label>
                        <input type="number" step="1" name="points" class="form-control form-control-sm" placeholder="e.g. 100 or -50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label extra-small fw-bold text-muted">MANDATORY REASON *</label>
                        <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="e.g. Customer goodwill adjustment / Customer feedback resolution" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold px-3">Confirm Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
