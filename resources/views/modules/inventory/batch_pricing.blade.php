@extends('layouts.app')

@section('title', 'Admin Central Batch & Pricing Control - DAVAHOME')

@section('content')
<style>
.pricing-shell {
    background-color: #f8fafc;
    min-height: 100vh;
    padding-bottom: 24px;
}
.pricing-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
}
.pricing-table th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 0.775rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 9px 12px !important;
}
.pricing-table td {
    padding: 8px 12px !important;
    font-size: 0.85rem;
    vertical-align: middle;
}
</style>

<div class="pricing-shell container-fluid p-0">
    
    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
            ['label' => 'Inventory', 'url' => route('inventory.index')],
            ['label' => 'Batch & Pricing Control']
        ]" />
    </div>

    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-tag-fill text-success me-2"></i> DAVAHOME CENTRAL BATCH & PRICING CONTROL
                </h4>
                <span class="badge bg-danger text-white px-3 py-1 fw-bold">Admin Only</span>
            </div>
            <p class="text-muted small mb-0">
                Set batch-wise discount %, discount amount (₹) & D.Price &bull; Changes propagate <strong>globally across ALL outlets</strong>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <form action="{{ route('admin.inventory.batch-pricing') }}" method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm border-success font-monospace" placeholder="Search product or batch no..." value="{{ request('search') }}" style="min-width: 260px;">
                <button type="submit" class="btn btn-sm btn-success fw-bold px-3" style="background-color: #16833B !important;">
                    <i class="bi bi-search me-1"></i> Search
                </button>
            </form>
            <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                <i class="bi bi-boxes me-1"></i> Inventory Grid
            </a>
        </div>
    </div>

    <!-- MAIN BATCH PRICING GRID TABLE -->
    <div class="pricing-card overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle pricing-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 110px;">CODE</th>
                        <th>PRODUCT NAME & COMPOSITION</th>
                        <th style="width: 110px;">BATCH NO.</th>
                        <th style="width: 90px;">EXPIRY</th>
                        <th class="text-end" style="width: 90px;">MRP (₹)</th>
                        <th class="text-center" style="width: 100px;">DISC %</th>
                        <th class="text-end" style="width: 110px;">DISC (₹)</th>
                        <th class="text-end" style="width: 100px;">D.PRICE (₹)</th>
                        <th class="text-center" style="width: 95px;">TOTAL STOCK</th>
                        <th class="text-center" style="width: 140px;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $b)
                        @php
                            $mrpVal = (float)$b->mrp;
                            $discPctVal = (float)($b->discount_percent ?? 0);
                            $discAmtVal = (float)($b->discount_amount ?? 0);
                            $dPriceVal = (float)$b->selling_price;
                            $prodCode = $b->product->product_code ?? ('DAV-PRD-' . str_pad($b->product->id, 6, '0', STR_PAD_LEFT));
                        @endphp
                        <tr>
                            <td><span class="font-monospace extra-small fw-bold text-secondary">{{ $prodCode }}</span></td>
                            <td>
                                <strong class="text-dark d-block fs-6">{{ $b->product->name }}</strong>
                                <small class="text-muted extra-small d-block">{{ $b->product->composition ?: 'Generic Salt' }} &bull; Pack: {{ $b->product->pack_size ?? '10' }}</small>
                            </td>
                            <td><span class="font-monospace fw-bold text-dark">{{ $b->batch_no }}</span></td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ indian_date($b->expiry_date) }}</span>
                            </td>
                            <td class="text-end font-monospace fw-bold">₹ {{ number_format($mrpVal, 2) }}</td>
                            
                            <!-- DISC % -->
                            <td class="text-center font-monospace">
                                @if($discPctVal > 0)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold">{{ number_format($discPctVal, 2) }}%</span>
                                @else
                                    <span class="text-muted extra-small">0.00%</span>
                                @endif
                            </td>

                            <!-- DISC (₹) -->
                            <td class="text-end font-monospace">
                                @if($discAmtVal > 0)
                                    <span class="text-success fw-bold">- ₹ {{ number_format($discAmtVal, 2) }}</span>
                                @else
                                    <span class="text-muted extra-small">₹ 0.00</span>
                                @endif
                            </td>

                            <!-- D.PRICE (₹) -->
                            <td class="text-end font-monospace">
                                <strong class="fs-6 text-dark">₹ {{ number_format($dPriceVal, 2) }}</strong>
                            </td>

                            <!-- TOTAL STOCK -->
                            <td class="text-center font-monospace fw-bold">
                                <span class="badge bg-secondary px-2.5 py-1">{{ $b->stock_qty }} Units</span>
                            </td>

                            <!-- ACTIONS -->
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-xs btn-success fw-bold px-2 py-1" style="background-color: #16833B !important;"
                                            onclick="openBatchPricingModal({{ $b->id }}, '{{ addslashes($b->product->name) }}', '{{ $b->batch_no }}', '{{ indian_date($b->expiry_date) }}', {{ $mrpVal }}, {{ $discPctVal }}, {{ $discAmtVal }}, {{ $dPriceVal }})">
                                        <i class="bi bi-pencil-square me-1"></i> Edit Pricing
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2 py-1" onclick="openOutletsModal({{ $b->id }})">
                                        <i class="bi bi-shop"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-dark fw-bold px-2 py-1" onclick="openHistoryModal({{ $b->id }})">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">No stock batch records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($batches->hasPages())
            <div class="card-footer bg-white p-2">
                {{ $batches->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</div>

<!-- 1. EDIT BATCH PRICING MODAL (TWO-WAY DISCOUNT SYNC) -->
<div class="modal fade" id="editBatchPricingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-tag-fill me-2"></i> EDIT BATCH PRICING & DISCOUNT</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editBatchPricingForm" method="POST" action="">
                @csrf
                <div class="modal-body p-3">

                    <!-- BATCH INFO BANNER -->
                    <div class="p-2.5 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong id="pricing_prod_name" class="text-dark fs-6">Product Name</strong>
                            <span id="pricing_expiry" class="badge bg-secondary font-monospace">--</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center font-monospace extra-small">
                            <span>Batch #: <strong id="pricing_batch_no" class="text-dark">--</strong></span>
                            <span>MRP: <strong id="pricing_mrp_display" class="text-dark fs-6">₹ 0.00</strong></span>
                        </div>
                    </div>

                    <!-- ERROR CONTAINER -->
                    <div id="modalPriceErrorAlert" class="alert alert-danger p-2 extra-small d-none mb-3"></div>

                    <!-- TWO-WAY DISCOUNT INPUT CONTROLS -->
                    <div class="row g-2 mb-3">
                        <!-- DISCOUNT % -->
                        <div class="col-6">
                            <label class="form-label extra-small fw-bold text-dark mb-1">DISCOUNT %</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" min="0" max="100" id="modal_disc_percent" name="discount_percent" class="form-control font-monospace fw-bold text-warning-emphasis" placeholder="0.00" oninput="onModalDiscountPercentInput(this.value)">
                                <span class="input-group-text fw-bold">%</span>
                            </div>
                        </div>

                        <!-- DISCOUNT AMOUNT -->
                        <div class="col-6">
                            <label class="form-label extra-small fw-bold text-dark mb-1">DISCOUNT AMOUNT (₹)</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0" id="modal_disc_amount" name="discount_amount" class="form-control font-monospace fw-bold text-success" placeholder="0.00" oninput="onModalDiscountAmountInput(this.value)">
                            </div>
                        </div>
                    </div>

                    <!-- D.PRICE (READ-ONLY CALCULATED SELLING PRICE) -->
                    <div class="mb-3 p-2.5 bg-dark text-white rounded shadow-sm d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-light opacity-75 extra-small uppercase d-block">RESULTING BATCH D.PRICE</span>
                            <small class="text-muted extra-small">Rate applied across all outlets</small>
                        </div>
                        <div class="text-end">
                            <input type="text" id="modal_d_price" class="form-control-plaintext text-warning fw-extrabold font-monospace text-end fs-4 p-0" readonly value="₹ 0.00" style="color: #F4B400 !important; width: 140px;">
                        </div>
                    </div>

                    <!-- REASON / NOTE -->
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold text-dark mb-1">Reason for Price Revision (Optional)</label>
                        <input type="text" id="modal_reason" name="reason" class="form-control form-control-sm" placeholder="e.g. Promotional pricing / Management revision">
                    </div>

                    <div class="alert alert-info p-2 extra-small m-0">
                        <i class="bi bi-globe me-1"></i> Saving this rate updates batch MRP/Discount/D.Price in <strong>EVERY outlet where this batch exists</strong>. Completed bills are unaffected.
                    </div>
                </div>
                <div class="modal-footer bg-light p-2.5">
                    <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4" style="background-color: #16833B !important;">
                        <i class="bi bi-check-circle-fill me-1"></i> SAVE PRICE & PROPAGATE
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. VIEW OUTLETS MODAL -->
<div class="modal fade" id="viewOutletsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-shop me-2"></i> BATCH OUTLET AVAILABILITY</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="outletsListContent">Loading...</div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 3. PRICE HISTORY MODAL -->
<div class="modal fade" id="priceHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-clock-history me-2"></i> BATCH PRICING CHANGE AUDIT TRAIL</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="priceHistoryContent">Loading...</div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentMrp = 0;

function openBatchPricingModal(batchId, prodName, batchNo, expiry, mrp, discPct, discAmt, dPrice) {
    currentMrp = parseFloat(mrp) || 0;
    
    document.getElementById('pricing_prod_name').textContent = prodName;
    document.getElementById('pricing_batch_no').textContent = batchNo;
    document.getElementById('pricing_expiry').textContent = expiry;
    document.getElementById('pricing_mrp_display').textContent = '₹ ' + currentMrp.toFixed(2);

    document.getElementById('modal_disc_percent').value = discPct > 0 ? discPct.toFixed(2) : '';
    document.getElementById('modal_disc_amount').value = discAmt > 0 ? discAmt.toFixed(2) : '';
    document.getElementById('modal_d_price').value = '₹ ' + parseFloat(dPrice).toFixed(2);
    document.getElementById('modal_reason').value = '';

    document.getElementById('modalPriceErrorAlert').classList.add('d-none');
    document.getElementById('editBatchPricingForm').action = '/admin/inventory/batch-pricing/' + batchId + '/update';

    new bootstrap.Modal(document.getElementById('editBatchPricingModal')).show();
}

function onModalDiscountPercentInput(val) {
    const errDiv = document.getElementById('modalPriceErrorAlert');
    errDiv.classList.add('d-none');

    const pct = parseFloat(val) || 0;
    if (pct < 0 || pct > 100) {
        errDiv.textContent = 'Discount percentage must be between 0% and 100%.';
        errDiv.classList.remove('d-none');
        return;
    }

    if (currentMrp > 0) {
        const amt = (currentMrp * pct) / 100;
        const dPrice = Math.max(0, currentMrp - amt);
        document.getElementById('modal_disc_amount').value = amt > 0 ? amt.toFixed(2) : '';
        document.getElementById('modal_d_price').value = '₹ ' + dPrice.toFixed(2);
    }
}

function onModalDiscountAmountInput(val) {
    const errDiv = document.getElementById('modalPriceErrorAlert');
    errDiv.classList.add('d-none');

    const amt = parseFloat(val) || 0;
    if (amt < 0) {
        errDiv.textContent = 'Discount amount cannot be negative.';
        errDiv.classList.remove('d-none');
        return;
    }

    if (amt > currentMrp) {
        errDiv.textContent = `Discount amount (Rs. ${amt.toFixed(2)}) cannot exceed MRP (Rs. ${currentMrp.toFixed(2)}).`;
        errDiv.classList.remove('d-none');
        return;
    }

    if (currentMrp > 0) {
        const pct = (amt / currentMrp) * 100;
        const dPrice = Math.max(0, currentMrp - amt);
        document.getElementById('modal_disc_percent').value = pct > 0 ? pct.toFixed(2) : '';
        document.getElementById('modal_d_price').value = '₹ ' + dPrice.toFixed(2);
    }
}

function openOutletsModal(batchId) {
    const content = document.getElementById('outletsListContent');
    content.innerHTML = 'Loading outlet availability...';

    fetch('/admin/inventory/batch-pricing/' + batchId + '/outlets')
        .then(r => r.json())
        .then(data => {
            let html = `
                <div class="mb-2 font-monospace extra-small">
                    <strong>${data.batch.product ? data.batch.product.name : 'Medicine'}</strong> &bull; Batch: <strong class="text-primary">${data.batch.batch_no}</strong> &bull; MRP: <strong>₹ ${parseFloat(data.batch.mrp).toFixed(2)}</strong> &bull; D.Price: <strong class="text-success">₹ ${parseFloat(data.batch.selling_price).toFixed(2)}</strong>
                </div>
                <table class="table table-bordered table-sm align-middle font-monospace extra-small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Outlet Location</th>
                            <th>Code</th>
                            <th class="text-center">Stock Qty</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.outlets.forEach(o => {
                html += `
                    <tr>
                        <td><strong>${o.name}</strong></td>
                        <td>${o.code}</td>
                        <td class="text-center fw-bold ${o.qty > 0 ? 'text-success' : 'text-muted'}">${o.qty} Units</td>
                        <td class="text-center"><span class="badge ${o.qty > 0 ? 'bg-success' : 'bg-secondary'}">${o.qty > 0 ? 'Available' : 'No Stock'}</span></td>
                    </tr>
                `;
            });

            html += `</tbody></table>`;
            content.innerHTML = html;
        })
        .catch(err => { content.innerHTML = 'Error loading outlets: ' + err.message; });

    new bootstrap.Modal(document.getElementById('viewOutletsModal')).show();
}

function openHistoryModal(batchId) {
    const content = document.getElementById('priceHistoryContent');
    content.innerHTML = 'Loading price history...';

    fetch('/admin/inventory/batch-pricing/' + batchId + '/history')
        .then(r => r.json())
        .then(data => {
            if (data.histories.length === 0) {
                content.innerHTML = '<div class="alert alert-info extra-small m-0">No rate changes recorded yet for this batch.</div>';
                return;
            }

            let html = `
                <table class="table table-bordered table-sm align-middle font-monospace extra-small mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Date / Time</th>
                            <th>Changed By</th>
                            <th>Previous Rate</th>
                            <th>New Rate</th>
                            <th>Revision Reason</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.histories.forEach(h => {
                html += `
                    <tr>
                        <td>${new Date(h.created_at).toLocaleString()}</td>
                        <td><strong>${h.created_by_name || 'Admin'}</strong></td>
                        <td>Disc: ${parseFloat(h.old_discount_pct).toFixed(2)}% | D.Price: ₹ ${parseFloat(h.old_d_price).toFixed(2)}</td>
                        <td class="text-success fw-bold">Disc: ${parseFloat(h.new_discount_pct).toFixed(2)}% | D.Price: ₹ ${parseFloat(h.new_d_price).toFixed(2)}</td>
                        <td>${h.reason || 'Management decision'}</td>
                    </tr>
                `;
            });

            html += `</tbody></table>`;
            content.innerHTML = html;
        })
        .catch(err => { content.innerHTML = 'Error loading history: ' + err.message; });

    new bootstrap.Modal(document.getElementById('priceHistoryModal')).show();
}
</script>
@endpush
@endsection
