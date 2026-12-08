@extends('layouts.app')

@section('title', 'Sale Invoice POS - DAVAHOME Pharmacy')

@push('styles')
<style>
    /* DAVAHOME Clean Standalone Sale Invoice POS */
    .pos-container {
        background-color: #f8fafc;
        padding: 12px;
        min-height: calc(100vh - 70px);
        font-family: system-ui, -apple-system, sans-serif;
    }

    .pos-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .relative-box {
        position: relative !important;
    }

    /* Autocomplete Dropdown List */
    .pos-autocomplete-box {
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: 0 !important;
        z-index: 999999 !important;
        background: #ffffff !important;
        border: 2px solid #16833B !important;
        border-radius: 0 0 8px 8px !important;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2) !important;
        max-height: 280px;
        overflow-y: auto;
        display: none;
    }

    .pos-suggest-row {
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        cursor: pointer;
        background: #ffffff;
        color: #0f172a;
    }

    .pos-suggest-row:hover {
        background: #e8f5e9;
        border-left: 4px solid #16833B;
    }

    .pos-suggest-title {
        font-weight: 700;
        font-size: 14px;
        color: #0f172a;
    }

    .pos-suggest-sub {
        font-size: 12px;
        color: #475569;
    }

    .pos-table-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        min-height: 300px;
    }

    .pos-footer-bar {
        background: #ffffff;
        border: 2px solid #16833B;
        border-radius: 8px;
        padding: 12px 20px;
    }
</style>
@endpush

@section('content')
<div class="pos-container">

    <!-- 1. BILL & CUSTOMER INFO HEADER -->
    <div class="pos-card">
        <div class="row g-2 align-items-center">
            
            <div class="col-md-3">
                <span class="badge bg-success fs-6 font-monospace px-3 py-2">
                    <i class="bi bi-receipt me-1"></i> {{ $invoiceNumber }}
                </span>
                <span class="small fw-bold text-dark font-monospace ms-2">
                    <i class="bi bi-clock me-1 text-muted"></i> {{ $currentDateTime }}
                </span>
            </div>

            <div class="col-md-3 relative-box">
                <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">PATIENT NAME</label>
                <input type="text" id="customerName" class="form-control form-control-sm border-success font-monospace" placeholder="Type Patient Name..." autocomplete="off">
                <div id="customerSuggestions" class="pos-autocomplete-box"></div>
            </div>

            <div class="col-md-3 relative-box">
                <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">MOBILE NUMBER</label>
                <input type="text" id="customerMobile" class="form-control form-control-sm border-success font-monospace" placeholder="Type Mobile Number..." autocomplete="off">
                <div id="mobileSuggestions" class="pos-autocomplete-box"></div>
            </div>

            <div class="col-md-3">
                <div class="row g-1">
                    <div class="col-6">
                        <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">DOCTOR</label>
                        <input type="text" id="doctorName" class="form-control form-control-sm font-monospace" placeholder="Doctor Name" autocomplete="off">
                    </div>
                    <div class="col-6">
                        <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">PAYMENT</label>
                        <select id="paymentMode" class="form-select form-select-sm fw-bold font-monospace border-success">
                            <option value="cash" selected>CASH</option>
                            <option value="upi">UPI</option>
                            <option value="card">CARD</option>
                            <option value="credit">DUE</option>
                        </select>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- 2. MEDICINE SEARCH BAR -->
    <div class="pos-card relative-box">
        <div class="d-flex align-items-center gap-3 mb-1 extra-small font-monospace fw-bold text-dark">
            <span class="text-muted">SEARCH MODE:</span>
            <label class="cursor-pointer me-2"><input type="radio" name="search_mode" value="brand" checked> Brand</label>
            <label class="cursor-pointer me-2"><input type="radio" name="search_mode" value="generic"> Salt / Composition</label>
            <label class="cursor-pointer me-2"><input type="radio" name="search_mode" value="barcode"> Barcode</label>
            <label class="cursor-pointer me-2"><input type="radio" name="search_mode" value="product_code"> Product Code</label>
            <label class="cursor-pointer"><input type="radio" name="search_mode" value="batch"> Batch No</label>
        </div>

        <div class="relative-box">
            <div class="input-group input-group-sm">
                <span class="input-group-text text-white px-3" style="background-color: #16833B !important;">
                    <i class="bi bi-search fs-6"></i>
                </span>
                <input type="text" id="medicineSearch" class="form-control form-control-sm fs-6 fw-bold border-success" placeholder="Search medicine brand, salt composition, barcode..." autocomplete="off">
            </div>
            <div id="medicineSuggestions" class="pos-autocomplete-box"></div>
        </div>
    </div>

    <!-- 3. BILL ITEMS TABLE -->
    <div class="pos-table-card p-2 mb-3">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 font-monospace" id="saleTable">
                <thead class="text-white extra-small" style="background-color: #16833B;">
                    <tr>
                        <th style="width: 40px;" class="text-center">#</th>
                        <th style="width: 90px;">CODE</th>
                        <th>PRODUCT & COMPOSITION</th>
                        <th style="width: 110px;">BATCH</th>
                        <th style="width: 90px;">EXPIRY</th>
                        <th style="width: 90px;" class="text-end">MRP</th>
                        <th style="width: 80px;" class="text-center">QTY</th>
                        <th style="width: 80px;" class="text-end">DISC %</th>
                        <th style="width: 80px;" class="text-end">GST %</th>
                        <th style="width: 110px;" class="text-end">AMOUNT</th>
                        <th style="width: 50px;" class="text-center">ACTION</th>
                    </tr>
                </thead>
                <tbody id="saleTableTbody" class="small">
                    <tr id="emptyCartRow">
                        <td colspan="11" class="text-center py-5 text-muted">
                            <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <span class="fw-bold">No medicines added to sale bill.</span><br>
                            <span class="extra-small">Type in medicine search bar above to start billing.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. BOTTOM FOOTER BAR -->
    <div class="pos-footer-bar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-4 font-monospace">
            <div>
                <span class="text-muted extra-small d-block">ITEMS</span>
                <span id="footerItemCount" class="fs-5 fw-bold text-dark">0</span>
            </div>
            <div class="border-start ps-3">
                <span class="text-muted extra-small d-block">TOTAL QTY</span>
                <span id="footerTotalQty" class="fs-5 fw-bold text-dark">0</span>
            </div>
            <button type="button" class="btn btn-outline-danger btn-sm extra-small font-monospace" onclick="clearCart()">
                <i class="bi bi-trash me-1"></i> CLEAR CART
            </button>
        </div>

        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-outline-warning text-dark fw-bold btn-sm px-3 font-monospace" onclick="saveBill('Hold')">
                <i class="bi bi-pause-circle me-1"></i> HOLD BILL
            </button>
            <div class="font-monospace text-end me-3">
                <span class="text-muted extra-small d-block">NET PAYABLE</span>
                <span id="footerNetPayable" class="fs-4 fw-bold text-success">₹ 0.00</span>
            </div>
            <button type="button" class="btn btn-success btn-lg fw-bold px-4 font-monospace" onclick="saveBill('Completed')">
                <i class="bi bi-check-circle-fill me-1"></i> COMPLETE PAYMENT
            </button>
        </div>
    </div>

</div>

<!-- BATCH SELECTOR CONTAINER -->
<div id="batchSelectorContainer" class="pos-card mt-2 p-3 border-success" style="display: none;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 id="batchSelProdName" class="fw-bold text-success font-monospace mb-0">Select Medicine Batch</h6>
        <button type="button" class="btn-close btn-sm" onclick="closeBatchSelector()"></button>
    </div>
    <div id="batchSelBody" class="table-responsive"></div>
    <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
        <div class="d-flex align-items-center gap-2">
            <label class="font-monospace extra-small fw-bold">QUANTITY:</label>
            <input type="number" id="batchQtyInput" class="form-control form-control-sm font-monospace fw-bold text-center border-success" style="width: 80px;" value="1" min="1">
        </div>
        <button type="button" class="btn btn-success btn-sm fw-bold font-monospace px-4" onclick="addSelectedBatchToCart()">
            + ADD TO BILL (ENTER)
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {

    let cartItems = [];
    let selectedCustomer = null;
    let selectedMedicine = null;
    let selectedBatch = null;

    const medInput = document.getElementById('medicineSearch');
    const medBox = document.getElementById('medicineSuggestions');
    const custInput = document.getElementById('customerName');
    const custBox = document.getElementById('customerSuggestions');
    const mobileInput = document.getElementById('customerMobile');
    const mobileBox = document.getElementById('mobileSuggestions');

    // -------------------------------------------------------------------------
    // 1. MEDICINE SEARCH AUTOCOMPLETE
    // -------------------------------------------------------------------------
    let medTimer = null;
    if (medInput && medBox) {
        medInput.addEventListener('input', function() {
            clearTimeout(medTimer);
            const q = this.value.trim();
            const mode = document.querySelector('input[name="search_mode"]:checked')?.value || 'brand';

            if (q.length < 1) {
                medBox.style.display = 'none';
                medBox.innerHTML = '';
                return;
            }

            medTimer = setTimeout(() => {
                fetch(`/billing/search/medicines?q=${encodeURIComponent(q)}&mode=${encodeURIComponent(mode)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    const results = Array.isArray(data.results) ? data.results : [];
                    medBox.innerHTML = '';

                    if (!results.length) {
                        medBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small">No matching medicines found.</div>`;
                    } else {
                        results.forEach(item => {
                            const row = document.createElement('div');
                            row.className = 'pos-suggest-row';
                            row.innerHTML = `
                                <div class="pos-suggest-title">${item.product_name || item.name}</div>
                                <div class="pos-suggest-sub">${item.composition || ''} • Pack: ${item.pack_size || '1x10'}</div>
                            `;
                            row.addEventListener('click', function() {
                                chooseMedicine(item);
                            });
                            medBox.appendChild(row);
                        });
                    }
                    medBox.style.display = 'block';
                })
                .catch(() => {
                    medBox.innerHTML = `<div class="p-3 text-center text-danger font-monospace extra-small">Error searching medicines.</div>`;
                    medBox.style.display = 'block';
                });
            }, 100);
        });
    }

    // -------------------------------------------------------------------------
    // 2. CUSTOMER SEARCH AUTOCOMPLETE
    // -------------------------------------------------------------------------
    let custTimer = null;
    function setupCustSearch(inputEl, targetBox) {
        if (!inputEl || !targetBox) return;

        inputEl.addEventListener('input', function() {
            clearTimeout(custTimer);
            const q = this.value.trim();

            if (q.length < 1) {
                targetBox.style.display = 'none';
                targetBox.innerHTML = '';
                return;
            }

            custTimer = setTimeout(() => {
                fetch(`/billing/search/customers?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    const customers = Array.isArray(data.results) ? data.results : [];
                    targetBox.innerHTML = '';

                    if (!customers.length) {
                        targetBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small">No matching customers.</div>`;
                    } else {
                        customers.forEach(c => {
                            const row = document.createElement('div');
                            row.className = 'pos-suggest-row d-flex justify-content-between align-items-center';
                            row.innerHTML = `
                                <strong style="font-size:13px;">${c.name}</strong>
                                <span class="font-monospace text-success extra-small"><i class="bi bi-telephone-fill me-1"></i>${c.mobile || c.phone || ''}</span>
                            `;
                            row.addEventListener('click', function() {
                                selectedCustomer = c;
                                custInput.value = c.name;
                                if (mobileInput) mobileInput.value = c.mobile || c.phone || '';
                                targetBox.style.display = 'none';
                            });
                            targetBox.appendChild(row);
                        });
                    }
                    targetBox.style.display = 'block';
                })
                .catch(() => {
                    targetBox.innerHTML = `<div class="p-3 text-center text-danger font-monospace extra-small">Error searching customers.</div>`;
                    targetBox.style.display = 'block';
                });
            }, 100);
        });
    }

    setupCustSearch(custInput, custBox);
    setupCustSearch(mobileInput, mobileBox);

    document.addEventListener('click', function(e) {
        if (medInput && !medInput.contains(e.target) && !medBox.contains(e.target)) medBox.style.display = 'none';
        if (custInput && !custInput.contains(e.target) && !custBox.contains(e.target)) custBox.style.display = 'none';
        if (mobileInput && !mobileInput.contains(e.target) && !mobileBox.contains(e.target)) mobileBox.style.display = 'none';
    });

    // -------------------------------------------------------------------------
    // 3. MEDICINE SELECTION & BATCH HANDLING
    // -------------------------------------------------------------------------
    function chooseMedicine(item) {
        medBox.style.display = 'none';
        selectedMedicine = item;

        const container = document.getElementById('batchSelectorContainer');
        const nameEl = document.getElementById('batchSelProdName');
        const bodyEl = document.getElementById('batchSelBody');
        const qtyEl = document.getElementById('batchQtyInput');

        nameEl.innerText = item.product_name || item.name;
        bodyEl.innerHTML = '';

        const batches = Array.isArray(item.batches) && item.batches.length ? item.batches : [
            { id: 9999, batch_no: 'DEFAULT', expiry_date: '12/2027', mrp: item.mrp || 100, price: item.price || 100, stock_qty: 50 }
        ];

        let html = `
            <table class="table table-sm table-bordered align-middle mb-0 font-monospace extra-small">
                <thead class="bg-light">
                    <tr>
                        <th>BATCH NO</th>
                        <th>EXPIRY</th>
                        <th class="text-end">MRP</th>
                        <th class="text-end">PRICE</th>
                        <th class="text-center">STOCK</th>
                    </tr>
                </thead>
                <tbody>
        `;

        batches.forEach((b, idx) => {
            html += `
                <tr class="cursor-pointer ${idx === 0 ? 'table-success' : ''}" onclick="selectBatchIndex(${idx})">
                    <td class="fw-bold">${b.batch_no}</td>
                    <td>${b.expiry_date || b.expiry || '12/2027'}</td>
                    <td class="text-end">₹ ${(parseFloat(b.mrp) || 0).toFixed(2)}</td>
                    <td class="text-end fw-bold text-success">₹ ${(parseFloat(b.price || b.mrp) || 0).toFixed(2)}</td>
                    <td class="text-center fw-bold">${b.stock_qty ?? 50}</td>
                </tr>
            `;
        });

        html += `</tbody></table>`;
        bodyEl.innerHTML = html;

        selectedBatch = batches[0];
        window.currentBatches = batches;

        qtyEl.value = 1;
        container.style.display = 'block';

        setTimeout(() => {
            qtyEl.focus();
            qtyEl.select();
        }, 150);
    }

    window.selectBatchIndex = function(idx) {
        if (window.currentBatches && window.currentBatches[idx]) {
            selectedBatch = window.currentBatches[idx];
        }
    };

    window.closeBatchSelector = function() {
        document.getElementById('batchSelectorContainer').style.display = 'none';
    };

    window.addSelectedBatchToCart = function() {
        if (!selectedMedicine || !selectedBatch) return;

        const qtyEl = document.getElementById('batchQtyInput');
        const qty = parseInt(qtyEl.value) || 1;
        const mrp = parseFloat(selectedBatch.mrp) || 0;
        const price = parseFloat(selectedBatch.price || selectedBatch.mrp) || mrp;
        const discPercent = 0;
        const gstRate = parseFloat(selectedMedicine.gst_rate) || 12;

        const existingIndex = cartItems.findIndex(i => i.product_id === selectedMedicine.id && i.batch_id === selectedBatch.id);

        if (existingIndex !== -1) {
            cartItems[existingIndex].qty += qty;
        } else {
            cartItems.push({
                product_id: selectedMedicine.id,
                product_code: selectedMedicine.product_code || ('PRD-' + selectedMedicine.id),
                name: selectedMedicine.product_name || selectedMedicine.name,
                composition: selectedMedicine.composition || '',
                batch_id: selectedBatch.id,
                batch_no: selectedBatch.batch_no,
                expiry: selectedBatch.expiry_date || selectedBatch.expiry || '12/2027',
                mrp: mrp,
                price: price,
                qty: qty,
                disc_percent: discPercent,
                gst_rate: gstRate,
            });
        }

        closeBatchSelector();
        renderCart();

        if (medInput) {
            medInput.value = '';
            medInput.focus();
        }
    };

    document.getElementById('batchQtyInput').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addSelectedBatchToCart();
        }
    });

    // -------------------------------------------------------------------------
    // 4. CART TABLE RENDER & BILL SAVE
    // -------------------------------------------------------------------------
    function renderCart() {
        const tbody = document.getElementById('saleTableTbody');
        tbody.innerHTML = '';

        if (!cartItems.length) {
            tbody.innerHTML = `
                <tr id="emptyCartRow">
                    <td colspan="11" class="text-center py-5 text-muted">
                        <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <span class="fw-bold">No medicines added to sale bill.</span><br>
                        <span class="extra-small">Type in medicine search bar above to start billing.</span>
                    </td>
                </tr>
            `;
            updateFooter(0, 0, 0);
            return;
        }

        let totalQty = 0;
        let grandTotal = 0;

        cartItems.forEach((item, index) => {
            const lineAmount = (item.price * item.qty) * (1 - (item.disc_percent / 100));
            totalQty += item.qty;
            grandTotal += lineAmount;

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center font-monospace">${index + 1}</td>
                <td class="font-monospace extra-small text-muted">${item.product_code}</td>
                <td>
                    <strong class="text-dark d-block">${item.name}</strong>
                    <span class="extra-small text-muted">${item.composition}</span>
                </td>
                <td class="font-monospace fw-bold text-success">${item.batch_no}</td>
                <td class="font-monospace extra-small">${item.expiry}</td>
                <td class="text-end font-monospace">₹ ${item.mrp.toFixed(2)}</td>
                <td class="text-center">
                    <input type="number" class="form-control form-control-sm text-center font-monospace fw-bold p-1" style="width:65px; margin:auto;" value="${item.qty}" min="1" onchange="updateQty(${index}, this.value)">
                </td>
                <td class="text-end font-monospace">${item.disc_percent}%</td>
                <td class="text-end font-monospace">${item.gst_rate}%</td>
                <td class="text-end font-monospace fw-bold text-dark">₹ ${lineAmount.toFixed(2)}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-link text-danger p-0 border-0" onclick="removeItem(${index})"><i class="bi bi-trash fs-6"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        updateFooter(cartItems.length, totalQty, grandTotal);
    }

    window.updateQty = function(index, val) {
        const q = parseInt(val) || 1;
        cartItems[index].qty = q;
        renderCart();
    };

    window.removeItem = function(index) {
        cartItems.splice(index, 1);
        renderCart();
    };

    window.clearCart = function() {
        cartItems = [];
        renderCart();
    };

    function updateFooter(count, qty, total) {
        document.getElementById('footerItemCount').innerText = count;
        document.getElementById('footerTotalQty').innerText = qty;
        document.getElementById('footerNetPayable').innerText = '₹ ' + total.toFixed(2);
    }

    window.saveBill = function(status = 'Completed') {
        if (!cartItems.length) {
            alert('Please add at least one medicine to the bill before saving.');
            return;
        }

        const payload = {
            _token: '{{ csrf_token() }}',
            customer_name: custInput ? custInput.value.trim() : '',
            customer_phone: mobileInput ? mobileInput.value.trim() : '',
            doctor_name: document.getElementById('doctorName')?.value.trim() || '',
            payment_method: document.getElementById('paymentMode')?.value || 'cash',
            status: status,
            items: cartItems.map(i => ({
                product_id: i.product_id,
                batch_id: i.batch_id,
                batch_no: i.batch_no,
                qty: i.qty,
                mrp: i.mrp,
                price: i.price,
                discount: i.disc_percent
            }))
        };

        const targetRoute = status === 'Hold' ? '/billing-new/hold' : '/billing-new/store';

        fetch(targetRoute, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(`✓ Bill ${data.bill_no || data.bill_number} saved successfully!`);
                cartItems = [];
                renderCart();
                if (custInput) custInput.value = '';
                if (mobileInput) mobileInput.value = '';
            } else {
                alert('Billing Exception: ' + (data.message || 'Unable to save bill.'));
            }
        })
        .catch(err => {
            alert('Server Error saving bill: ' + err.message);
        });
    };

});
</script>
@endpush
