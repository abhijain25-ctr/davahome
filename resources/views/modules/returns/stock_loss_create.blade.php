@extends('layouts.admin')

@section('title', 'Record Stock Loss / Write-Off - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2 no-print">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Returns', 'url' => route('admin.returns.index')],
            ['label' => 'Stock Loss / Write-Off']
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
                    <h5 class="fw-bold text-amber mb-0" style="color: #d97706;">⚠️ OUTLET STOCK LOSS / WRITE-OFF</h5>
                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning extra-small fw-bold px-2 py-1">INTERNAL LOSS</span>
                </div>
                <small class="text-muted">Record expired, damaged, broken, or spoiled inventory write-off from saleable stock</small>
            </div>
        </div>

        <a href="{{ route('admin.returns.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> Back to Returns History
        </a>
    </div>

    <form action="{{ route('admin.returns.stock-loss.store') }}" method="POST" id="stockLossForm">
        @csrf

        <!-- HEADER FORM CARD -->
        <div class="card border rounded-3 shadow-sm bg-white p-3 mb-3">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                <i class="bi bi-building-fill-gear text-amber me-2" style="color: #d97706;"></i> TRANSACTION DETAILS
            </h6>

            <div class="row g-3">
                <div class="col-md-4 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        OUTLET / LOCATION <span class="text-danger">*</span>
                    </label>
                    <select name="outlet_id" id="outletSelect" class="form-select form-select-sm fw-bold" required>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->store_name }} ({{ $o->store_code }}) - {{ $o->city }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        RETURN / LOSS DATE <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="return_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ date('Y-m-d') }}" required>
                </div>

                <div class="col-md-4 col-sm-6">
                    <label class="form-label extra-small fw-bold text-uppercase text-dark mb-1">
                        PRIMARY REASON <span class="text-danger">*</span>
                    </label>
                    <select name="reason" class="form-select form-select-sm fw-bold" required>
                        @foreach($reasons as $val => $lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">NOTES / AUDIT REMARKS</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional internal comments or audit inspection notes...">
                </div>
            </div>
        </div>

        <!-- PRODUCT / BATCH SEARCH BAR & LINE ITEMS TABLE -->
        <div class="card border rounded-3 shadow-sm bg-white p-3 mb-3">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                <h6 class="fw-bold text-dark m-0">
                    <i class="bi bi-box-seam text-primary me-2"></i> STOCK LOSS LINE ITEMS
                </h6>
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="openBatchSearchModal()">
                    <i class="bi bi-plus-circle me-1"></i> ADD BATCH / PRODUCT
                </button>
            </div>

            <!-- SEARCH BAR INLINE -->
            <div class="position-relative mb-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light fw-bold text-muted"><i class="bi bi-search me-1"></i> Quick Add</span>
                    <input type="text" id="quickBatchSearch" class="form-control form-control-sm font-monospace" placeholder="Type Product Name, Code, Salt, or Batch No... (e.g. Paracetamol, BATCH-123)" autocomplete="off">
                </div>
                <div id="quickSearchResults" class="list-group position-absolute w-100 shadow-lg border rounded-3 bg-white" style="display: none; z-index: 1050; max-height: 280px; overflow-y: auto; top: 100%;"></div>
            </div>

            <!-- ITEMS TABLE -->
            <div class="table-responsive">
                <table class="table table-bordered align-middle extra-small mb-0" id="lossItemsTable">
                    <thead class="bg-light text-uppercase fw-bold">
                        <tr>
                            <th>PRODUCT CODE & NAME</th>
                            <th style="width: 120px;">BATCH NO.</th>
                            <th style="width: 100px;">EXPIRY</th>
                            <th class="text-center" style="width: 100px;">AVAIL. STOCK</th>
                            <th style="width: 110px;">PURCHASE RATE</th>
                            <th style="width: 110px;">LOSS QTY</th>
                            <th class="text-end" style="width: 130px;">TOTAL LOSS (₹)</th>
                            <th style="width: 140px;">LINE REASON</th>
                            <th class="text-center" style="width: 60px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="lossItemsBody">
                        <tr id="emptyRow">
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle fs-4 d-block mb-1 text-secondary"></i>
                                No batch items added yet. Search product/batch above or click <strong>Add Batch / Product</strong>.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-light fw-bold">
                        <tr>
                            <td colspan="6" class="text-end text-uppercase">Total Estimated Stock Loss:</td>
                            <td class="text-end font-monospace text-danger fs-6" id="grandLossTotal">₹0.00</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- SUBMIT FOOTER -->
        <div class="d-flex align-items-center justify-content-end gap-2 mb-4">
            <a href="{{ route('admin.returns.index') }}" class="btn btn-secondary fw-bold px-4">Cancel</a>
            <button type="submit" class="btn btn-warning fw-bold px-4 text-dark" style="background-color: #d97706 !important; border-color: #d97706 !important; color: #ffffff !important;">
                <i class="bi bi-check-circle-fill me-1"></i> SUBMIT STOCK LOSS WRITE-OFF
            </button>
        </div>
    </form>
</div>

<!-- BATCH SEARCH MODAL -->
<div class="modal fade" id="batchSearchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-boxes text-primary me-2"></i> Select Stock Batch</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <input type="text" id="modalBatchSearch" class="form-control form-control-sm mb-3 font-monospace" placeholder="Search batch no or product name..." onkeyup="filterModalBatches()">
                <div id="modalBatchesContainer" class="list-group extra-small" style="max-height: 350px; overflow-y: auto;"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let addedBatches = new Set();

    document.getElementById('quickBatchSearch').addEventListener('input', function() {
        const q = this.value.trim();
        if (q.length < 2) {
            document.getElementById('quickSearchResults').style.display = 'none';
            return;
        }

        fetch(`{{ route('admin.returns.api.batches') }}?q=${encodeURIComponent(q)}`)
            .then(res => res.json())
            .then(data => {
                const resDiv = document.getElementById('quickSearchResults');
                resDiv.innerHTML = '';
                if (data.batches && data.batches.length > 0) {
                    data.batches.forEach(b => {
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action py-2';
                        const expBadge = b.is_expired ? '<span class="badge bg-danger ms-2">EXPIRED</span>' : '';
                        item.innerHTML = `
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-dark">${b.product_name}</strong> (${b.product_code}) ${expBadge}
                                    <div class="extra-small text-muted">Batch: <span class="font-monospace text-primary fw-bold">${b.batch_no}</span> | Exp: ${b.expiry_date || 'N/A'}</div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success font-monospace">Stock: ${b.stock_qty}</span>
                                    <div class="extra-small font-monospace">Rate: ₹${b.purchase_rate.toFixed(2)}</div>
                                </div>
                            </div>
                        `;
                        item.onclick = (e) => {
                            e.preventDefault();
                            addBatchRow(b);
                            document.getElementById('quickBatchSearch').value = '';
                            resDiv.style.display = 'none';
                        };
                        resDiv.appendChild(item);
                    });
                    resDiv.style.display = 'block';
                } else {
                    resDiv.innerHTML = '<div class="p-3 text-muted text-center extra-small">No available batches found matching search.</div>';
                    resDiv.style.display = 'block';
                }
            });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#quickBatchSearch') && !e.target.closest('#quickSearchResults')) {
            document.getElementById('quickSearchResults').style.display = 'none';
        }
    });

    function openBatchSearchModal() {
        fetch(`{{ route('admin.returns.api.batches') }}`)
            .then(res => res.json())
            .then(data => {
                window.modalBatchesCache = data.batches || [];
                renderModalBatches(window.modalBatchesCache);
                new bootstrap.Modal(document.getElementById('batchSearchModal')).show();
            });
    }

    function filterModalBatches() {
        const q = document.getElementById('modalBatchSearch').value.toLowerCase();
        const filtered = (window.modalBatchesCache || []).filter(b => 
            b.product_name.toLowerCase().includes(q) ||
            b.batch_no.toLowerCase().includes(q) ||
            b.product_code.toLowerCase().includes(q)
        );
        renderModalBatches(filtered);
    }

    function renderModalBatches(batches) {
        const container = document.getElementById('modalBatchesContainer');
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
                    <div class="extra-small text-muted">Batch: <span class="font-monospace fw-bold text-primary">${b.batch_no}</span> | Exp: ${b.expiry_date}</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-success font-monospace">Avail: ${b.stock_qty}</span>
                    <div class="extra-small font-monospace">Rate: ₹${b.purchase_rate.toFixed(2)}</div>
                </div>
            `;
            btn.onclick = () => {
                addBatchRow(b);
                bootstrap.Modal.getInstance(document.getElementById('batchSearchModal')).hide();
            };
            container.appendChild(btn);
        });
    }

    function addBatchRow(b) {
        const emptyRow = document.getElementById('emptyRow');
        if (emptyRow) emptyRow.remove();

        if (addedBatches.has(b.batch_id)) {
            alert(`Batch ${b.batch_no} is already added in the table.`);
            return;
        }

        addedBatches.add(b.batch_id);
        const idx = Date.now();

        const tr = document.createElement('tr');
        tr.id = `row_${b.batch_id}`;
        tr.innerHTML = `
            <td>
                <input type="hidden" name="items[${idx}][batch_id]" value="${b.batch_id}">
                <strong class="text-dark">${b.product_name}</strong>
                <div class="extra-small text-muted font-monospace">${b.product_code} ${b.composition ? '• ' + b.composition : ''}</div>
            </td>
            <td class="font-monospace fw-bold text-primary">${b.batch_no}</td>
            <td class="font-monospace ${b.is_expired ? 'text-danger fw-bold' : ''}">${b.expiry_date || 'N/A'}</td>
            <td class="text-center font-monospace fw-bold text-success">${b.stock_qty}</td>
            <td class="font-monospace">
                ₹${b.purchase_rate.toFixed(2)}
            </td>
            <td>
                <input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm font-monospace fw-bold qty-input" value="1" min="1" max="${b.stock_qty}" onchange="recalcRow(this, ${b.purchase_rate}, ${b.stock_qty})">
            </td>
            <td class="text-end font-monospace fw-bold text-danger row-total">
                ₹${b.purchase_rate.toFixed(2)}
            </td>
            <td>
                <input type="text" name="items[${idx}][reason]" class="form-control form-control-sm" placeholder="Line reason...">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-xs btn-outline-danger" onclick="removeRow(${b.batch_id})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        document.getElementById('lossItemsBody').appendChild(tr);
        recalcTotals();
    }

    function recalcRow(input, rate, maxStock) {
        let val = parseInt(input.value) || 0;
        if (val < 1) val = 1;
        if (val > maxStock) {
            alert(`Loss quantity (${val}) cannot exceed available stock (${maxStock}).`);
            val = maxStock;
        }
        input.value = val;
        const row = input.closest('tr');
        const tot = val * rate;
        row.querySelector('.row-total').innerText = '₹' + tot.toFixed(2);
        recalcTotals();
    }

    function removeRow(batchId) {
        addedBatches.delete(batchId);
        document.getElementById(`row_${batchId}`).remove();
        if (document.getElementById('lossItemsBody').children.length === 0) {
            document.getElementById('lossItemsBody').innerHTML = `
                <tr id="emptyRow">
                    <td colspan="9" class="text-center py-4 text-muted">
                        <i class="bi bi-info-circle fs-4 d-block mb-1 text-secondary"></i>
                        No batch items added yet. Search product/batch above or click <strong>Add Batch / Product</strong>.
                    </td>
                </tr>
            `;
        }
        recalcTotals();
    }

    function recalcTotals() {
        let grand = 0;
        document.querySelectorAll('#lossItemsBody tr').forEach(tr => {
            const totCell = tr.querySelector('.row-total');
            if (totCell) {
                const val = parseFloat(totCell.innerText.replace('₹', '')) || 0;
                grand += val;
            }
        });
        document.getElementById('grandLossTotal').innerText = '₹' + grand.toFixed(2);
    }
</script>
@endpush
@endsection
