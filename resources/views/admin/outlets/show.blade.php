@extends('layouts.admin')

@section('title', $outlet->store_name . ' (' . $outlet->store_code . ') - DAVAHOME Admin')

@section('content')
<style>
    .store-code-badge {
        background-color: #E8F5E9;
        color: #16833B;
        font-family: 'JetBrains Mono', monospace;
        font-weight: 700;
        font-size: 0.775rem;
        padding: 3px 8px;
        border-radius: 6px;
    }

    .admin-kpi-card-compact {
        background: #ffffff;
        border: 1px solid var(--admin-border);
        border-radius: 8px;
        padding: 10px 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }

    /* CSS GRID FOR IDENTICAL MODULE CARDS SIZING & ALIGNMENT */
    .module-cards-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .module-nav-card {
        background: #ffffff;
        border: 1px solid var(--admin-border);
        border-radius: 8px;
        padding: 10px 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        cursor: pointer;
        transition: all 0.15s ease-in-out;
        height: 145px;
        min-height: 145px;
        max-height: 145px;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
    }

    .module-nav-card:hover {
        border-color: #16833B;
        box-shadow: 0 3px 10px rgba(22, 131, 59, 0.14);
        transform: translateY(-1px);
    }

    .module-nav-card:hover .module-action-link {
        color: #16833B !important;
        font-weight: 800 !important;
    }

    .module-nav-card.active {
        border-color: #16833B;
        background-color: #F0FDF4;
        box-shadow: 0 2px 6px rgba(22, 131, 59, 0.15);
    }

    .card-header-area {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 4px;
    }

    .module-nav-title {
        font-size: 0.775rem;
        letter-spacing: 0.3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .card-metrics-area {
        flex-grow: 1;
        overflow: hidden;
    }

    .module-metric-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.7rem;
        padding: 1px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .card-footer-area {
        margin-top: auto;
        padding-top: 4px;
        border-top: 1px solid #F3F4F6;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .module-nav-sub {
        font-size: 0.675rem;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (max-width: 1200px) {
        .module-cards-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .module-cards-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 480px) {
        .module-cards-grid {
            grid-template-columns: repeat(1, minmax(0, 1fr));
        }
    }
</style>

<script>
    // Collapse left sidebar by default on dedicated Outlet Dashboard to maximize full width
    document.body.classList.add('sidebar-collapsed');
</script>

<div class="container-fluid p-0">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show extra-small py-2 px-3 mb-2" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show extra-small py-2 px-3 mb-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <x-breadcrumb :items="[
        ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Store Directory', 'url' => route('admin.outlets.index')],
        ['label' => $outlet->store_name]
    ]" />

        <div class="bg-white rounded-3 p-2.5 shadow-sm border d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-0.5">
                        <h5 class="fw-bold text-dark m-0">{{ strtoupper($outlet->store_name) }}</h5>
                    <span class="store-code-badge">{{ $outlet->store_code }}</span>
                    @if($outlet->status === 'Active')
                        <span class="badge-active py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                    @else
                        <span class="badge-inactive py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> INACTIVE</span>
                    @endif
                </div>
                <div class="text-muted extra-small font-monospace" style="font-size: 0.725rem;">
                    <i class="bi bi-geo-alt me-1 text-danger"></i> {{ $outlet->city }}, {{ $outlet->state }} ({{ $outlet->pincode }}) &bull; 
                    <i class="bi bi-receipt me-1 text-primary"></i> GSTIN: <strong class="text-dark">{{ $outlet->gstin }}</strong> &bull;
                    <i class="bi bi-telephone me-1 text-success"></i> {{ $outlet->mobile }}
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $outlet->id]) }}" class="btn btn-xs btn-outline-success fw-bold py-1 px-2.5" title="View GST Reports for {{ $outlet->store_name }}">
                    <i class="bi bi-receipt-cutoff me-1"></i> GST Reports
                </a>
                <button type="button" class="btn btn-xs btn-outline-secondary fw-bold py-1 px-2.5" onclick="openEditOutletModal({{ $outlet->id }})">
                    <i class="bi bi-pencil me-1"></i> Edit Outlet
                </button>
                <button type="button" class="btn btn-xs btn-outline-danger fw-bold py-1 px-2.5" onclick="openDeleteOutletModal({{ $outlet->id }})">
                    <i class="bi bi-trash me-1"></i> Delete Outlet
                </button>
            </div>
        </div>
    </div>

    <!-- PRIMARY KPI DASHBOARD SECTION (2 ROWS OF COMPACT KPI CARDS) -->
    <!-- ROW 1 -->
    <div class="row g-2 mb-2">
        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">TODAY'S SALES</small>
                <h4 class="fw-extrabold text-success m-0 font-monospace">₹{{ number_format($todaySales, 2) }}</h4>
                <small class="text-muted extra-small d-block" style="font-size: 0.65rem;">Cash + UPI + Card</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">MONTHLY SALES</small>
                <h4 class="fw-extrabold text-dark m-0 font-monospace">₹{{ number_format($monthlySales, 2) }}</h4>
                <small class="text-muted extra-small d-block" style="font-size: 0.65rem;">{{ date('F Y') }} Total</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">AVAILABLE CASH</small>
                <h4 class="fw-extrabold text-primary m-0 font-monospace">₹{{ number_format($availableCash, 2) }}</h4>
                <small class="text-primary extra-small d-block" style="font-size: 0.65rem;"><i class="bi bi-shield-check me-1"></i> Derived Physical Cash</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">STOCK VALUE</small>
                <h4 class="fw-extrabold text-dark m-0 font-monospace">₹{{ number_format($stockValue, 2) }}</h4>
                <small class="text-muted extra-small d-block" style="font-size: 0.65rem;">{{ number_format($currentStock) }} Available Units</small>
            </div>
        </div>
    </div>

    <!-- ROW 2 -->
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">PENDING APPROVALS</small>
                <h4 class="fw-extrabold text-warning m-0 font-monospace">{{ $pendingTotals['pending_count'] ?? 0 }}</h4>
                <small class="text-warning extra-small d-block" style="font-size: 0.65rem;"><i class="bi bi-clock me-1"></i> Deposits & Expenses</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">TAXABLE SALES</small>
                <h4 class="fw-extrabold text-dark m-0 font-monospace">₹{{ number_format($taxableSales, 2) }}</h4>
                <small class="text-muted extra-small d-block" style="font-size: 0.65rem;">GST Output: ₹{{ number_format($totalGst, 2) }}</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">LOW STOCK SKUs</small>
                <h4 class="fw-extrabold text-danger m-0 font-monospace">{{ $lowStockCount }}</h4>
                <small class="text-danger extra-small d-block" style="font-size: 0.65rem;"><i class="bi bi-exclamation-triangle me-1"></i> Below Threshold</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card-compact">
                <small class="text-muted extra-small uppercase fw-bold d-block mb-0.5" style="font-size: 0.65rem;">NEAR EXPIRY BATCHES</small>
                <h4 class="fw-extrabold text-secondary m-0 font-monospace">{{ $nearExpiryCount }}</h4>
                <small class="text-muted extra-small d-block" style="font-size: 0.65rem;">Within 90 Days</small>
            </div>
        </div>
    </div>

    <!-- MAIN MODULE CONTENT PANES -->
    <div class="tab-content" id="outletDashboardContent">

        <!-- 1. OVERVIEW TAB — 11 UNIFORM MODULE NAVIGATION CARDS IN CSS GRID -->
        <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="pane-overview" role="tabpanel">
            
            <div class="module-cards-grid">
                <!-- 1. OVERVIEW -->
                <div class="module-nav-card {{ $activeTab === 'overview' ? 'active' : '' }}" onclick="switchTab('overview')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-success"><i class="bi bi-grid fs-6"></i></div>
                            <strong class="module-nav-title text-dark">OVERVIEW</strong>
                        </div>
                        <span class="badge bg-success-subtle text-success extra-small flex-shrink-0" style="font-size: 0.6rem;">ACTIVE</span>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Store Code:</span><strong class="font-monospace">{{ $outlet->store_code }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Status:</span><span class="text-success font-semibold">{{ $outlet->status }}</span></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Dashboard summary</span>
                        <span class="module-action-link extra-small font-monospace text-secondary fw-bold flex-shrink-0" style="font-size: 0.675rem;">CURRENT &rarr;</span>
                    </div>
                </div>

                <!-- 2. SALES -->
                <div class="module-nav-card" onclick="switchTab('sales')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-success"><i class="bi bi-cart3 fs-6"></i></div>
                            <strong class="module-nav-title text-dark">SALES</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Today's Sales:</span><strong class="font-monospace text-success">₹{{ number_format($todaySales, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Monthly Sales:</span><strong class="font-monospace text-dark">₹{{ number_format($monthlySales, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Bills:</span><strong class="font-monospace">{{ $recentBills->count() }}</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Sales history & bills</span>
                        <span class="module-action-link extra-small font-monospace text-success fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN SALES &rarr;</span>
                    </div>
                </div>

                <!-- 3. INVENTORY -->
                <div class="module-nav-card" onclick="switchTab('inventory')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-dark"><i class="bi bi-boxes fs-6"></i></div>
                            <strong class="module-nav-title text-dark">INVENTORY</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Stock Value:</span><strong class="font-monospace text-dark">₹{{ number_format($stockValue, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Available Units:</span><strong class="font-monospace">{{ number_format($currentStock) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Low / Expiry:</span><span class="font-monospace text-danger fw-bold">{{ $lowStockCount }} / {{ $nearExpiryCount }}</span></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Stock & batches</span>
                        <span class="module-action-link extra-small font-monospace text-dark fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN INVENTORY &rarr;</span>
                    </div>
                </div>

                <!-- 4. CASH MANAGEMENT -->
                <div class="module-nav-card" onclick="switchTab('cash')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-primary"><i class="bi bi-wallet2 fs-6"></i></div>
                            <strong class="module-nav-title text-dark">CASH MANAGEMENT</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Available Cash:</span><strong class="font-monospace text-primary">₹{{ number_format($availableCash, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Pending Deposit:</span><strong class="font-monospace text-warning">₹{{ number_format($pendingTotals['pending_deposits'] ?? 0, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Pending Expense:</span><strong class="font-monospace text-warning">₹{{ number_format($pendingTotals['pending_expenses'] ?? 0, 2) }}</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Cash & approvals</span>
                        <span class="module-action-link extra-small font-monospace text-primary fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN CASH &rarr;</span>
                    </div>
                </div>

                <!-- 5. PURCHASE -->
                <div class="module-nav-card" onclick="switchTab('purchase')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-secondary"><i class="bi bi-bag-check fs-6"></i></div>
                            <strong class="module-nav-title text-dark">PURCHASE</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">This Month:</span><strong class="font-monospace text-dark">₹0.00</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Pending Payment:</span><strong class="font-monospace text-dark">₹0.00</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Supplier purchases</span>
                        <span class="module-action-link extra-small font-monospace text-secondary fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN PURCHASE &rarr;</span>
                    </div>
                </div>

                <!-- 6. PURCHASE ORDERS -->
                <div class="module-nav-card" onclick="switchTab('orders')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-warning"><i class="bi bi-file-earmark-text fs-6"></i></div>
                            <strong class="module-nav-title text-dark">PURCHASE ORDERS</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Pending Orders:</span><strong class="font-monospace text-warning">0</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Approved Orders:</span><strong class="font-monospace text-success">0</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Outlet requests</span>
                        <span class="module-action-link extra-small font-monospace text-warning fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN ORDERS &rarr;</span>
                    </div>
                </div>

                <!-- 7. STOCK TRANSFER -->
                <div class="module-nav-card" onclick="switchTab('transfers')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-info"><i class="bi bi-arrow-left-right fs-6"></i></div>
                            <strong class="module-nav-title text-dark">STOCK TRANSFER</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Pending Inbound:</span><strong class="font-monospace text-info">0</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Pending Outbound:</span><strong class="font-monospace text-info">0</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Stock movement</span>
                        <span class="module-action-link extra-small font-monospace text-info fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN TRANSFERS &rarr;</span>
                    </div>
                </div>

                <!-- 8. TAX & GST -->
                <div class="module-nav-card" onclick="switchTab('tax')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-info"><i class="bi bi-receipt-cutoff fs-6"></i></div>
                            <strong class="module-nav-title text-dark">TAX & GST</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Taxable Sales:</span><strong class="font-monospace text-dark">₹{{ number_format($taxableSales, 2) }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Total GST:</span><strong class="font-monospace text-success">₹{{ number_format($totalGst, 2) }}</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Tax reports</span>
                        <span class="module-action-link extra-small font-monospace text-info fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN TAX &rarr;</span>
                    </div>
                </div>

                <!-- 9. OFFERS -->
                <div class="module-nav-card" onclick="switchTab('offers')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-danger"><i class="bi bi-gift fs-6"></i></div>
                            <strong class="module-nav-title text-dark">OFFERS</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Active Offers:</span><strong class="font-monospace text-success">{{ $applicableOffers->where('computed_status', 'ACTIVE')->count() }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Scheduled:</span><strong class="font-monospace text-warning">{{ $applicableOffers->where('computed_status', 'SCHEDULED')->count() }}</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Promotions & offers</span>
                        <span class="module-action-link extra-small font-monospace text-danger fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN OFFERS &rarr;</span>
                    </div>
                </div>

                <!-- 10. STAFF -->
                <div class="module-nav-card" onclick="switchTab('staff')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-primary"><i class="bi bi-people fs-6"></i></div>
                            <strong class="module-nav-title text-dark">STAFF</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Total Staff:</span><strong class="font-monospace">{{ $outlet->staff->count() }}</strong></div>
                        <div class="module-metric-row"><span class="text-muted">Active Staff:</span><strong class="font-monospace text-success">{{ $outlet->staff->where('status', 'ACTIVE')->count() }}</strong></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Employees & access</span>
                        <span class="module-action-link extra-small font-monospace text-primary fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN STAFF &rarr;</span>
                    </div>
                </div>

                <!-- 11. SETTINGS -->
                <div class="module-nav-card" onclick="switchTab('settings')">
                    <div class="card-header-area">
                        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                            <div class="text-secondary"><i class="bi bi-gear fs-6"></i></div>
                            <strong class="module-nav-title text-dark">SETTINGS</strong>
                        </div>
                    </div>
                    <div class="card-metrics-area">
                        <div class="module-metric-row"><span class="text-muted">Profile Status:</span><span class="text-success font-semibold">Complete</span></div>
                        <div class="module-metric-row"><span class="text-muted">Login Access:</span><span class="text-success font-semibold">Active</span></div>
                    </div>
                    <div class="card-footer-area">
                        <span class="module-nav-sub text-muted">Outlet configuration</span>
                        <span class="module-action-link extra-small font-monospace text-secondary fw-bold flex-shrink-0" style="font-size: 0.675rem;">OPEN SETTINGS &rarr;</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- 2. DEDICATED SALES MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'sales' ? 'show active' : '' }}" id="pane-sales" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-cart3 me-1.5 text-success"></i> Sales Bills for {{ $outlet->store_name }}</h6>

            </div>
            <div class="table-responsive bg-white rounded-3 shadow-sm border p-3">
                <table class="table table-hover align-middle extra-small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>INVOICE NO</th>
                            <th>DATE</th>
                            <th>CUSTOMER</th>
                            <th>DOCTOR</th>
                            <th>AMOUNT</th>
                            <th>PAYMENT MODE</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBills as $b)
                            <tr>
                                <td class="font-monospace fw-bold text-primary">{{ $b->bill_no }}</td>
                                <td class="font-monospace">{{ $b->bill_date }}</td>
                                <td>{{ $b->customer_name ?: 'Walk-in' }}</td>
                                <td>{{ $b->doctor_name ?: '-' }}</td>
                                <td class="font-monospace fw-bold text-dark">₹{{ number_format($b->net_amount, 2) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($b->payment_mode) }}</span></td>
                                <td><span class="badge bg-success-subtle text-success border border-success-subtle">{{ $b->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No completed sales bills generated for {{ $outlet->store_name }} yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. DEDICATED INVENTORY MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'inventory' ? 'show active' : '' }}" id="pane-inventory" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-boxes me-1.5 text-dark"></i> Batch-Wise Inventory Stock for {{ $outlet->store_name }}</h6>
            </div>
            <div class="table-responsive bg-white rounded-3 shadow-sm border p-3">
                <table class="table table-hover align-middle extra-small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>PRODUCT NAME</th>
                            <th>BATCH NO</th>
                            <th>EXPIRY DATE</th>
                            <th>PACK SIZE</th>
                            <th>MRP</th>
                            <th>D.PRICE</th>
                            <th>AVAILABLE QTY</th>
                            <th>STOCK VALUE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                            <tr>
                                <td>
                                    <strong class="text-dark d-block">{{ $batch->product->name ?? 'Medicine' }}</strong>
                                    <small class="text-muted">{{ $batch->product->composition ?? '' }}</small>
                                </td>
                                <td class="font-monospace fw-bold">{{ $batch->batch_no }}</td>
                                <td class="font-monospace">{{ $batch->expiry_date }}</td>
                                <td>{{ $batch->product->pack_size ?? '-' }}</td>
                                <td class="font-monospace">₹{{ number_format($batch->mrp, 2) }}</td>
                                <td class="font-monospace text-success fw-bold">₹{{ number_format($batch->discounted_price ?: $batch->mrp, 2) }}</td>
                                <td class="font-monospace fw-bold fs-7">{{ $batch->stock_qty }}</td>
                                <td class="font-monospace text-dark fw-bold">₹{{ number_format($batch->stock_qty * ($batch->discounted_price ?: $batch->mrp), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No stock inventory batches recorded for {{ $outlet->store_name }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. DEDICATED CASH MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'cash' ? 'show active' : '' }}" id="pane-cash" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-wallet2 me-1.5 text-primary"></i> Physical Cash Management & Approvals</h6>
            </div>
            <div class="p-3 bg-white rounded-3 border shadow-sm mb-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold d-block">PHYSICAL AVAILABLE CASH AT OUTLET</span>
                        <h3 class="fw-extrabold text-success font-monospace m-0">₹{{ number_format($availableCash, 2) }}</h3>
                    </div>
                    <a href="{{ route('admin.outlets.cash', $outlet->id) }}" class="btn btn-sm btn-admin-primary fw-bold px-4">
                        <i class="bi bi-wallet2 me-1"></i> Open Full Outlet Cash Ledger & Approval Center &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- 5. DEDICATED PURCHASE MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'purchase' ? 'show active' : '' }}" id="pane-purchase" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-bag-check me-1.5 text-secondary"></i> Supplier Purchase & Inward Stock</h6>
            </div>
            <div class="p-4 bg-white rounded-3 border shadow-sm text-center text-muted extra-small">
                <i class="bi bi-bag-check fs-3 text-secondary d-block mb-2"></i>
                <h6 class="fw-bold text-dark m-0">Supplier Purchase Entry & Receiving History</h6>
                <p class="mb-0">Purchase receiving logs and supplier invoice history for {{ $outlet->store_name }}.</p>
            </div>
        </div>

        <!-- 6. DEDICATED PURCHASE ORDERS MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'orders' ? 'show active' : '' }}" id="pane-orders" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-file-earmark-text me-1.5 text-warning"></i> Purchase Order Requisitions</h6>
            </div>
            <div class="p-4 bg-white rounded-3 border shadow-sm text-center text-muted extra-small">
                <i class="bi bi-cart-check fs-3 text-warning d-block mb-2"></i>
                <h6 class="fw-bold text-dark m-0">Purchase Order Requisitions</h6>
                <p class="mb-0">Shortage order requisitions submitted by {{ $outlet->store_name }} to central warehouse.</p>
            </div>
        </div>

        <!-- 7. DEDICATED STOCK TRANSFER MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'transfers' ? 'show active' : '' }}" id="pane-transfers" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-arrow-left-right me-1.5 text-info"></i> Stock Transfers</h6>
            </div>
            <div class="p-4 bg-white rounded-3 border shadow-sm text-center text-muted extra-small">
                <i class="bi bi-arrow-left-right fs-3 text-info d-block mb-2"></i>
                <h6 class="fw-bold text-dark m-0">Stock Transfers</h6>
                <p class="mb-0">Inbound and outbound stock movement logs for {{ $outlet->store_name }}.</p>
            </div>
        </div>

        <!-- 8. DEDICATED TAX & GST MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'tax' ? 'show active' : '' }}" id="pane-tax" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-receipt-cutoff me-1.5 text-info"></i> Tax & GST Turnover Summary</h6>
            </div>
            <div class="p-3 bg-white rounded-3 border shadow-sm mb-3">
                <h6 class="fw-bold text-dark mb-2">GST Profile & Turnover Summary for {{ $outlet->store_name }}</h6>
                <div class="row g-2 extra-small text-dark">
                    <div class="col-md-4">
                        <span class="text-muted d-block">Taxable Sales Turnover</span>
                        <strong class="font-monospace fs-7">₹{{ number_format($taxableSales, 2) }}</strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Total Output GST Collected</span>
                        <strong class="font-monospace text-success fs-7">₹{{ number_format($totalGst, 2) }}</strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">GSTIN Snapshot</span>
                        <strong class="font-monospace text-primary fs-7">{{ $outlet->gstin }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 9. DEDICATED OFFERS MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'offers' ? 'show active' : '' }}" id="pane-offers" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-gift me-1.5 text-danger"></i> Promotional Offers for {{ $outlet->store_name }}</h6>
            </div>
            <div class="table-responsive bg-white rounded-3 shadow-sm border p-3">
                <table class="table table-hover align-middle extra-small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>OFFER NAME</th>
                            <th>OFFER TYPE</th>
                            <th>MIN BILL VALUE</th>
                            <th>BENEFIT</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applicableOffers as $off)
                            <tr>
                                <td><strong class="text-dark">{{ $off->name }}</strong></td>
                                <td><span class="badge bg-light text-dark border">{{ $off->offer_type }}</span></td>
                                <td class="font-monospace fw-bold">₹{{ number_format($off->minimum_bill_value, 2) }}</td>
                                <td>
                                    @if($off->offer_type === 'FREE_PRODUCT' && $off->freeProduct)
                                        <span class="text-success fw-bold">🎁 {{ $off->freeProduct->name }} &times; {{ $off->free_quantity }}</span>
                                    @elseif($off->discount_percent)
                                        <span class="text-primary fw-bold">{{ $off->discount_percent }}% Extra Discount</span>
                                    @else
                                        <span>₹{{ number_format($off->discount_amount ?: 0, 2) }} Off</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-success-subtle text-success">{{ $off->computed_status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No active offers assigned to {{ $outlet->store_name }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 10. DEDICATED STAFF MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'staff' ? 'show active' : '' }}" id="pane-staff" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold text-dark m-0"><i class="bi bi-people me-1.5 text-primary"></i> Staff Directory for {{ $outlet->store_name }}</h6>
                    <button type="button" class="btn btn-xs btn-success font-monospace fw-bold px-3" style="background-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                        + Add Staff Member
                    </button>
                </div>
            </div>
            <div class="table-responsive bg-white rounded-3 shadow-sm border p-3">
                <table class="table table-hover align-middle extra-small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>EMPLOYEE ID</th>
                            <th>FULL NAME</th>
                            <th>ROLE</th>
                            <th>PHONE</th>
                            <th>EMAIL</th>
                            <th>JOINING DATE</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($outlet->staff as $st)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $st->employee_id }}</td>
                                <td><strong class="text-dark">{{ $st->name }}</strong></td>
                                <td><span class="badge bg-light text-dark border">{{ $st->role }}</span></td>
                                <td class="font-monospace">{{ $st->phone }}</td>
                                <td class="font-monospace text-primary">{{ $st->email ?: '-' }}</td>
                                <td class="font-monospace">{{ $st->date_of_joining }}</td>
                                <td>
                                    @if($st->status === 'ACTIVE')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">INACTIVE</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No staff members assigned to {{ $outlet->store_name }} yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 11. DEDICATED SETTINGS MODULE PANE -->
        <div class="tab-pane fade {{ $activeTab === 'settings' ? 'show active' : '' }}" id="pane-settings" role="tabpanel">
            <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 border shadow-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" onclick="switchTab('overview')">
                    Back to Overview
                </button>
                <h6 class="fw-bold text-dark m-0"><i class="bi bi-gear me-1.5 text-secondary"></i> Settings & Access Control for {{ $outlet->store_name }}</h6>
            </div>
            <div class="p-3 bg-white rounded-3 border shadow-sm">
                <h6 class="fw-bold text-dark mb-2">Outlet Status & Access Control</h6>
                <p class="text-muted extra-small mb-3">Control operational status and assigned pharmacist login access for {{ $outlet->store_name }}.</p>
                
                @if($outlet->status === 'Active')
                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="openStatusConfirmModal({{ $outlet->id }}, '{{ addslashes($outlet->store_name) }}', 'Inactive')">
                        <i class="bi bi-slash-circle me-1"></i> Deactivate Outlet Access
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="openStatusConfirmModal({{ $outlet->id }}, '{{ addslashes($outlet->store_name) }}', 'Active')">
                        <i class="bi bi-check-circle me-1"></i> Activate Outlet Access
                    </button>
                @endif
            </div>
        </div>

    </div>

</div>

<!-- EDIT OUTLET MODAL -->
<div class="modal fade" id="editOutletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-warning"></i> Edit Outlet & Credentials</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editOutletForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3 extra-small">
                    
                    <!-- BASIC INFORMATION -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">1. BASIC INFORMATION</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">STORE CODE *</label>
                            <input type="text" name="store_code" id="edit_store_code" class="form-control form-control-sm font-monospace text-uppercase" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STORE NAME *</label>
                            <input type="text" name="store_name" id="edit_store_name" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">STORE TYPE *</label>
                            <select name="store_type" id="edit_store_type" class="form-select form-select-sm" required>
                                <option value="Retail Pharmacy">Retail Pharmacy</option>
                                <option value="Wholesale">Wholesale</option>
                                <option value="Warehouse">Warehouse</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" id="edit_status" class="form-select form-select-sm" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <!-- STORE CONTACT & ADDRESS -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">2. CONTACT & ADDRESS</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">MOBILE NUMBER *</label>
                            <input type="text" name="mobile" id="edit_mobile" class="form-control form-control-sm font-monospace" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">LANDLINE NUMBER</label>
                            <input type="text" name="landline" id="edit_landline" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL</label>
                            <input type="email" name="email" id="edit_email" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ADDRESS LINE 1 *</label>
                            <input type="text" name="address_line_1" id="edit_address_line_1" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ADDRESS LINE 2</label>
                            <input type="text" name="address_line_2" id="edit_address_line_2" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">CITY *</label>
                            <input type="text" name="city" id="edit_city" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATE *</label>
                            <input type="text" name="state" id="edit_state" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PINCODE *</label>
                            <input type="text" name="pincode" id="edit_pincode" class="form-control form-control-sm font-monospace" required>
                        </div>
                    </div>

                    <!-- GST & COMPLIANCE -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">3. GST & COMPLIANCE</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">GSTIN *</label>
                            <input type="text" name="gstin" id="edit_gstin" class="form-control form-control-sm font-monospace text-uppercase" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATE OF SUPPLY</label>
                            <input type="text" name="state_of_supply" id="edit_state_of_supply" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">FSSAI NO.</label>
                            <input type="text" name="fssai_no" id="edit_fssai_no" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">DRUG LICENCE 20</label>
                            <input type="text" name="drug_license_20" id="edit_drug_license_20" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">DRUG LICENCE 21</label>
                            <input type="text" name="drug_license_21" id="edit_drug_license_21" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">VALIDITY 20</label>
                            <input type="text" name="drug_license_20_valid_until" id="edit_drug_license_20_valid_until" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">VALIDITY 21</label>
                            <input type="text" name="drug_license_21_valid_until" id="edit_drug_license_21_valid_until" class="form-control form-control-sm">
                        </div>
                    </div>

                    <!-- PHARMACIST LOGIN CREDENTIALS -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">4. PHARMACIST LOGIN CREDENTIALS</h6>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">USERNAME / LOGIN ID</label>
                            <input type="text" name="username" id="edit_username" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">RESET PASSWORD (leave blank to keep current)</label>
                            <input type="password" name="password" class="form-control form-control-sm font-monospace" placeholder="New Password...">
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Update Outlet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- STATUS CONFIRMATION MODAL -->
<div class="modal fade" id="statusConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold" id="statusModalTitle">Change Outlet Status</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="statusForm" method="POST">
                @csrf
                <input type="hidden" name="status" id="statusModalValue">
                <div class="modal-body p-3 extra-small">
                    <p class="text-dark fs-7 mb-2 fw-bold" id="statusModalPrompt"></p>
                    <div class="alert alert-warning border-warning p-2.5 mb-0" id="statusModalExplain">
                        The outlet will become inactive and assigned pharmacist access will be restricted, but historical records will remain preserved.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm fw-bold px-4" id="statusModalSubmitBtn">CONFIRM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ADD STAFF MODAL -->
<div class="modal fade" id="addStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-warning"></i> Add Staff to {{ $outlet->store_name }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.outlets.staff.store', $outlet->id) }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">EMPLOYEE ID *</label>
                        <input type="text" name="employee_id" class="form-control form-control-sm font-monospace" placeholder="EMP001" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">FULL NAME *</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Rahul Sharma" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold text-muted mb-1">PHONE *</label>
                            <input type="text" name="phone" class="form-control form-control-sm font-monospace" placeholder="98XXXXXXXX" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-muted mb-1">DATE OF JOINING *</label>
                            <input type="date" name="date_of_joining" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold text-muted mb-1">EMAIL</label>
                        <input type="email" name="email" class="form-control form-control-sm font-monospace" placeholder="rahul@davahome.com">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-bold text-muted mb-1">ROLE *</label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="Pharmacist">Pharmacist</option>
                                <option value="Manager">Manager</option>
                                <option value="Cashier">Cashier</option>
                                <option value="Assistant">Assistant</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="INACTIVE">INACTIVE</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Add Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DELETE / ARCHIVE OUTLET MODAL -->
<div class="modal fade" id="deleteOutletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold" id="deleteModalTitle"><i class="bi bi-trash me-2 text-danger"></i> Delete Outlet</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <!-- CASE A: HISTORICAL DATA EXISTS (DELETE BLOCKED) -->
            <div id="deleteBlockedContainer" class="p-3 extra-small" style="display: none;">
                <div class="alert alert-danger border-danger p-3 mb-3">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-lock me-1"></i> CANNOT DELETE OUTLET</h6>
                    <p class="mb-2 text-dark">
                        Outlet <strong id="blocked_outlet_name"></strong> (<span id="blocked_outlet_code" class="font-monospace fw-bold"></span>) contains <strong id="blocked_count" class="text-danger"></strong> historical business records (sales, cash, purchases, or indents).
                    </p>
                    <p class="mb-0 text-muted">
                        Historical business data must be preserved for tax & compliance reasons. To restrict operations, please use <strong>DEACTIVATE / ARCHIVE</strong> instead.
                    </p>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="button" id="blockedDeactivateBtn" class="btn btn-outline-danger btn-sm fw-bold">
                        <i class="bi bi-slash-circle me-1"></i> DEACTIVATE OUTLET
                    </button>
                </div>
            </div>

            <!-- CASE B: EMPTY DUMMY / TEST OUTLET (PERMANENT DELETE ALLOWED WITH STORE CODE CONFIRMATION) -->
            <form id="deleteOutletForm" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
                <div class="modal-body p-3 extra-small">
                    <div class="alert alert-warning border-warning p-2.5 mb-3">
                        <h6 class="fw-bold text-dark mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> PERMANENT DELETE CONFIRMATION</h6>
                        <p class="mb-1 text-dark">
                            This action will permanently delete this outlet and its associated configuration.
                        </p>
                        <p class="mb-0 text-muted">
                            Store Name: <strong class="text-dark" id="del_store_name"></strong> &bull; Store Code: <strong class="text-danger font-monospace" id="del_store_code"></strong>
                        </p>
                    </div>

                    <label class="form-label fw-bold text-muted mb-1">
                        TO CONFIRM, TYPE THE STORE CODE <strong class="text-danger font-monospace" id="del_target_code"></strong> BELOW: *
                    </label>
                    <input type="text" name="confirm_store_code" id="del_confirm_input" class="form-control form-control-sm font-monospace text-uppercase mb-2" placeholder="Type Store Code to confirm..." autocomplete="off" required>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="delSubmitBtn" class="btn btn-danger btn-sm fw-bold px-4" disabled>
                        <i class="bi bi-trash me-1"></i> DELETE OUTLET
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
let targetDeleteCode = '';

function openDeleteOutletModal(id) {
    fetch('/admin/outlets/' + id + '/json')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const o = data.outlet;
                const modalEl = document.getElementById('deleteOutletModal');
                const form = document.getElementById('deleteOutletForm');
                const blocked = document.getElementById('deleteBlockedContainer');

                if (data.has_historical_data) {
                    form.style.display = 'none';
                    blocked.style.display = 'block';
                    document.getElementById('blocked_outlet_name').innerText = o.store_name;
                    document.getElementById('blocked_outlet_code').innerText = o.store_code;
                    document.getElementById('blocked_count').innerText = data.historical_count;
                    
                    document.getElementById('blockedDeactivateBtn').onclick = function() {
                        var modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                        openStatusConfirmModal(o.id, o.store_name, 'Inactive');
                    };
                } else {
                    blocked.style.display = 'none';
                    form.style.display = 'block';
                    form.action = '/admin/outlets/' + o.id;

                    targetDeleteCode = (o.store_code || '').toUpperCase();
                    document.getElementById('del_store_name').innerText = o.store_name;
                    document.getElementById('del_store_code').innerText = o.store_code;
                    document.getElementById('del_target_code').innerText = o.store_code;

                    const input = document.getElementById('del_confirm_input');
                    const btn = document.getElementById('delSubmitBtn');
                    input.value = '';
                    btn.disabled = true;

                    input.oninput = function() {
                        btn.disabled = (this.value.trim().toUpperCase() !== targetDeleteCode);
                    };
                }

                var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }
        })
        .catch(err => console.error('Error loading outlet data for delete:', err));
}

let editFormIsDirty = false;

document.addEventListener('DOMContentLoaded', function() {
    const editForm = document.getElementById('editOutletForm');
    if (editForm) {
        editForm.querySelectorAll('input, select, textarea').forEach(el => {
            el.addEventListener('input', () => editFormIsDirty = true);
            el.addEventListener('change', () => editFormIsDirty = true);
        });
        editForm.addEventListener('submit', () => { editFormIsDirty = false; });
    }
});

function confirmCloseEditModal(modalId) {
    if (editFormIsDirty) {
        if (confirm('Discard unsaved changes?')) {
            editFormIsDirty = false;
            var modalEl = document.getElementById(modalId);
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.hide();
        }
    } else {
        var modalEl = document.getElementById(modalId);
        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
    }
}

function switchTab(tabName) {
    // Highlight Active Nav Card
    document.querySelectorAll('.module-nav-card').forEach(card => card.classList.remove('active'));
    const targetCard = document.querySelector(`.module-nav-card[onclick="switchTab('${tabName}')"]`);
    if (targetCard) targetCard.classList.add('active');

    // Switch Tab Pane
    document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.remove('show', 'active');
    });
    const targetPane = document.getElementById('pane-' + tabName);
    if (targetPane) targetPane.classList.add('show', 'active');

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function openEditOutletModal(id) {
    editFormIsDirty = false;
    fetch('/admin/outlets/' + id + '/json')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const o = data.outlet;
                document.getElementById('editOutletForm').action = '/admin/outlets/' + o.id;
                document.getElementById('edit_store_code').value = o.store_code || '';
                document.getElementById('edit_store_name').value = o.store_name || '';
                document.getElementById('edit_store_type').value = o.store_type || 'Retail Pharmacy';
                document.getElementById('edit_status').value = o.status || 'Active';
                document.getElementById('edit_mobile').value = o.mobile || '';
                document.getElementById('edit_landline').value = o.landline || '';
                document.getElementById('edit_email').value = o.email || '';
                document.getElementById('edit_address_line_1').value = o.address_line_1 || '';
                document.getElementById('edit_address_line_2').value = o.address_line_2 || '';
                document.getElementById('edit_city').value = o.city || '';
                document.getElementById('edit_state').value = o.state || '';
                document.getElementById('edit_pincode').value = o.pincode || '';
                document.getElementById('edit_gstin').value = o.gstin || '';
                document.getElementById('edit_state_of_supply').value = o.state_of_supply || '';
                document.getElementById('edit_fssai_no').value = o.fssai_no || '';
                document.getElementById('edit_drug_license_20').value = o.drug_license_20 || '';
                document.getElementById('edit_drug_license_21').value = o.drug_license_21 || '';
                document.getElementById('edit_drug_license_20_valid_until').value = o.drug_license_20_valid_until || '';
                document.getElementById('edit_drug_license_21_valid_until').value = o.drug_license_21_valid_until || '';
                document.getElementById('edit_username').value = data.pharmacist_username || '';

                var modalEl = document.getElementById('editOutletModal');
                var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }
        })
        .catch(err => console.error('Error fetching outlet data:', err));
}

function openStatusConfirmModal(id, name, targetStatus) {
    const form = document.getElementById('statusForm');
    form.action = '/admin/outlets/' + id + '/toggle-status';
    document.getElementById('statusModalValue').value = targetStatus;

    const title = document.getElementById('statusModalTitle');
    const prompt = document.getElementById('statusModalPrompt');
    const explain = document.getElementById('statusModalExplain');
    const btn = document.getElementById('statusModalSubmitBtn');

    if (targetStatus === 'Inactive') {
        title.innerHTML = '<i class="bi bi-slash-circle me-2 text-danger"></i> Deactivate Outlet';
        prompt.innerText = 'Deactivate ' + name + '?';
        explain.innerText = 'The outlet will become inactive and assigned pharmacist access will be restricted, but historical records will remain preserved.';
        btn.className = 'btn btn-danger btn-sm fw-bold px-4';
        btn.innerText = 'DEACTIVATE';
    } else {
        title.innerHTML = '<i class="bi bi-check-circle me-2 text-success"></i> Activate Outlet';
        prompt.innerText = 'Activate ' + name + '?';
        explain.innerText = 'The outlet will become active and assigned pharmacist access will be restored.';
        btn.className = 'btn btn-success btn-sm fw-bold px-4';
        btn.innerText = 'ACTIVATE';
    }

    var modalEl = document.getElementById('statusConfirmModal');
    var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    modal.show();
}
</script>
@endsection
