@extends('layouts.admin')

@section('title', 'Record Supplier / Distributor Return - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2 no-print">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Returns', 'url' => route('admin.returns.index')],
            ['label' => 'Supplier / Distributor Return']
        ]" />
    </div>

    <!-- PAGE HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn no-print" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-success mb-0">🚚 SUPPLIER / DISTRIBUTOR RETURN</h5>
                    <span class="badge bg-success-subtle text-success border border-success-subtle extra-small fw-bold px-2 py-1">PURCHASE RETURN & CREDIT</span>
                </div>
                <small class="text-muted">Return batch inventory to distributor due to recall, wrong item, short expiry, or quality defect</small>
            </div>
        </div>

        <a href="{{ route('admin.returns.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> Back to Returns History
        </a>
    </div>

    <form action="{{ route('admin.returns.supplier-return.store') }}" method="POST" id="supplierReturnForm">
        @csrf

        <!-- HEADER FORM CARD -->
        <div class="card border rounded-3 shadow-sm bg-white p-3 mb-3">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                <i class="bi bi-building text-success me-2"></i> DISTRIBUTOR & TRANSACTION CONFIGURATION
            </h6>

            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        OUTLET / LOCATION <span class="text-danger">*</span>
                    </label>
                    <select name="outlet_id" id="outletSelect" class="form-select form-select-sm fw-bold" required>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        DISTRIBUTOR / SUPPLIER <span class="text-danger">*</span>
                    </label>
                    <select name="supplier_id" id="supplierSelect" class="form-select form-select-sm fw-bold" required onchange="onSupplierChange()">
                        <option value="">-- Select Target Distributor --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" data-state="{{ $sup->state ?? 'Rajasthan' }}" data-gstin="{{ $sup->gstin ?? 'N/A' }}">
                                {{ $sup->name }} {{ $sup->gstin ? '('.$sup->gstin.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        LINK ORIGINAL PURCHASE (OPTIONAL)
                    </label>
                    <select name="purchase_id" id="purchaseSelect" class="form-select form-select-sm font-monospace fw-bold" onchange="onPurchaseSelectChange()">
                        <option value="">[ Manual / Unlinked Return ]</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        RETURN DATE <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="return_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ date('Y-m-d') }}" required>
                </div>

                <div class="col-md-4 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        RETURN REASON <span class="text-danger">*</span>
                    </label>
                    <select name="reason" class="form-select form-select-sm fw-bold" required>
                        @foreach($reasons as $val => $lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-8 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">RECALL REF / AUDIT NOTES</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Enter distributor recall reference number, communication email, or return authorization notes...">
                </div>
            </div>
        </div>

        <!-- PRODUCT / BATCH SEARCH & ITEMS TABLE -->
        <div class="card border rounded-3 shadow-sm bg-white p-3 mb-3">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                <h6 class="fw-bold text-dark m-0">
                    <i class="bi bi-box-seam text-success me-2"></i> RETURNED ITEMS & PURCHASE TAX ADJUSTMENTS
                </h6>
                <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="openSupplierBatchModal()">
                    <i class="bi bi-plus-circle me-1"></i> ADD BATCH / PRODUCT
                </button>
            </div>

            <!-- SEARCH INLINE -->
            <div class="position-relative mb-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light fw-bold text-muted"><i class="bi bi-search me-1"></i> Quick Add</span>
                    <input type="text" id="quickSupplierBatchSearch" class="form-control form-control-sm font-monospace" placeholder="Type Product Name, Code, Salt, or Batch No..." autocomplete="off">
                </div>
                <div id="quickSupplierSearchResults" class="list-group position-absolute w-100 shadow-lg border rounded-3 bg-white" style="display: none; z-index: 1050; max-height: 280px; overflow-y: auto; top: 100%;"></div>
            </div>

            <!-- ITEMS TABLE -->
            <div class="table-responsive">
                <table class="table table-bordered align-middle extra-small mb-0" id="supplierReturnTable">
                    <thead class="bg-light text-uppercase fw-bold">
                        <tr>
                            <th>PRODUCT CODE & NAME</th>
                            <th style="width: 110px;">BATCH NO.</th>
                            <th style="width: 90px;">EXPIRY</th>
                            <th style="width: 100px;">AVAIL. STOCK</th>
                            <th style="width: 100px;">PURCHASE RATE</th>
                            <th style="width: 70px;">GST %</th>
                            <th style="width: 90px;">RETURN QTY</th>
                            <th class="text-end" style="width: 100px;">TAXABLE (₹)</th>
                            <th class="text-end" style="width: 90px;">GST (₹)</th>
                            <th class="text-end" style="width: 110px;">TOTAL (₹)</th>
                            <th class="text-center" style="width: 50px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="supplierItemsBody">
                        <tr id="emptySupplierRow">
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-4 d-block mb-1 text-secondary"></i>
                                No return items added yet. Select a distributor and click <strong>Add Batch / Product</strong> or link a purchase invoice.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-light fw-bold">
                        <tr>
                            <td colspan="7" class="text-end text-uppercase">Taxable Value:</td>
                            <td class="text-end font-monospace text-dark" id="grandTaxable">₹0.00</td>
                            <td class="text-end font-monospace text-muted" id="grandGst">₹0.00</td>
                            <td class="text-end font-monospace text-success fs-6" id="grandReturnTotal">₹0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- SUBMIT FOOTER -->
        <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
            <div>
                <span class="extra-small text-muted d-block">EXPECTED SUPPLIER CREDIT / ADJUSTMENT:</span>
                <strong class="font-monospace fs-5 text-success" id="expectedCreditBadge">₹0.00</strong>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.returns.index') }}" class="btn btn-secondary fw-bold px-4">Cancel</a>
                <button type="submit" class="btn btn-success fw-bold px-4" style="background-color: #16833B !important; border-color: #16833B !important;">
                    <i class="bi bi-send-check-fill me-1"></i> SUBMIT SUPPLIER RETURN
                </button>
            </div>
        </div>
    </form>
</div>

<!-- BATCH SEARCH MODAL -->
<div class="modal fade" id="supplierBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-boxes text-success me-2"></i> Select Product / Batch for Supplier Return</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <input type="text" id="supplierModalBatchSearch" class="form-control form-control-sm mb-3 font-monospace" placeholder="Search batch no or product name..." onkeyup="filterSupplierModalBatches()">
                <div id="supplierModalBatchesContainer" class="list-group extra-small" style="max-height: 350px; overflow-y: auto;"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let addedSupplierBatches = new Set();

    function onSupplierChange() {
        const supId = document.getElementById('supplierSelect').value;
        const purchaseSel = document.getElementById('purchaseSelect');
        purchaseSel.innerHTML = '<option value="">[ Manual / Unlinked Return ]</option>';
        if (!supId) return;

        fetch(`{{ route('admin.returns.api.purchases') }}?supplier_id=${supId}`)
            .then(res => res.json())
            .then(data => {
                if (data.purchases && data.purchases.length > 0) {
                    window.supplierPurchasesCache = data.purchases;
                    data.purchases.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.purchase_id;
                        opt.innerText = `${p.invoice_no} (${p.invoice_date}) - ₹${p.total_amount.toFixed(2)}`;
                        purchaseSel.appendChild(opt);
                    });
                }
            });
    }

    function onPurchaseSelectChange() {
        const pId = document.getElementById('purchaseSelect').value;
        if (!pId || !window.supplierPurchasesCache) return;

        const purchase = window.supplierPurchasesCache.find(p => p.purchase_id == pId);
        if (purchase && purchase.items && purchase.items.length > 0) {
            purchase.items.forEach(item => {
                addSupplierBatchRow({
                    batch_id: item.batch_id,
                    product_id: item.product_id,
                    product_name: item.product_name,
                    product_code: item.product_code,
                    batch_no: item.batch_no,
                    expiry_date: item.expiry_date,
                    purchase_rate: item.purchase_rate,
                    mrp: item.mrp,
                    gst_rate: item.gst_rate,
                    stock_qty: item.available_stock || item.quantity
                });
            });
        }
    }

    document.getElementById('quickSupplierBatchSearch').addEventListener('input', function() {
        const q = this.value.trim();
        if (q.length < 2) {
            document.getElementById('quickSupplierSearchResults').style.display = 'none';
            return;
        }

        fetch(`{{ route('admin.returns.api.batches') }}?q=${encodeURIComponent(q)}`)
            .then(res => res.json())
            .then(data => {
                const resDiv = document.getElementById('quickSupplierSearchResults');
                resDiv.innerHTML = '';
                if (data.batches && data.batches.length > 0) {
                    data.batches.forEach(b => {
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action py-2';
                        item.innerHTML = `
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-dark">${b.product_name}</strong> (${b.product_code})
                                    <div class="extra-small text-muted">Batch: <span class="font-monospace text-success fw-bold">${b.batch_no}</span> | Exp: ${b.expiry_date || 'N/A'}</div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success font-monospace">Stock: ${b.stock_qty}</span>
                                    <div class="extra-small font-monospace">Rate: ₹${b.purchase_rate.toFixed(2)} | GST: ${b.gst_rate}%</div>
                                </div>
                            </div>
                        `;
                        item.onclick = (e) => {
                            e.preventDefault();
                            addSupplierBatchRow(b);
                            document.getElementById('quickSupplierBatchSearch').value = '';
                            resDiv.style.display = 'none';
                        };
                        resDiv.appendChild(item);
                    });
                    resDiv.style.display = 'block';
                } else {
                    resDiv.innerHTML = '<div class="p-3 text-muted text-center extra-small">No stock batches found.</div>';
                    resDiv.style.display = 'block';
                }
            });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#quickSupplierBatchSearch') && !e.target.closest('#quickSupplierSearchResults')) {
            document.getElementById('quickSupplierSearchResults').style.display = 'none';
        }
    });

    function openSupplierBatchModal() {
        fetch(`{{ route('admin.returns.api.batches') }}`)
            .then(res => res.json())
            .then(data => {
                window.supplierBatchesCache = data.batches || [];
                renderSupplierModalBatches(window.supplierBatchesCache);
                new bootstrap.Modal(document.getElementById('supplierBatchModal')).show();
            });
    }

    function filterSupplierModalBatches() {
        const q = document.getElementById('supplierModalBatchSearch').value.toLowerCase();
        const filtered = (window.supplierBatchesCache || []).filter(b => 
            b.product_name.toLowerCase().includes(q) ||
            b.batch_no.toLowerCase().includes(q) ||
            b.product_code.toLowerCase().includes(q)
        );
        renderSupplierModalBatches(filtered);
    }

    function renderSupplierModalBatches(batches) {
        const container = document.getElementById('supplierModalBatchesContainer');
        container.innerHTML = '';
        if (batches.length === 0) {
            container.innerHTML = '<div class="p-3 text-center text-muted">No stock batches found.</div>';
            return;
        }
        batches.forEach(b => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2';
            btn.innerHTML = `
                <div>
                    <strong class="text-dark">${b.product_name}</strong> (${b.product_code})
                    <div class="extra-small text-muted">Batch: <span class="font-monospace fw-bold text-success">${b.batch_no}</span> | Exp: ${b.expiry_date}</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-success font-monospace">Stock: ${b.stock_qty}</span>
                    <div class="extra-small font-monospace">Rate: ₹${b.purchase_rate.toFixed(2)} | GST: ${b.gst_rate}%</div>
                </div>
            `;
            btn.onclick = () => {
                addSupplierBatchRow(b);
                bootstrap.Modal.getInstance(document.getElementById('supplierBatchModal')).hide();
            };
            container.appendChild(btn);
        });
    }

    function addSupplierBatchRow(b) {
        const emptyRow = document.getElementById('emptySupplierRow');
        if (emptyRow) emptyRow.remove();

        const key = (b.batch_id ? 'b_' + b.batch_id : 'p_' + b.product_id + '_' + b.batch_no);
        if (addedSupplierBatches.has(key)) {
            return;
        }

        addedSupplierBatches.add(key);
        const idx = Date.now() + Math.floor(Math.random() * 100);

        const rate = b.purchase_rate || 0;
        const gst = b.gst_rate || 0;
        const qty = 1;
        const taxable = rate * qty;
        const gstAmt = (taxable * gst) / 100;
        const total = taxable + gstAmt;

        const tr = document.createElement('tr');
        tr.id = `srow_${key}`;
        tr.innerHTML = `
            <td>
                <input type="hidden" name="items[${idx}][product_id]" value="${b.product_id}">
                <input type="hidden" name="items[${idx}][batch_id]" value="${b.batch_id || ''}">
                <input type="hidden" name="items[${idx}][batch_no]" value="${b.batch_no || ''}">
                <input type="hidden" name="items[${idx}][expiry_date]" value="${b.expiry_date || ''}">
                <input type="hidden" name="items[${idx}][mrp]" value="${b.mrp || rate}">
                <strong class="text-dark">${b.product_name}</strong>
                <div class="extra-small text-muted font-monospace">${b.product_code}</div>
            </td>
            <td class="font-monospace fw-bold text-success">${b.batch_no || 'N/A'}</td>
            <td class="font-monospace text-muted">${b.expiry_date || 'N/A'}</td>
            <td class="text-center font-monospace fw-bold text-success">${b.stock_qty || 100}</td>
            <td>
                <input type="number" step="0.01" name="items[${idx}][purchase_rate]" class="form-control form-control-sm font-monospace rate-input" value="${rate.toFixed(2)}" onchange="recalcSupplierRow(this, ${b.stock_qty || 100})">
            </td>
            <td>
                <input type="number" step="0.01" name="items[${idx}][gst_rate]" class="form-control form-control-sm font-monospace gst-input" value="${gst.toFixed(2)}" onchange="recalcSupplierRow(this, ${b.stock_qty || 100})">
            </td>
            <td>
                <input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm font-monospace fw-bold qty-input" value="1" min="1" max="${b.stock_qty || 100}" onchange="recalcSupplierRow(this, ${b.stock_qty || 100})">
            </td>
            <td class="text-end font-monospace line-taxable">₹${taxable.toFixed(2)}</td>
            <td class="text-end font-monospace text-muted line-gst">₹${gstAmt.toFixed(2)}</td>
            <td class="text-end font-monospace fw-bold text-success line-total">₹${total.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-xs btn-outline-danger" onclick="removeSupplierRow('${key}')">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        document.getElementById('supplierItemsBody').appendChild(tr);
        recalcSupplierTotals();
    }

    function recalcSupplierRow(input, maxStock) {
        const row = input.closest('tr');
        const qtyInput = row.querySelector('.qty-input');
        const rateInput = row.querySelector('.rate-input');
        const gstInput = row.querySelector('.gst-input');

        let qty = parseInt(qtyInput.value) || 1;
        if (qty < 1) qty = 1;
        if (maxStock > 0 && qty > maxStock) {
            alert(`Return quantity (${qty}) cannot exceed available stock (${maxStock}).`);
            qty = maxStock;
        }
        qtyInput.value = qty;

        const rate = parseFloat(rateInput.value) || 0;
        const gst = parseFloat(gstInput.value) || 0;

        const taxable = qty * rate;
        const gstAmt = (taxable * gst) / 100;
        const total = taxable + gstAmt;

        row.querySelector('.line-taxable').innerText = '₹' + taxable.toFixed(2);
        row.querySelector('.line-gst').innerText = '₹' + gstAmt.toFixed(2);
        row.querySelector('.line-total').innerText = '₹' + total.toFixed(2);

        recalcSupplierTotals();
    }

    function removeSupplierRow(key) {
        addedSupplierBatches.delete(key);
        const row = document.getElementById(`srow_${key}`);
        if (row) row.remove();

        if (document.getElementById('supplierItemsBody').children.length === 0) {
            document.getElementById('supplierItemsBody').innerHTML = `
                <tr id="emptySupplierRow">
                    <td colspan="11" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-4 d-block mb-1 text-secondary"></i>
                        No return items added yet. Select a distributor and click <strong>Add Batch / Product</strong> or link a purchase invoice.
                    </td>
                </tr>
            `;
        }
        recalcSupplierTotals();
    }

    function recalcSupplierTotals() {
        let gTaxable = 0;
        let gGst = 0;
        let gTotal = 0;

        document.querySelectorAll('#supplierItemsBody tr').forEach(tr => {
            const taxCell = tr.querySelector('.line-taxable');
            const gstCell = tr.querySelector('.line-gst');
            const totCell = tr.querySelector('.line-total');

            if (taxCell && gstCell && totCell) {
                gTaxable += parseFloat(taxCell.innerText.replace('₹', '')) || 0;
                gGst += parseFloat(gstCell.innerText.replace('₹', '')) || 0;
                gTotal += parseFloat(totCell.innerText.replace('₹', '')) || 0;
            }
        });

        document.getElementById('grandTaxable').innerText = '₹' + gTaxable.toFixed(2);
        document.getElementById('grandGst').innerText = '₹' + gGst.toFixed(2);
        document.getElementById('grandReturnTotal').innerText = '₹' + gTotal.toFixed(2);
        document.getElementById('expectedCreditBadge').innerText = '₹' + gTotal.toFixed(2);
    }
</script>
@endpush
@endsection
