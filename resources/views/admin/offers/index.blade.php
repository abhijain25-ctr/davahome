@extends('layouts.admin')

@section('title', 'Offers Management - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">
    
    <!-- BREADCRUMB NAVIGATION -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb mb-0 extra-small">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="dh-breadcrumb-link">Dashboard</a></li>
            <li class="breadcrumb-item active text-success fw-bold" aria-current="page">Marketing & Offers</li>
        </ol>
    </nav>

    <!-- HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h5 class="fw-bold text-dark m-0">🎁 MARKETING & OFFERS MANAGEMENT</h5>
                <small class="text-muted">Build bill-value free-product offers and outlet-specific promotional campaigns</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.offers.export') }}" class="btn btn-sm btn-outline-success font-monospace fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button type="button" class="btn btn-sm btn-admin-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createOfferModal" onclick="resetOfferModal()">
                <i class="bi bi-plus-lg me-1"></i> + CREATE NEW OFFER
            </button>
        </div>
    </div>

    <!-- SUMMARY CARDS ROW -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="admin-kpi-card d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">TOTAL OFFERS</small>
                    <h3 class="fw-extrabold text-dark m-0 font-monospace">{{ $totalOffers }}</h3>
                    <small class="text-muted extra-small mt-1 d-block">All Campaign Records</small>
                </div>
                <div class="bg-primary-subtle text-primary p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-tags fs-5"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">ACTIVE OFFERS</small>
                    <h3 class="fw-extrabold text-success m-0 font-monospace">{{ $activeOffers }}</h3>
                    <small class="text-success extra-small mt-1 d-block"><i class="bi bi-check-circle me-1"></i> Running at Outlets</small>
                </div>
                <div class="bg-success-subtle text-success p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-broadcast fs-5"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">SCHEDULED OFFERS</small>
                    <h3 class="fw-extrabold text-warning m-0 font-monospace">{{ $scheduledOffers }}</h3>
                    <small class="text-warning extra-small mt-1 d-block"><i class="bi bi-clock me-1"></i> Upcoming</small>
                </div>
                <div class="bg-warning-subtle text-warning p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-calendar-event fs-5"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-kpi-card d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted extra-small uppercase fw-bold d-block mb-1">EXPIRED OFFERS</small>
                    <h3 class="fw-extrabold text-secondary m-0 font-monospace">{{ $expiredOffers }}</h3>
                    <small class="text-muted extra-small mt-1 d-block">Historical</small>
                </div>
                <div class="bg-secondary-subtle text-secondary p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-hourglass-bottom fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN OFFERS TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
            <form action="{{ route('admin.offers.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 400px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search offer name..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-dark fw-bold px-3">Search</button>
                </div>
            </form>

            <form action="{{ route('admin.offers.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap">
                <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()" style="max-width: 180px;">
                    <option value="All">All Outlets</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ request('outlet_id') == $o->id ? 'selected' : '' }}>{{ $o->store_name }} ({{ $o->store_code }})</option>
                    @endforeach
                </select>

                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="max-width: 140px;">
                    <option value="All">All Statuses</option>
                    <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                    <option value="SCHEDULED" {{ request('status') === 'SCHEDULED' ? 'selected' : '' }}>SCHEDULED</option>
                    <option value="PAUSED" {{ request('status') === 'PAUSED' ? 'selected' : '' }}>PAUSED</option>
                    <option value="EXPIRED" {{ request('status') === 'EXPIRED' ? 'selected' : '' }}>EXPIRED</option>
                </select>

                <select name="offer_type" class="form-select form-select-sm" onchange="this.form.submit()" style="max-width: 160px;">
                    <option value="All">All Offer Types</option>
                    <option value="FREE_PRODUCT_BILL_VALUE" {{ request('offer_type') === 'FREE_PRODUCT_BILL_VALUE' ? 'selected' : '' }}>Free Product (Bill Value)</option>
                    <option value="FREE_PRODUCT" {{ request('offer_type') === 'FREE_PRODUCT' ? 'selected' : '' }}>Free Product</option>
                    <option value="EXTRA_DISCOUNT_PERCENT" {{ request('offer_type') === 'EXTRA_DISCOUNT_PERCENT' ? 'selected' : '' }}>Extra % Discount</option>
                    <option value="EXTRA_DISCOUNT_FLAT" {{ request('offer_type') === 'EXTRA_DISCOUNT_FLAT' ? 'selected' : '' }}>Flat ₹ Discount</option>
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>OFFER NAME & DESCRIPTION</th>
                        <th>TARGET OUTLET</th>
                        <th>OFFER TYPE</th>
                        <th>RULES</th>
                        <th>QUALIFYING REWARDS</th>
                        <th>VALID PERIOD</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($offers as $off)
                        <tr>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $off->name }}</strong>
                                <small class="text-muted extra-small">{{ $off->description ?: 'No description' }}</small>
                            </td>
                            <td>
                                @if($off->outlet)
                                    <span class="store-code-badge py-1 px-2 fw-bold">{{ $off->outlet->store_code }}</span>
                                    <small class="d-block text-muted extra-small">{{ $off->outlet->store_name }}</small>
                                @elseif($off->outlets->count() > 0)
                                    @foreach($off->outlets as $o)
                                        <span class="store-code-badge py-0 px-1 d-inline-block">{{ $o->store_code }}</span>
                                    @endforeach
                                @else
                                    <span class="badge bg-secondary">GLOBAL</span>
                                @endif
                            </td>
                            <td>
                                @if(in_array($off->offer_type, ['FREE_PRODUCT', 'FREE_PRODUCT_BILL_VALUE']))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-gift-fill me-1"></i> FREE PRODUCT</span>
                                @elseif($off->offer_type === 'EXTRA_DISCOUNT_PERCENT')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-percent me-1"></i> EXTRA % DISCOUNT</span>
                                @elseif($off->offer_type === 'EXTRA_DISCOUNT_FLAT')
                                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1"><i class="bi bi-currency-rupee me-1"></i> FLAT ₹ DISCOUNT</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">{{ $off->offer_type }}</span>
                                @endif
                            </td>
                            <td>
                                @if($off->rules->count() > 0)
                                    <span class="badge bg-dark text-white font-monospace">{{ $off->rules->count() }} Rules</span>
                                @else
                                    <span class="badge bg-light text-dark border font-monospace">1 Rule</span>
                                @endif
                            </td>
                            <td>
                                @if($off->rules->count() > 0)
                                    <div class="d-flex flex-column gap-1">
                                        @foreach($off->rules as $r)
                                            <div class="text-dark font-monospace extra-small">
                                                <span class="fw-bold text-success">≥ ₹{{ number_format($r->minimum_bill_value, 0) }}</span> 
                                                <i class="bi bi-arrow-right text-muted mx-1"></i> 
                                                <strong class="text-dark">{{ $r->freeProduct ? $r->freeProduct->name : 'N/A' }}</strong> 
                                                <span class="badge bg-success-subtle text-success py-0 px-1 border border-success-subtle">FREE (MRP ₹{{ $r->freeProduct->batches->first()->mrp ?? '0' }})</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif(in_array($off->offer_type, ['FREE_PRODUCT', 'FREE_PRODUCT_BILL_VALUE']) && $off->freeProduct)
                                    <div class="text-success fw-bold">🎁 {{ $off->freeProduct->name }} &times; {{ $off->free_quantity }}</div>
                                    <small class="text-muted font-monospace">≥ ₹{{ number_format($off->minimum_bill_value, 2) }} &bull; MRP ₹{{ $off->freeProduct->batches->first()->mrp ?? '0' }}</small>
                                @elseif($off->discount_percent)
                                    <div class="text-primary fw-bold">{{ $off->discount_percent }}% Extra Discount</div>
                                    <small class="text-muted font-monospace">≥ ₹{{ number_format($off->minimum_bill_value, 2) }}</small>
                                @elseif($off->discount_amount)
                                    <div class="text-info fw-bold">₹{{ number_format($off->discount_amount, 2) }} Off</div>
                                    <small class="text-muted font-monospace">≥ ₹{{ number_format($off->minimum_bill_value, 2) }}</small>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="font-monospace extra-small">
                                <div>{{ $off->start_at ? $off->start_at->format('d/m/Y') : '-' }}</div>
                                <small class="text-muted">to {{ $off->end_at ? $off->end_at->format('d/m/Y') : '-' }}</small>
                            </td>
                            <td>
                                @php $computed = $off->computed_status; @endphp
                                @if($computed === 'ACTIVE')
                                    <span class="badge-active py-1 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                                @elseif($computed === 'SCHEDULED')
                                    <span class="badge bg-warning text-dark py-1 px-2"><i class="bi bi-clock me-1"></i> SCHEDULED</span>
                                @elseif($computed === 'PAUSED')
                                    <span class="badge bg-secondary text-white py-1 px-2"><i class="bi bi-pause-circle me-1"></i> PAUSED</span>
                                @else
                                    <span class="badge-inactive py-1 px-2"><i class="bi bi-x-circle me-1"></i> EXPIRED</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-xs btn-outline-primary fw-bold me-1" onclick="openDuplicateModal({{ $off->id }}, '{{ addslashes($off->name) }}')">
                                    <i class="bi bi-copy"></i> Duplicate
                                </button>
                                <form action="{{ route('admin.offers.toggle-status', $off->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @if($off->status === 'ACTIVE')
                                        <button type="submit" class="btn btn-xs btn-outline-warning fw-bold" title="Pause Offer">
                                            <i class="bi bi-pause-fill"></i> Pause
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-xs btn-outline-success fw-bold" title="Activate Offer">
                                            <i class="bi bi-play-fill"></i> Activate
                                        </button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No promotional offers created yet. Click "+ CREATE NEW OFFER" above to start.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- CREATE OFFER RULE BUILDER MODAL -->
<div class="modal fade" id="createOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-gift-fill me-2 text-warning"></i> Create New Marketing Offer — Rule Builder</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.offers.store') }}" method="POST" id="offerForm">
                @csrf
                <div class="modal-body p-4 extra-small">
                    
                    <!-- SECTION 1 & 2: BASIC INFO & OUTLET -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark mb-1">1. OFFER NAME *</label>
                            <input type="text" name="name" id="offer_name_input" class="form-control form-control-sm fw-bold" placeholder="e.g. ₹349 Purchase – Free Tulsi Drops / Festival Offer" required oninput="updateOfferPreview()">
                            <small class="text-muted d-block mt-0.5" style="font-size: 0.65rem;">Public title for this offer campaign.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark mb-1">2. TARGET OUTLET *</label>
                            <select name="outlet_id" id="outlet_select" class="form-select form-select-sm fw-bold" required onchange="updateOfferPreview()">
                                <option value="">-- Select Specific Outlet --</option>
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-0.5" style="font-size: 0.65rem;">Offer applies exclusively to customer bills at this outlet.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark mb-1">OFFER TYPE *</label>
                            <select name="offer_type" id="offer_type_select" class="form-select form-select-sm fw-bold" onchange="toggleOfferTypeFields()" required>
                                <option value="FREE_PRODUCT_BILL_VALUE" selected>FREE PRODUCT ON MINIMUM BILL VALUE</option>
                                <option value="EXTRA_DISCOUNT_PERCENT">EXTRA DISCOUNT (%)</option>
                                <option value="EXTRA_DISCOUNT_FLAT">EXTRA DISCOUNT (₹)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-muted mb-1">DESCRIPTION (OPTIONAL)</label>
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="e.g. Get Tulsi Drops free on a minimum purchase of ₹349.">
                        </div>
                    </div>

                    <!-- SECTION 3: OFFER RULES BUILDER (FOR FREE PRODUCT OFFERS) -->
                    <div id="free_product_rules_section" class="mb-4">
                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                            <div>
                                <h6 class="fw-bold text-success m-0"><i class="bi bi-layers-fill me-1"></i> 3. OFFER RULES (THRESHOLD TIERS)</h6>
                                <small class="text-muted" style="font-size: 0.7rem;">Define qualifying minimum bill amounts and assign real existing products to give FREE (Price ₹0.00)</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success fw-bold font-monospace" onclick="addOfferRuleCard()">
                                <i class="bi bi-plus-circle me-1"></i> + ADD OFFER RULE
                            </button>
                        </div>

                        <!-- CONTAINER FOR DYNAMIC RULE CARDS -->
                        <div id="rules_cards_container" class="d-flex flex-column gap-3 mb-3">
                            <!-- Rule Cards populated via JS -->
                        </div>
                    </div>

                    <!-- SECTION 4: DISCOUNT FIELDS (FOR DISCOUNT OFFERS ONLY) -->
                    <div id="discount_fields_section" class="p-3 bg-light rounded-3 border mb-4 d-none">
                        <h6 class="fw-bold text-primary border-bottom pb-1 mb-2">3. DISCOUNT CONFIGURATION</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted mb-1">MINIMUM BILL VALUE (₹) *</label>
                                <input type="number" step="0.01" name="minimum_bill_value" class="form-control form-control-sm font-monospace fw-bold" placeholder="e.g. 500.00" value="0.00">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted mb-1">DISCOUNT PERCENTAGE (%)</label>
                                <input type="number" step="0.01" name="discount_percent" class="form-control form-control-sm font-monospace" placeholder="e.g. 10">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted mb-1">MAXIMUM DISCOUNT AMOUNT (₹)</label>
                                <input type="number" step="0.01" name="maximum_discount" class="form-control form-control-sm font-monospace" placeholder="e.g. 100">
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 5: LIVE OFFER PREVIEW -->
                    <div class="p-3 bg-dark text-white rounded-3 mb-4 shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2 border-bottom border-secondary pb-1">
                            <small class="fw-bold text-warning font-monospace text-uppercase"><i class="bi bi-eye-fill me-1"></i> LIVE OFFER PREVIEW</small>
                            <span id="preview_outlet_badge" class="badge bg-secondary font-monospace">No Outlet Selected</span>
                        </div>
                        <h6 id="preview_offer_title" class="fw-bold text-white mb-2">Offer Name Preview</h6>
                        <div id="preview_rules_list" class="d-flex flex-column gap-1 extra-small text-light">
                            <span class="text-muted italic">Add offer rules above to preview qualifying spend thresholds and free rewards...</span>
                        </div>
                    </div>

                    <!-- SECTION 6: VALIDITY & STATUS -->
                    <h6 class="fw-bold text-dark border-bottom pb-1 mb-2">4. VALIDITY & STATUS</h6>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">START DATE *</label>
                            <input type="date" name="start_at" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">END DATE *</label>
                            <input type="date" name="end_at" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+30 days')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" name="allow_stacking" value="1" id="allow_stacking">
                                <label class="form-check-label fw-bold text-dark" for="allow_stacking">Allow stacking of multiple offer rules</label>
                            </div>
                            <small class="text-muted d-block" style="font-size: 0.65rem;">When OFF (default), only highest qualifying threshold reward is given per bill.</small>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important; border-color: #16833B !important;">Save Offer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DUPLICATE OFFER MODAL -->
<div class="modal fade" id="duplicateOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="" method="POST" id="duplicateForm" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-copy me-2 text-primary"></i> Clone Offer for Another Outlet</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body extra-small p-3">
                <p class="text-muted mb-2">Clone <strong id="duplicate_offer_name" class="text-dark">Offer</strong> into a separate, independent offer record for a target outlet:</p>
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Target Outlet *</label>
                    <select name="target_outlet_id" class="form-select form-select-sm fw-bold" required>
                        <option value="">-- Select Destination Outlet --</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Clone Offer</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
let ruleCounter = 0;

function resetOfferModal() {
    document.getElementById('rules_cards_container').innerHTML = '';
    ruleCounter = 0;
    addOfferRuleCard(); // Add initial rule card
    updateOfferPreview();
}

function toggleOfferTypeFields() {
    const type = document.getElementById('offer_type_select').value;
    const freeSection = document.getElementById('free_product_rules_section');
    const discountSection = document.getElementById('discount_fields_section');

    if (type === 'FREE_PRODUCT_BILL_VALUE' || type === 'FREE_PRODUCT') {
        freeSection.classList.remove('d-none');
        discountSection.classList.add('d-none');
    } else {
        freeSection.classList.add('d-none');
        discountSection.classList.remove('d-none');
    }
    updateOfferPreview();
}

function addOfferRuleCard() {
    ruleCounter++;
    const ruleIdx = ruleCounter;

    const cardHtml = `
        <div class="p-3 bg-light rounded-3 border dh-rule-card position-relative" id="rule_card_${ruleIdx}">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">
                <span class="badge bg-dark font-monospace">RULE #${ruleIdx}</span>
                <button type="button" class="btn btn-xs btn-outline-danger font-monospace fw-bold" onclick="removeRuleCard(${ruleIdx})" title="Remove Rule">
                    <i class="bi bi-trash me-1"></i> Remove Rule
                </button>
            </div>

            <div class="row g-2 align-items-top">
                <div class="col-md-4">
                    <label class="form-label fw-bold text-dark mb-1">MINIMUM BILL VALUE (₹) *</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">₹</span>
                        <input type="number" step="0.01" name="rules[${ruleIdx}][minimum_bill_value]" id="min_val_${ruleIdx}" class="form-control font-monospace fw-bold" placeholder="e.g. 349.00" value="${ruleIdx === 1 ? '349.00' : (ruleIdx === 2 ? '599.00' : '999.00')}" required oninput="updateOfferPreview()">
                    </div>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-bold text-dark mb-1">FREE PRODUCT SEARCH *</label>
                    <div class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="prod_search_${ruleIdx}" class="form-control" placeholder="Search product to give free..." onkeyup="searchProductForRule(${ruleIdx})">
                        </div>
                        <div id="search_results_${ruleIdx}" class="position-absolute bg-white border rounded shadow-lg w-100 mt-1 d-none" style="z-index: 1050; max-height: 200px; overflow-y: auto;"></div>
                    </div>

                    <!-- SELECTED PRODUCT PREVIEW CONTAINER -->
                    <input type="hidden" name="rules[${ruleIdx}][free_product_id]" id="free_product_id_${ruleIdx}" required>
                    <input type="hidden" name="rules[${ruleIdx}][free_quantity]" id="free_qty_${ruleIdx}" value="1">
                    
                    <div id="selected_prod_card_${ruleIdx}" class="mt-2 p-2 bg-success-subtle border border-success rounded-2 d-none">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <strong id="selected_prod_name_${ruleIdx}" class="text-dark d-block">Product Name</strong>
                                <small id="selected_prod_details_${ruleIdx}" class="text-muted font-monospace">MRP ₹0.00 &bull; Stock: 0</small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-success text-white font-monospace py-1 px-2">FREE PRICE = ₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.getElementById('rules_cards_container').insertAdjacentHTML('beforeend', cardHtml);
    updateOfferPreview();
}

function removeRuleCard(ruleIdx) {
    const card = document.getElementById(`rule_card_${ruleIdx}`);
    if (card) {
        card.remove();
    }
    updateOfferPreview();
}

let searchDebounce = null;
function searchProductForRule(ruleIdx) {
    clearTimeout(searchDebounce);
    const query = document.getElementById(`prod_search_${ruleIdx}`).value.trim();
    const resultsBox = document.getElementById(`search_results_${ruleIdx}`);

    if (query.length < 1) {
        resultsBox.classList.add('d-none');
        return;
    }

    searchDebounce = setTimeout(() => {
        fetch(`{{ route('admin.offers.search-products') }}?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.products.length > 0) {
                    let html = '<div class="list-group list-group-flush extra-small">';
                    data.products.forEach(p => {
                        html += `
                            <button type="button" class="list-group-item list-group-item-action py-2" onclick="selectProductForRule(${ruleIdx}, ${p.id}, '${escapeJs(p.name)}', ${p.mrp}, ${p.stock}, '${escapeJs(p.brand)}', '${escapeJs(p.pack_size)}')">
                                <div class="fw-bold text-dark">${p.name}</div>
                                <small class="text-muted font-monospace">MRP ₹${p.mrp} &bull; Pack: ${p.pack_size} &bull; Stock: ${p.stock}</small>
                            </button>
                        `;
                    });
                    html += '</div>';
                    resultsBox.innerHTML = html;
                    resultsBox.classList.remove('d-none');
                } else {
                    resultsBox.innerHTML = '<div class="p-2 text-muted text-center extra-small">No matching products found</div>';
                    resultsBox.classList.remove('d-none');
                }
            });
    }, 200);
}

function escapeJs(str) {
    return (str || '').replace(/'/g, "\\'").replace(/"/g, '\\"');
}

function selectProductForRule(ruleIdx, prodId, prodName, mrp, stock, brand, packSize) {
    document.getElementById(`free_product_id_${ruleIdx}`).value = prodId;
    document.getElementById(`prod_search_${ruleIdx}`).value = prodName;
    document.getElementById(`search_results_${ruleIdx}`).classList.add('d-none');

    document.getElementById(`selected_prod_name_${ruleIdx}`).innerText = prodName;
    document.getElementById(`selected_prod_details_${ruleIdx}`).innerText = `MRP ₹${mrp.toFixed(2)} • Pack: ${packSize} • Available Stock: ${stock}`;
    document.getElementById(`selected_prod_card_${ruleIdx}`).classList.remove('d-none');

    updateOfferPreview();
}

function updateOfferPreview() {
    const name = document.getElementById('offer_name_input').value.trim() || 'Offer Name Preview';
    const outletSelect = document.getElementById('outlet_select');
    const outletText = outletSelect.options[outletSelect.selectedIndex]?.text || 'No Outlet Selected';
    const offerType = document.getElementById('offer_type_select').value;

    document.getElementById('preview_offer_title').innerText = name;
    document.getElementById('preview_outlet_badge').innerText = outletSelect.value ? outletText : 'No Outlet Selected';

    const previewList = document.getElementById('preview_rules_list');

    if (offerType === 'FREE_PRODUCT_BILL_VALUE' || offerType === 'FREE_PRODUCT') {
        const cards = document.querySelectorAll('.dh-rule-card');
        if (cards.length === 0) {
            previewList.innerHTML = '<span class="text-muted italic">Click "+ ADD OFFER RULE" to add rules...</span>';
            return;
        }

        let html = '';
        cards.forEach(c => {
            const id = c.id.replace('rule_card_', '');
            const minVal = document.getElementById(`min_val_${id}`)?.value || '0';
            const prodName = document.getElementById(`selected_prod_name_${id}`)?.innerText || 'Selected Product';
            const hasProd = document.getElementById(`free_product_id_${id}`)?.value;

            if (hasProd) {
                html += `<div><span class="text-warning fw-bold font-monospace">₹${minVal}+</span> → <strong class="text-white">${prodName}</strong> <span class="badge bg-success text-white">FREE</span></div>`;
            } else {
                html += `<div><span class="text-warning font-monospace">₹${minVal}+</span> → <span class="text-muted italic">Select free product...</span></div>`;
            }
        });
        previewList.innerHTML = html;
    } else {
        previewList.innerHTML = `<div><span class="text-warning fw-bold font-monospace">DISCOUNT CAMPAIGN</span></div>`;
    }
}

function openDuplicateModal(offerId, offerName) {
    document.getElementById('duplicate_offer_name').innerText = offerName;
    document.getElementById('duplicateForm').action = `/admin/offers/${offerId}/duplicate`;
    const modal = new bootstrap.Modal(document.getElementById('duplicateOfferModal'));
    modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    resetOfferModal();
});
</script>
@endpush
@endsection
