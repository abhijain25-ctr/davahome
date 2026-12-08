@extends('layouts.admin')

@section('title', 'Outlets / Stores Directory - DAVAHOME Admin')

@section('content')
<style>
    .store-code-badge {
        background-color: #E8F5E9;
        color: #16833B;
        font-family: 'JetBrains Mono', monospace;
        font-weight: 700;
        font-size: 0.775rem;
        padding: 4px 8px;
        border-radius: 6px;
    }

    .outlets-table-container {
        overflow: visible !important;
    }

    .outlets-table th {
        background-color: #F9FAFB !important;
        color: #4B5563 !important;
        font-size: 0.725rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 16px !important;
        border-bottom: 1px solid var(--admin-border) !important;
    }

    .outlets-table td {
        padding: 14px 16px !important;
        font-size: 0.825rem;
        vertical-align: middle;
    }

    .dropdown-toggle.no-caret::after {
        display: none !important;
    }

    /* SURFACE HAMBURGER BUTTON */
    .dh-hamburger-btn {
        background-color: #ffffff !important;
        border: 1.5px solid #E2E8F0 !important;
        color: #0F172A !important;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px !important;
        transition: all 0.15s ease-in-out;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .dh-hamburger-btn:hover {
        background-color: #F0FDF4 !important;
        border-color: #16833B !important;
        color: #16833B !important;
        box-shadow: 0 2px 6px rgba(22, 131, 59, 0.15);
    }

    .dh-hamburger-btn:active {
        transform: translateY(1px);
    }

    /* SUMMARY KPI CARDS DEEP NAVY HOVER */
    .dh-summary-card {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 16px 18px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        height: 100%;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        text-decoration: none !important;
        color: inherit;
        display: block;
    }

    .dh-summary-card:hover {
        background-color: #0F172A !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.25) !important;
    }

    .dh-summary-card:hover .text-dark,
    .dh-summary-card:hover .text-success,
    .dh-summary-card:hover .text-danger,
    .dh-summary-card:hover .text-primary,
    .dh-summary-card:hover h3 {
        color: #FFFFFF !important;
    }

    .dh-summary-card:hover .text-muted,
    .dh-summary-card:hover small {
        color: #94A3B8 !important;
    }

    .dh-summary-card:hover .rounded-circle {
        background-color: rgba(255, 255, 255, 0.12) !important;
    }

    .dh-summary-card:hover .rounded-circle i {
        color: #4ADE80 !important;
    }
</style>

<div class="container-fluid p-0">

    <!-- HEADER BAR WITH SURFACE HAMBURGER -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-extrabold text-dark m-0" style="letter-spacing: -0.3px;">OUTLETS / STORES</h5>
                <small class="text-muted">Manage all pharmacy outlets across locations</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary font-monospace fw-bold" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                <i class="bi bi-funnel me-1"></i> Filters
            </button>
            <button type="button" class="btn btn-sm btn-admin-primary fw-bold" data-bs-toggle="modal" data-bs-target="#addOutletModal">
                <i class="bi bi-plus-lg me-1"></i> ADD NEW OUTLET
            </button>
        </div>
    </div>

    <!-- SUMMARY CARDS ROW (FULL WIDTH & NAVY HOVER LINKED) -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <a href="{{ route('admin.outlets.index') }}" class="dh-summary-card d-flex align-items-center justify-content-between border-start border-success border-4">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">TOTAL OUTLETS</small>
                    <h3 class="fw-extrabold text-dark m-0 font-monospace">{{ $totalOutlets }}</h3>
                    <small class="text-muted extra-small mt-1 d-block">All Locations</small>
                </div>
                <div class="bg-success-subtle text-success p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-shop fs-5"></i>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ route('admin.outlets.index', ['status' => 'Active']) }}" class="dh-summary-card d-flex align-items-center justify-content-between border-start border-success border-4">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">ACTIVE OUTLETS</small>
                    <h3 class="fw-extrabold text-success m-0 font-monospace" style="color: #16833B !important;">{{ $activeOutlets }}</h3>
                    <small class="text-success extra-small mt-1 d-block fw-semibold" style="color: #16833B !important;"><i class="bi bi-check-circle me-1"></i> Operational</small>
                </div>
                <div class="bg-success-subtle text-success p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-check2-circle fs-5"></i>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ route('admin.outlets.index', ['status' => 'Inactive']) }}" class="dh-summary-card d-flex align-items-center justify-content-between border-start border-danger border-4">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">INACTIVE OUTLETS</small>
                    <h3 class="fw-extrabold text-danger m-0 font-monospace">{{ $inactiveOutlets }}</h3>
                    <small class="text-danger extra-small mt-1 d-block"><i class="bi bi-slash-circle me-1"></i> Disabled</small>
                </div>
                <div class="bg-danger-subtle text-danger p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-slash-circle fs-5"></i>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ Route::has('admin.users.index') ? route('admin.users.index', ['role' => 'pharmacist']) : route('admin.outlets.index') }}" class="dh-summary-card d-flex align-items-center justify-content-between border-start border-primary border-4">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">TOTAL PHARMACISTS</small>
                    <h3 class="fw-extrabold text-primary m-0 font-monospace">{{ $totalPharmacists }}</h3>
                    <small class="text-primary extra-small mt-1 d-block"><i class="bi bi-people me-1"></i> Assigned Accounts</small>
                </div>
                <div class="bg-primary-subtle text-primary p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-badge fs-5"></i>
                </div>
            </a>
        </div>
    </div>

    <!-- COLLAPSIBLE FILTERS BAR -->
    <div class="collapse mb-3 {{ request()->anyFilled(['status', 'store_type', 'state']) ? 'show' : '' }}" id="filterCollapse">
        <div class="bg-white rounded-3 p-3 shadow-sm border">
            <form action="{{ route('admin.outlets.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label extra-small fw-bold text-muted mb-1">STATUS</label>
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="All">All Statuses</option>
                        <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active Only</option>
                        <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive Only</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label extra-small fw-bold text-muted mb-1">STORE TYPE</label>
                    <select name="store_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="All">All Types</option>
                        <option value="Retail Pharmacy" {{ request('store_type') === 'Retail Pharmacy' ? 'selected' : '' }}>Retail Pharmacy</option>
                        <option value="Wholesale" {{ request('store_type') === 'Wholesale' ? 'selected' : '' }}>Wholesale</option>
                        <option value="Warehouse" {{ request('store_type') === 'Warehouse' ? 'selected' : '' }}>Warehouse</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label extra-small fw-bold text-muted mb-1">STATE</label>
                    <select name="state" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="All">All States</option>
                        <option value="Rajasthan" {{ request('state') === 'Rajasthan' ? 'selected' : '' }}>Rajasthan</option>
                        <option value="Gujarat" {{ request('state') === 'Gujarat' ? 'selected' : '' }}>Gujarat</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <a href="{{ route('admin.outlets.index') }}" class="btn btn-sm btn-outline-danger w-100 fw-bold">
                        <i class="bi bi-x-circle me-1"></i> Reset Filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- FULL-WIDTH OUTLETS DIRECTORY TABLE -->
    <div class="bg-white rounded-3 shadow-sm border outlets-table-container overflow-hidden">
        <div class="p-3 bg-light border-bottom">
            <form action="{{ route('admin.outlets.index') }}" method="GET">
                <div class="input-group input-group-sm" style="max-width: 600px;">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search by store code, name, city, GSTIN..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-dark fw-bold px-3">Search Outlets</button>
                </div>
            </form>
        </div>

        <div class="table-responsive" style="overflow: visible;">
            <table class="table table-hover align-middle outlets-table mb-0">
                <thead>
                    <tr>
                        <th>STORE CODE</th>
                        <th>STORE / OUTLET</th>
                        <th>LOCATION</th>
                        <th>CONTACT</th>
                        <th>GSTIN</th>
                        <th>STATUS</th>
                        <th>PHARMACIST / STAFF</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outlets as $o)
                        <tr style="cursor: pointer;" onclick="window.location='{{ route('admin.outlets.show', $o->id) }}'">
                            <td>
                                <span class="store-code-badge">{{ $o->store_code }}</span>
                            </td>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $o->store_name }}</strong>
                                <small class="text-muted extra-small">{{ $o->store_type }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $o->city }}, {{ $o->state }}</div>
                                <small class="text-muted extra-small">{{ $o->pincode }}</small>
                            </td>
                            <td>
                                <div class="font-monospace text-dark">{{ $o->mobile }}</div>
                                <small class="text-muted extra-small font-monospace">{{ $o->email ?: 'No email' }}</small>
                            </td>
                            <td>
                                <span class="font-monospace extra-small fw-bold text-secondary">{{ $o->gstin }}</span>
                            </td>
                            <td>
                                @if($o->status === 'Active')
                                    <span class="badge-active"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                                @else
                                    <span class="badge-inactive"><i class="bi bi-circle-fill fs-8 me-1"></i> INACTIVE</span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-primary font-monospace extra-small d-block">{{ $o->pharmacistUser->username ?? 'No User' }}</strong>
                                <small class="text-muted extra-small"><i class="bi bi-people me-1"></i> {{ $o->staff->count() }} Staff</small>
                            </td>
                            <td class="text-end text-nowrap" onclick="event.stopPropagation();">
                                <!-- PRIMARY PROMINENT OPEN OUTLET BUTTON -->
                                <a href="{{ route('admin.outlets.show', $o->id) }}" class="btn btn-sm btn-success fw-bold px-3 py-1 me-1" style="background-color: #16833B !important;">
                                    OPEN OUTLET &rarr;
                                </a>

                                <!-- SECONDARY 3-DOT ACTION DROPDOWN -->
                                <div class="dropdown d-inline-block" onclick="event.stopPropagation();">
                                    <button type="button" class="btn btn-sm btn-light border text-dark dropdown-toggle no-caret px-2" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="More Options">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border p-1" style="font-size: 0.8rem; min-width: 175px; z-index: 1060;">
                                        <li>
                                            <a class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" href="{{ route('admin.outlets.show', $o->id) }}">
                                                <i class="bi bi-speedometer2 text-primary"></i> Open Dashboard
                                            </a>
                                        </li>
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" type="button" onclick="openEditOutletModal({{ $o->id }})">
                                                <i class="bi bi-pencil text-warning"></i> Edit Outlet
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            @if($o->status === 'Active')
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-warning fw-bold" type="button" onclick="openStatusConfirmModal({{ $o->id }}, '{{ addslashes($o->store_name) }}', 'Inactive')">
                                                    <i class="bi bi-slash-circle"></i> Deactivate Outlet
                                                </button>
                                            @else
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-success fw-bold" type="button" onclick="openStatusConfirmModal({{ $o->id }}, '{{ addslashes($o->store_name) }}', 'Active')">
                                                    <i class="bi bi-check-circle"></i> Activate Outlet
                                                </button>
                                            @endif
                                        </li>
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-danger fw-bold" type="button" onclick="openDeleteOutletModal({{ $o->id }})">
                                                <i class="bi bi-trash"></i> Delete Outlet
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-shop fs-2 text-secondary d-block mb-2"></i>
                                No pharmacy outlets found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-2.5 border-top bg-light text-muted extra-small d-flex justify-content-between align-items-center">
            <span>Showing {{ $outlets->count() }} of {{ $totalOutlets }} pharmacy outlets</span>
            <span class="font-monospace"><i class="bi bi-database-check text-success me-1"></i> Real Database Directory</span>
        </div>
    </div>

</div>

<!-- ADD OUTLET MODAL -->
<div class="modal fade" id="addOutletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-shop me-2 text-warning"></i> Add New Pharmacy Outlet</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.outlets.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">
                    
                    <!-- BASIC INFORMATION -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">1. BASIC INFORMATION</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">STORE CODE *</label>
                            <input type="text" name="store_code" class="form-control form-control-sm font-monospace text-uppercase" placeholder="e.g. UDA001" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STORE NAME *</label>
                            <input type="text" name="store_name" class="form-control form-control-sm" placeholder="e.g. Davahome Udaipur" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">STORE TYPE *</label>
                            <select name="store_type" class="form-select form-select-sm" required>
                                <option value="Retail Pharmacy">Retail Pharmacy</option>
                                <option value="Wholesale">Wholesale</option>
                                <option value="Warehouse">Warehouse</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" class="form-select form-select-sm" required>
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
                            <input type="text" name="mobile" class="form-control form-control-sm font-monospace" placeholder="+91 90790 12345" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">LANDLINE NUMBER</label>
                            <input type="text" name="landline" class="form-control form-control-sm font-monospace" placeholder="0294-XXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">EMAIL</label>
                            <input type="email" name="email" class="form-control form-control-sm font-monospace" placeholder="udaipur@davahome.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ADDRESS LINE 1 *</label>
                            <input type="text" name="address_line_1" class="form-control form-control-sm" placeholder="Shop / Building Address..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">ADDRESS LINE 2</label>
                            <input type="text" name="address_line_2" class="form-control form-control-sm" placeholder="Landmark / Area...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">CITY *</label>
                            <input type="text" name="city" class="form-control form-control-sm" placeholder="Udaipur" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATE *</label>
                            <input type="text" name="state" class="form-control form-control-sm" placeholder="Rajasthan" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PINCODE *</label>
                            <input type="text" name="pincode" class="form-control form-control-sm font-monospace" placeholder="313001" required>
                        </div>
                    </div>

                    <!-- GST & COMPLIANCE -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">3. GST & COMPLIANCE</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">GSTIN *</label>
                            <input type="text" name="gstin" class="form-control form-control-sm font-monospace text-uppercase" placeholder="08AAAAA0000A1Z5" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">STATE OF SUPPLY</label>
                            <input type="text" name="state_of_supply" class="form-control form-control-sm" placeholder="Rajasthan">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">FSSAI NO.</label>
                            <input type="text" name="fssai_no" class="form-control form-control-sm font-monospace" placeholder="2222333000456">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">DRUG LICENCE 20</label>
                            <input type="text" name="drug_license_20" class="form-control form-control-sm font-monospace" placeholder="RAJ/20/123456">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">DRUG LICENCE 21</label>
                            <input type="text" name="drug_license_21" class="form-control form-control-sm font-monospace" placeholder="RAJ/21/123456">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">VALIDITY 20</label>
                            <input type="text" name="drug_license_20_valid_until" class="form-control form-control-sm" placeholder="31 Dec 2027">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted mb-1">VALIDITY 21</label>
                            <input type="text" name="drug_license_21_valid_until" class="form-control form-control-sm" placeholder="31 Dec 2027">
                        </div>
                    </div>

                    <!-- PHARMACIST LOGIN CREDENTIALS -->
                    <h6 class="fw-bold text-success border-bottom pb-1 mb-2">4. PHARMACIST LOGIN CREDENTIALS</h6>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">USERNAME / LOGIN ID *</label>
                            <input type="text" name="username" class="form-control form-control-sm font-monospace" placeholder="udaipurpharma" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">PASSWORD *</label>
                            <input type="password" name="password" class="form-control form-control-sm font-monospace" placeholder="••••••••" required>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Create Outlet</button>
                </div>
            </form>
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

function openEditOutletModal(id) {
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

                var modal = new bootstrap.Modal(document.getElementById('editOutletModal'));
                modal.show();
            }
        });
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

    var modal = new bootstrap.Modal(document.getElementById('statusConfirmModal'));
    modal.show();
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
        openDropdowns.forEach(dd => dd.classList.remove('show'));
    }
});
</script>
@endsection
