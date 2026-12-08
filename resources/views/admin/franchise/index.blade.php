@extends('layouts.app')

@section('title', 'Franchise Governance & Settlement Center - DAVAHOME')

@section('content')
<div class="container-fluid px-4 py-3">

    <!-- HEADER & BREADCRUMB -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-shop-window text-primary me-2"></i> Franchise Governance & Settlement Center
            </h4>
            <p class="text-muted small mb-0">Manage DavaHome franchise lifecycle, procurement restrictions, royalty settlements & append-only ledgers.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newFranchiseModal">
                <i class="bi bi-plus-circle me-1"></i> Onboard New Franchise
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

    <!-- OVERVIEW STATS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-white-50 small mb-1">Total Franchises</p>
                            <h3 class="fw-bold mb-0">{{ $totalOutlets }}</h3>
                        </div>
                        <i class="bi bi-building fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-white-50 small mb-1">Active Outlets</p>
                            <h3 class="fw-bold mb-0">{{ $activeOutlets }}</h3>
                        </div>
                        <i class="bi bi-check-circle fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-white-50 small mb-1">Total Royalty Calculated</p>
                            <h3 class="fw-bold mb-0">₹{{ number_format($totalRoyaltyCalculated, 2) }}</h3>
                        </div>
                        <i class="bi bi-cash-stack fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-dark h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-dark-50 small mb-1">Outstanding Receivables</p>
                            <h3 class="fw-bold mb-0">₹{{ number_format($totalOutstanding, 2) }}</h3>
                        </div>
                        <i class="bi bi-exclamation-circle fs-1 text-dark-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FRANCHISE TABLE -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark">Franchise Outlets Registry</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Code / Name</th>
                            <th>Owner / Entity</th>
                            <th>Status</th>
                            <th>Procurement Control</th>
                            <th>Royalty Rate</th>
                            <th>Outstanding</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($franchises as $outlet)
                            @php
                                $rule = $outlet->activeRoyaltyRule;
                                $outstanding = $outlet->settlements->sum('outstanding_amount');
                            @endphp
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark">{{ $outlet->store_name }}</span>
                                    <div class="small text-muted">{{ $outlet->franchise_code ?? $outlet->store_code }}</div>
                                </td>
                                <td>
                                    <div>{{ $outlet->franchise_owner ?? 'N/A' }}</div>
                                    <div class="small text-muted">{{ $outlet->legal_entity ?? 'Individual' }}</div>
                                </td>
                                <td>
                                    @php
                                        $badgeClass = match($outlet->franchise_status) {
                                            'ACTIVE' => 'bg-success',
                                            'APPROVED' => 'bg-info',
                                            'UNDER_REVIEW' => 'bg-warning text-dark',
                                            'SUSPENDED' => 'bg-danger',
                                            'EXPIRED' => 'bg-secondary',
                                            'TERMINATED' => 'bg-dark',
                                            default => 'bg-light text-dark border'
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }} px-2 py-1">{{ $outlet->franchise_status }}</span>
                                </td>
                                <td>
                                    @if($outlet->isMandatoryProcurement())
                                        <span class="badge bg-danger"><i class="bi bi-shield-lock-fill me-1"></i> Central Mandate</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="bi bi-unlock me-1"></i> Self Sourced</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-bold text-primary">{{ number_format($rule->royalty_percentage ?? 3.00, 2) }}%</span>
                                    <div class="small text-muted">{{ $rule->calculation_base ?? 'TAXABLE_SALES' }}</div>
                                </td>
                                <td>
                                    <span class="fw-bold {{ $outstanding > 0 ? 'text-danger' : 'text-success' }}">
                                        ₹{{ number_format($outstanding, 2) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.franchise.ledger', $outlet->id) }}" class="btn btn-sm btn-outline-secondary me-1">
                                        <i class="bi bi-journal-text me-1"></i> Ledger
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No franchise outlets onboarded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW FRANCHISE MODAL -->
<div class="modal fade" id="newFranchiseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.franchise.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Onboard New Franchise Outlet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Store Code</label>
                        <input type="text" name="store_code" class="form-control" placeholder="F-101" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Store Name</label>
                        <input type="text" name="store_name" class="form-control" placeholder="DavaHome Franchise - Jaipur" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Franchise Code</label>
                        <input type="text" name="franchise_code" class="form-control" placeholder="FRAN-JPR-01" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Owner Name</label>
                        <input type="text" name="franchise_owner" class="form-control" placeholder="Rajesh Sharma" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Legal Entity</label>
                        <input type="text" name="legal_entity" class="form-control" placeholder="Jaipur Medicos Pvt Ltd">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Territory / Area</label>
                        <input type="text" name="territory_area" class="form-control" placeholder="Jaipur North">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Royalty Percentage (%)</label>
                        <input type="number" step="0.01" name="royalty_percentage" class="form-control" value="3.00" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">One-Time Fee (₹)</label>
                        <input type="number" step="0.01" name="one_time_fee" class="form-control" value="100000.00">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="mandatory_procurement" value="1" id="procureSwitch" checked>
                            <label class="form-check-label fw-bold" for="procureSwitch">Enforce Central Warehouse Mandatory Procurement Guard</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Franchise Draft</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
