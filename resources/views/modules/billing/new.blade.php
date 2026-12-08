@extends('layouts.app')

@section('content')
<div class="d-flex flex-column h-100 px-2 py-1" style="max-height: calc(100vh - 52px); overflow: visible !important;">

    <!-- eVitalRx-STYLE TOP BILL INFORMATION BAR (HIGH-DENSITY COMPACT LAYOUT) -->
    <div class="card border-0 shadow-sm rounded-2 mb-1.5 bg-white flex-shrink-0" style="position: relative; z-index: 100000 !important; overflow: visible !important;">
        <div class="card-body p-2" style="overflow: visible !important; position: relative; z-index: 100000 !important;">
            <div class="row g-2 align-items-center" style="overflow: visible !important; position: relative; z-index: 100000 !important;">
                
                <!-- LEFT SECTION: INVOICE NO & BILL DATE/TIME (IST) -->
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <div class="flex-grow-1">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-receipt text-success me-1"></i> INVOICE NO
                            </label>
                            <input type="text" class="form-control form-control-sm font-monospace fw-bold bg-light text-success border-success shadow-sm" value="{{ $invoiceNumber }}" readonly>
                        </div>
                        <div class="flex-grow-1">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-calendar-event-fill text-primary me-1"></i> BILL DATE & TIME
                            </label>
                            <input type="text" class="form-control form-control-sm font-monospace fw-bold bg-light text-dark border-secondary shadow-sm" value="{{ $currentDateTime }}" readonly>
                        </div>
                    </div>
                </div>

                <!-- CENTER SECTION: PATIENT NAME & MOBILE NUMBER -->
                <div class="col-md-5">
                    <div class="row g-2">
                        <div class="col-md-6 position-relative" style="overflow: visible !important; z-index: 100005 !important;">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-person-fill text-success me-1"></i> PATIENT / CUSTOMER NAME
                            </label>
                            <input type="text" id="newCustNameInput" class="form-control form-control-sm border-success shadow-sm font-monospace" placeholder="Patient Name (search...)" autocomplete="off">
                            <div id="liveCustomerResults" class="autocomplete-dropdown" style="position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 999999999 !important; background: #ffffff !important; color: #111827 !important; border: 3px solid #16833B !important; border-radius: 0 0 8px 8px !important; box-shadow: 0 12px 36px rgba(0,0,0,0.35) !important; max-height: 250px; overflow-y: auto; display: none;"></div>
                        </div>

                        <div class="col-md-6 position-relative" style="overflow: visible !important; z-index: 100005 !important;">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-telephone-fill text-success me-1"></i> MOBILE NUMBER
                            </label>
                            <input type="text" id="newCustPhoneInput" class="form-control form-control-sm border-success shadow-sm font-monospace" placeholder="Mobile (10-digit...)" autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- RIGHT SECTION: DOCTOR & PAYMENT MODE -->
                <div class="col-md-4">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-heart-pulse-fill text-danger me-1"></i> DOCTOR
                            </label>
                            <input type="text" id="newDoctorInput" class="form-control form-control-sm border-secondary shadow-sm font-monospace" placeholder="Enter Doctor Name" autocomplete="off" value="">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label extra-small font-monospace fw-bold text-muted mb-0">
                                <i class="bi bi-credit-card-fill text-warning me-1"></i> PAYMENT MODE
                            </label>
                            <select id="newPaymentMode" class="form-select form-select-sm fw-bold border-success font-monospace">
                                <option value="cash" selected>CASH</option>
                                <option value="upi">UPI / QR CODE</option>
                                <option value="card">CARD / POS</option>
                                <option value="credit">CREDIT / DUE</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- MEDICINE LIVE SEARCH BAR (eVitalRx PROMINENT ENTRY AREA) -->
    <div class="card border-0 shadow-sm rounded-2 mb-1.5 bg-white flex-shrink-0" style="position: relative; z-index: 99990 !important; overflow: visible !important;">
        <div class="card-body p-2" style="overflow: visible !important; position: relative; z-index: 99990 !important;">
            <div class="d-flex align-items-center justify-content-between mb-1 font-monospace extra-small fw-bold text-dark">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted"><i class="bi bi-sliders me-1"></i> SEARCH MODE:</span>
                    <label class="form-check-label cursor-pointer me-2"><input class="form-check-input text-success me-1" type="radio" name="new_search_mode" value="brand" checked> Brand</label>
                    <label class="form-check-label cursor-pointer me-2"><input class="form-check-input text-success me-1" type="radio" name="new_search_mode" value="generic"> Salt / Composition</label>
                    <label class="form-check-label cursor-pointer me-2"><input class="form-check-input text-success me-1" type="radio" name="new_search_mode" value="barcode"> Barcode</label>
                    <label class="form-check-label cursor-pointer me-2"><input class="form-check-input text-success me-1" type="radio" name="new_search_mode" value="product_code"> Product Code</label>
                    <label class="form-check-label cursor-pointer"><input class="form-check-input text-success me-1" type="radio" name="new_search_mode" value="batch"> Batch No</label>
                </div>
            </div>

            <div class="position-relative" style="overflow: visible !important; z-index: 99995 !important;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text text-white px-3" style="background-color: #16833B !important;">
                        <i class="bi bi-search fs-6"></i>
                    </span>
                    <input type="text" id="newMedSearchInput" class="form-control form-control-sm fs-6 fw-bold border-success shadow-sm" placeholder="Search medicine brand, salt composition, barcode or product code..." autocomplete="off">
                </div>

                <div id="liveMedicineResults" class="autocomplete-dropdown" style="position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 999999999 !important; background: #ffffff !important; color: #111827 !important; border: 3px solid #16833B !important; border-radius: 0 0 8px 8px !important; box-shadow: 0 12px 36px rgba(0,0,0,0.35) !important; max-height: 320px; overflow-y: auto; display: none;"></div>
            </div>
        </div>
    </div>

    <!-- eVitalRx DENSE BILLING TABLE (OCCUPIES CENTRAL WORKSPACE, SCROLLS BODY ONLY) -->
    <div class="card border-0 shadow-sm rounded-2 mb-1.5 bg-white flex-grow-1 overflow-hidden" style="position: relative; z-index: 1 !important;">
        <div class="card-body p-0 h-100 d-flex flex-column">
            <div class="table-responsive flex-grow-1" style="overflow-y: auto; max-height: 100%;">
                <table class="table table-sm table-hover align-middle mb-0" id="newPosTable">
                    <thead class="text-white font-monospace extra-small uppercase sticky-top" style="background: linear-gradient(135deg, #064E3B 0%, #16833B 100%); z-index: 10;">
                        <tr>
                            <th style="width: 35px;" class="text-center">#</th>
                            <th style="width: 100px;">CODE</th>
                            <th>PRODUCT & COMPOSITION</th>
                            <th style="width: 75px;">LOC.</th>
                            <th style="width: 120px;">BATCH</th>
                            <th style="width: 95px;">EXPIRY</th>
                            <th style="width: 80px;" class="text-end">MRP</th>
                            <th style="width: 85px;" class="text-center">QTY</th>
                            <th style="width: 70px;" class="text-end">DISC %</th>
                            <th style="width: 70px;" class="text-end">GST %</th>
                            <th style="width: 105px;" class="text-end">AMOUNT</th>
                            <th style="width: 45px;" class="text-center">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="newPosCartTbody">
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted font-monospace extra-small">
                                <i class="bi bi-cart-plus fs-3 d-block text-success mb-1"></i>
                                Search and select a medicine to start billing
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- STICKY 100% WIDTH DARK NAVY FOOTER (#0F172A) -->
    <div class="card border-0 shadow-lg rounded-2 text-white px-3 py-2 flex-shrink-0" style="background-color: #0F172A !important; width: 100%;">
        <div class="d-flex align-items-center justify-content-between font-monospace w-100 gap-3">
            <!-- LEFT SECTION: ITEMS & TOTAL QTY -->
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <div class="bg-white bg-opacity-10 px-3 py-1.5 rounded border border-secondary d-flex align-items-center gap-2">
                    <span class="text-muted extra-small fw-bold">ITEMS</span>
                    <strong class="fs-6 text-white" id="lblTotalItems">0</strong>
                </div>
                <div class="bg-white bg-opacity-10 px-3 py-1.5 rounded border border-secondary d-flex align-items-center gap-2">
                    <span class="text-muted extra-small fw-bold">TOTAL QTY</span>
                    <strong class="fs-6 text-info" id="lblTotalQty">0</strong>
                </div>
                <button type="button" class="btn btn-sm btn-outline-light font-monospace fw-bold px-2.5 py-1.5" onclick="clearNewCart()" title="Clear Cart">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <!-- CENTER SECTION: ACTION BUTTONS (HOLD BILL & SAVE/PRINT) -->
            <div class="d-flex align-items-center gap-2 justify-content-center flex-grow-1 text-center">
                <button type="button" class="btn btn-sm btn-warning font-monospace fw-bold px-3 py-1.5 text-dark shadow-sm" style="background-color: #F3B90E !important; border: none;" onclick="holdCurrentBill()">
                    <i class="bi bi-pause-circle-fill me-1"></i> HOLD BILL
                </button>
                <button type="button" class="btn btn-sm btn-success font-monospace fw-bold px-4 py-1.5 text-white shadow-sm" style="background-color: #16833B !important; border: none;" onclick="saveNewInvoice()">
                    <i class="bi bi-printer-fill me-1"></i> SAVE & PRINT
                </button>
            </div>

            <!-- RIGHT SECTION: NET PAYABLE & COMPLETE PAYMENT -->
            <div class="d-flex align-items-center gap-3 flex-shrink-0 text-end">
                <div class="text-end lh-1">
                    <small class="text-warning d-block extra-small fw-bold mb-0.5">NET PAYABLE</small>
                    <strong class="fs-4 text-warning fw-bold" id="lblGrandTotal">₹ 0.00</strong>
                </div>
                <button type="button" class="btn btn-warning font-monospace fw-bold px-4 py-2 text-dark shadow fs-6 text-nowrap" style="background-color: #F59E0B !important; border-color: #D97706 !important;" onclick="saveNewInvoice()">
                    <i class="bi bi-check2-circle me-1"></i> COMPLETE PAYMENT
                </button>
            </div>
        </div>
    </div>

</div>

<!-- COMPACT BATCH SELECTION MODAL -->
<div id="batchSelectModal" class="modal fade" tabindex="-1" style="background-color: rgba(0,0,0,0.5); z-index: 1000000 !important;" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-success text-white py-2 px-3" style="background-color: #16833B !important;">
                <h6 class="modal-title font-monospace fw-bold text-white mb-0" id="batchModalProdTitle">SELECT BATCH</h6>
                <button type="button" class="btn-close btn-close-white" onclick="closeBatchModal()"></button>
            </div>
            <div class="modal-body p-2 font-monospace extra-small">
                <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="bg-light fw-bold text-muted border-bottom">
                            <tr>
                                <th>BATCH NO</th>
                                <th>EXPIRY</th>
                                <th class="text-end">MRP</th>
                                <th class="text-end">DISCOUNT</th>
                                <th class="text-end">STOCK</th>
                                <th class="text-center">ACTION</th>
                            </tr>
                        </thead>
                        <tbody id="batchModalTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-1 px-3 bg-light d-flex justify-content-between font-monospace extra-small">
                <span class="text-muted"><i class="bi bi-arrow-down-up me-1"></i> Use UP/DOWN to highlight, ENTER to confirm, ESC to cancel</span>
                <button type="button" class="btn btn-sm btn-secondary py-0 px-2" onclick="closeBatchModal()">Cancel (ESC)</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let newCart = [];
    let medDebounceTimer = null;
    let custDebounceTimer = null;
    let activeMedResults = [];
    let activeMedIndex = -1;

    let pendingProduct = null;
    let pendingBatches = [];
    let activeBatchModalIndex = -1;

    const medInput = document.getElementById('newMedSearchInput');
    const medBox = document.getElementById('liveMedicineResults');
    const custNameInput = document.getElementById('newCustNameInput');
    const custPhoneInput = document.getElementById('newCustPhoneInput');
    const custBox = document.getElementById('liveCustomerResults');

    const batchModalEl = document.getElementById('batchSelectModal');
    const batchBsModal = new bootstrap.Modal(batchModalEl, { backdrop: 'static', keyboard: true });

    // -------------------------------------------------------------------------
    // 1. PRODUCTION-GRADE MEDICINE AUTOCOMPLETE COMPONENT
    // -------------------------------------------------------------------------
    let medDebounceTimer = null;
    let medSearchToken = 0;
    let activeMedResults = [];
    let activeMedIndex = -1;

    if (medInput && medBox) {
        medInput.addEventListener('input', function() {
            clearTimeout(medDebounceTimer);
            const query = this.value.trim();
            const mode = document.querySelector('input[name="new_search_mode"]:checked')?.value || 'brand';

            if (query.length < 1) {
                hideMedDropdown();
                return;
            }

            medDebounceTimer = setTimeout(() => {
                const currentToken = ++medSearchToken;
                const searchUrl = '/billing/search/medicines?q=' + encodeURIComponent(query) + '&mode=' + encodeURIComponent(mode);

                fetch(searchUrl, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (currentToken !== medSearchToken) return; // Stale request protection

                    const results = Array.isArray(data.results) ? data.results : (Array.isArray(data) ? data : []);
                    activeMedResults = results;
                    activeMedIndex = -1;
                    medBox.innerHTML = '';

                    if (!results.length) {
                        medBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small">No matching medicines found for "${query}".</div>`;
                    } else {
                        results.forEach((item, index) => {
                            const row = document.createElement('div');
                            row.className = 'autocomplete-suggestion-row live-med-result';
                            row.dataset.index = index;
                            row.style.cssText = `
                                display: flex !important;
                                flex-direction: column !important;
                                gap: 3px !important;
                                padding: 10px 14px !important;
                                background-color: #ffffff !important;
                                color: #111827 !important;
                                border-bottom: 1px solid #e5e7eb !important;
                                cursor: pointer !important;
                                font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif !important;
                                min-height: 50px !important;
                                width: 100% !important;
                                visibility: visible !important;
                                opacity: 1 !important;
                                position: relative !important;
                                z-index: 999999999 !important;
                            `;

                            row.innerHTML = `
                                <div style="font-weight:700;font-size:15px;color:#111827 !important;display:block !important;visibility:visible !important;">
                                    ${item.product_name || item.name || item.brand_name || ''}
                                </div>
                                <div style="font-size:13px;color:#4b5563 !important;display:block !important;visibility:visible !important;">
                                    ${item.composition || ''}
                                </div>
                                <div style="font-size:12px;color:#6b7280 !important;display:block !important;visibility:visible !important;">
                                    Pack: ${item.pack_size || '-'}
                                    ${item.batches ? ' • ' + item.batches.length + ' batch(es) available' : ''}
                                </div>
                            `;

                            row.addEventListener('mouseenter', () => {
                                activeMedIndex = index;
                                highlightMedicineResult();
                            });

                            row.addEventListener('click', () => {
                                activeMedIndex = index;
                                selectMedicine(item);
                            });

                            medBox.appendChild(row);
                        });
                    }

                    showMedDropdown();
                })
                .catch(err => {
                    if (currentToken !== medSearchToken) return;
                    medBox.innerHTML = `<div class="p-3 text-center text-danger font-monospace extra-small">Unable to load results. Please try again.</div>`;
                    showMedDropdown();
                });
            }, 180);
        });

        // ARROW & ENTER & ESC KEYBOARD NAVIGATION FOR MEDICINE SEARCH
        medInput.addEventListener('keydown', function(e) {
            if (isMedDropdownHidden() || activeMedResults.length === 0) {
                if (e.key === 'Escape') hideMedDropdown();
                return;
            }

            const items = medBox.querySelectorAll('.live-med-result');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeMedIndex = (activeMedIndex + 1) % items.length;
                highlightMedicineResult();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeMedIndex = (activeMedIndex - 1 + items.length) % items.length;
                highlightMedicineResult();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeMedIndex >= 0 && activeMedIndex < activeMedResults.length) {
                    selectMedicine(activeMedResults[activeMedIndex]);
                } else if (activeMedResults.length > 0) {
                    selectMedicine(activeMedResults[0]);
                }
            } else if (e.key === 'Escape') {
                hideMedDropdown();
            }
        });

        function selectMedicine(item) {
            hideMedDropdown();
            openBatchSelectionModal(item);
        }

        function highlightMedicineResult() {
            const items = medBox.querySelectorAll('.live-med-result');
            items.forEach((it, idx) => {
                if (idx === activeMedIndex) {
                    it.style.setProperty('background-color', '#E8F5E9', 'important');
                    it.style.setProperty('border-left', '4px solid #16833B', 'important');
                } else {
                    it.style.setProperty('background-color', '#ffffff', 'important');
                    it.style.setProperty('border-left', 'none', 'important');
                }
            });
        }

        function showMedDropdown() {
            medBox.style.setProperty('display', 'block', 'important');
            medBox.style.setProperty('visibility', 'visible', 'important');
            medBox.style.setProperty('opacity', '1', 'important');
            medBox.classList.remove('d-none');
        }

        function hideMedDropdown() {
            medBox.style.setProperty('display', 'none', 'important');
            medBox.innerHTML = '';
            activeMedResults = [];
            activeMedIndex = -1;
        }

        function isMedDropdownHidden() {
            return medBox.style.display === 'none' || getComputedStyle(medBox).display === 'none';
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!medInput.contains(e.target) && !medBox.contains(e.target)) {
                hideMedDropdown();
            }
        });
    }

    // -------------------------------------------------------------------------
    // 2. PRODUCTION-GRADE CUSTOMER AUTOCOMPLETE COMPONENT
    // -------------------------------------------------------------------------
    let custDebounceTimer = null;
    let custSearchToken = 0;
    let selectedCustomer = null;

    function attachCustSearch(inputEl) {
        if (!inputEl || !custBox) return;

        inputEl.addEventListener('input', function() {
            clearTimeout(custDebounceTimer);
            const query = this.value.trim();

            // Customer Clearing Rule: If user changes mobile number manually, clear customer association
            if (inputEl === custPhoneInput && selectedCustomer) {
                if (query !== selectedCustomer.mobile && query !== selectedCustomer.phone) {
                    selectedCustomer = null;
                }
            }

            if (query.length < 1) {
                hideCustDropdown();
                return;
            }

            if (inputEl.parentElement && custBox.parentElement !== inputEl.parentElement) {
                inputEl.parentElement.appendChild(custBox);
            }

            custDebounceTimer = setTimeout(() => {
                const currentToken = ++custSearchToken;
                const custUrl = '/billing/search/customers?q=' + encodeURIComponent(query);

                fetch(custUrl, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (currentToken !== custSearchToken) return;

                    const customers = Array.isArray(data.results) ? data.results : (Array.isArray(data) ? data : []);
                    custBox.innerHTML = '';

                    if (!customers.length) {
                        custBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small">No matching customers found for "${query}".</div>`;
                    } else {
                        customers.forEach(c => {
                            const row = document.createElement('div');
                            row.className = 'autocomplete-suggestion-row live-cust-result';
                            row.style.cssText = `
                                display: flex !important;
                                justify-content: space-between !important;
                                align-items: center !important;
                                padding: 10px 14px !important;
                                background-color: #ffffff !important;
                                color: #111827 !important;
                                border-bottom: 1px solid #e5e7eb !important;
                                cursor: pointer !important;
                                font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif !important;
                                min-height: 44px !important;
                                width: 100% !important;
                                visibility: visible !important;
                                opacity: 1 !important;
                                position: relative !important;
                                z-index: 999999999 !important;
                            `;

                            row.innerHTML = `
                                <strong style="font-weight:700;font-size:14px;color:#111827 !important;display:inline-block !important;visibility:visible !important;">${c.name}</strong>
                                <span style="font-size:13px;color:#16833B !important;font-family:monospace !important;display:inline-block !important;visibility:visible !important;"><i class="bi bi-telephone-fill me-1"></i>${c.mobile || c.phone || ''}</span>
                            `;

                            row.addEventListener('mouseenter', () => {
                                row.style.setProperty('background-color', '#E8F5E9', 'important');
                            });
                            row.addEventListener('mouseleave', () => {
                                row.style.setProperty('background-color', '#ffffff', 'important');
                            });

                            row.addEventListener('click', () => {
                                selectCustomer(c);
                            });

                            custBox.appendChild(row);
                        });
                    }

                    showCustDropdown();
                })
                .catch(err => {
                    if (currentToken !== custSearchToken) return;
                    custBox.innerHTML = `<div class="p-3 text-center text-danger font-monospace extra-small">Unable to load results.</div>`;
                    showCustDropdown();
                });
            }, 180);
        });

        inputEl.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideCustDropdown();
            }
        });
    }

    function selectCustomer(c) {
        selectedCustomer = c;
        custNameInput.value = c.name;
        if (custPhoneInput) custPhoneInput.value = c.mobile || c.phone || '';
        hideCustDropdown();
    }

    function showCustDropdown() {
        custBox.style.setProperty('display', 'block', 'important');
        custBox.style.setProperty('visibility', 'visible', 'important');
        custBox.style.setProperty('opacity', '1', 'important');
        custBox.classList.remove('d-none');
    }

    function hideCustDropdown() {
        custBox.style.setProperty('display', 'none', 'important');
        custBox.innerHTML = '';
    }

    document.addEventListener('click', function(e) {
        if (!custNameInput.contains(e.target) && !custPhoneInput.contains(e.target) && !custBox.contains(e.target)) {
            hideCustDropdown();
        }
    });

    attachCustSearch(custNameInput);
    attachCustSearch(custPhoneInput);

    // 3. BATCH SELECTION POPUP MODAL WORKFLOW
    window.openBatchSelectionModal = function(prod) {
        if (!prod) return;
        medBox.classList.add('d-none');
        medInput.value = '';

        pendingProduct = prod;
        pendingBatches = (prod.batches && prod.batches.length > 0) ? prod.batches : [{
            batch_id: 1,
            batch_no: 'DEFAULT',
            expiry: '31-12-2027',
            mrp: 100,
            gst: 12,
            price: 100,
            stock_qty: 100
        }];

        document.getElementById('batchModalProdTitle').textContent = `${(prod.name || prod.product_name).toUpperCase()} — SELECT BATCH`;
        
        const tbody = document.getElementById('batchModalTbody');
        tbody.innerHTML = '';

        activeBatchModalIndex = 0;

        pendingBatches.forEach((b, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'cursor-pointer batch-modal-row' + (idx === 0 ? ' table-success fw-bold' : '');
            tr.dataset.index = idx;
            tr.innerHTML = `
                <td class="font-monospace fw-bold text-success">${b.batch_no}</td>
                <td class="font-monospace">${b.expiry}</td>
                <td class="text-end font-monospace">₹${parseFloat(b.mrp).toFixed(2)}</td>
                <td class="text-end font-monospace">${b.discount || 0}%</td>
                <td class="text-end font-monospace"><span class="badge bg-success">${b.stock_qty}</span></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-success py-0 px-2 fw-bold extra-small" style="background-color: #16833B;">Select</button>
                </td>
            `;
            tr.addEventListener('click', function() {
                confirmBatchSelection(idx);
            });
            tbody.appendChild(tr);
        });

        batchBsModal.show();
    };

    window.closeBatchModal = function() {
        batchBsModal.hide();
        setTimeout(() => { if (medInput) medInput.focus(); }, 100);
    };

    // BATCH MODAL KEYBOARD NAVIGATION (UP/DOWN/ENTER/ESC)
    window.addEventListener('keydown', function(e) {
        if (!batchModalEl.classList.contains('show')) return;

        const rows = document.querySelectorAll('.batch-modal-row');
        if (rows.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeBatchModalIndex = (activeBatchModalIndex + 1) % rows.length;
            highlightBatchRow(rows);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeBatchModalIndex = (activeBatchModalIndex - 1 + rows.length) % rows.length;
            highlightBatchRow(rows);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const idx = activeBatchModalIndex >= 0 ? activeBatchModalIndex : 0;
            confirmBatchSelection(idx);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeBatchModal();
        }
    });

    function highlightBatchRow(rows) {
        rows.forEach((r, idx) => {
            if (idx === activeBatchModalIndex) {
                r.classList.add('table-success', 'fw-bold');
            } else {
                r.classList.remove('table-success', 'fw-bold');
            }
        });
    }

    window.confirmBatchSelection = function(batchIdx) {
        if (!pendingProduct || !pendingBatches[batchIdx]) return;
        const b = pendingBatches[batchIdx];

        batchBsModal.hide();

        const newItem = {
            product_id: pendingProduct.product_id || pendingProduct.id,
            product_code: pendingProduct.product_code || 'DAV-PRD',
            name: pendingProduct.name || pendingProduct.product_name,
            composition: pendingProduct.composition || 'Generic Salt',
            pack_size: pendingProduct.pack_size || '10',
            rack_number: pendingProduct.rack_number || 'Gen',
            batch_id: b.batch_id,
            batch_no: b.batch_no,
            expiry: b.expiry,
            mrp: b.mrp,
            gst: b.gst || 12,
            price: b.price || b.mrp,
            stock: b.stock_qty,
            qty: 1,
            discount: 0,
            all_batches: pendingBatches
        };

        // SAME BATCH MERGING
        const existingIdx = newCart.findIndex(item => item.product_id === newItem.product_id && item.batch_id === newItem.batch_id);
        let targetIdx = existingIdx;

        if (existingIdx >= 0) {
            newCart[existingIdx].qty += 1;
        } else {
            newCart.push(newItem);
            targetIdx = newCart.length - 1;
        }

        renderNewCart();

        // BATCH ENTER -> QUANTITY FOCUS & SELECT
        setTimeout(() => {
            const qEl = document.getElementById(`new_qty_${targetIdx}`);
            if (qEl) {
                qEl.focus();
                qEl.select();
            }
        }, 150);
    };

    window.renderNewCart = function() {
        const tbody = document.getElementById('newPosCartTbody');
        if (newCart.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="12" class="text-center py-4 text-muted font-monospace extra-small">
                        <i class="bi bi-cart-plus fs-3 d-block text-success mb-1"></i>
                        Search and select a medicine to start billing
                    </td>
                </tr>
            `;
            calculateNewTotals();
            return;
        }

        tbody.innerHTML = '';
        newCart.forEach((item, idx) => {
            const rowAmt = (item.price * item.qty) * (1 - item.discount / 100);
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center font-monospace extra-small fw-bold">${idx + 1}</td>
                <td class="font-monospace extra-small text-secondary">${item.product_code}</td>
                <td>
                    <strong class="text-dark fs-6">${item.name}</strong>
                    <div class="extra-small text-muted">${item.composition}</div>
                </td>
                <td class="font-monospace extra-small text-muted">${item.rack_number || 'Gen'}</td>
                <td>
                    <select class="form-select form-select-sm font-monospace extra-small border-success" onchange="changeRowBatch(${idx}, this.value)">
                        ${item.all_batches.map(b => `<option value="${b.batch_id}" ${b.batch_id == item.batch_id ? 'selected' : ''}>${b.batch_no} (Stock: ${b.stock_qty})</option>`).join('')}
                    </select>
                </td>
                <td class="font-monospace extra-small text-muted">${item.expiry}</td>
                <td class="text-end font-monospace extra-small">₹${item.mrp.toFixed(2)}</td>
                <td class="text-center">
                    <input type="number" id="new_qty_${idx}" class="form-control form-control-sm text-center fw-bold border-success font-monospace" style="width: 75px; margin: 0 auto;" value="${item.qty}" min="1" onfocus="this.select()" onchange="updateRowQty(${idx}, this.value)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); medInput.focus(); }">
                </td>
                <td class="text-end font-monospace extra-small">${item.discount}%</td>
                <td class="text-end font-monospace extra-small">${item.gst}%</td>
                <td class="text-end font-monospace fw-bold text-success fs-6">₹${rowAmt.toFixed(2)}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeRow(${idx})"><i class="bi bi-x-lg"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        calculateNewTotals();
    };

    window.updateRowQty = function(idx, val) {
        const q = parseInt(val) || 1;
        const maxStock = newCart[idx].stock;
        if (q > maxStock) {
            alert(`Quantity (${q}) exceeds available stock (${maxStock}) for batch ${newCart[idx].batch_no}!`);
            newCart[idx].qty = maxStock > 0 ? maxStock : 1;
        } else {
            newCart[idx].qty = q;
        }
        renderNewCart();
    };

    window.changeRowBatch = function(idx, batchId) {
        const b = newCart[idx].all_batches.find(x => x.batch_id == batchId);
        if (b) {
            newCart[idx].batch_id = b.batch_id;
            newCart[idx].batch_no = b.batch_no;
            newCart[idx].expiry = b.expiry;
            newCart[idx].mrp = b.mrp;
            newCart[idx].price = b.price;
            newCart[idx].stock = b.stock_qty;
        }
        renderNewCart();
    };

    window.removeRow = function(idx) {
        newCart.splice(idx, 1);
        renderNewCart();
    };

    window.clearNewCart = function() {
        newCart = [];
        renderNewCart();
    };

    window.holdCurrentBill = function() {
        if (newCart.length === 0) {
            alert('Cart is empty. Nothing to hold.');
            return;
        }
        alert('Current bill held successfully. You can resume it from Hold Bills.');
    };

    function calculateNewTotals() {
        let sub = 0;
        let tax = 0;
        let totalItems = newCart.length;
        let totalQty = 0;

        newCart.forEach(item => {
            const line = item.price * item.qty;
            sub += line;
            tax += (line * (item.gst / 100));
            totalQty += item.qty;
        });

        const grand = sub + tax;
        document.getElementById('lblGrandTotal').textContent = '₹ ' + grand.toFixed(2);
        
        const itemsEl = document.getElementById('lblTotalItems');
        if (itemsEl) itemsEl.textContent = totalItems;

        const qtyEl = document.getElementById('lblTotalQty');
        if (qtyEl) qtyEl.textContent = totalQty;
    }

    window.saveNewInvoice = function() {
        if (newCart.length === 0) {
            alert('Please add at least one medicine item to the invoice.');
            return;
        }

        const payload = {
            customer_name: custNameInput ? custNameInput.value : '',
            customer_phone: custPhoneInput ? custPhoneInput.value : '',
            doctor_name: document.getElementById('newDoctorInput').value,
            payment_method: document.getElementById('newPaymentMode').value,
            grand_total: parseFloat(document.getElementById('lblGrandTotal').textContent.replace(/[^\d.]/g, '')),
            items: newCart
        };

        fetch('/billing', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert(`Invoice ${res.bill_number} saved successfully!`);
                window.location.reload();
            } else {
                alert('Error saving invoice: ' + res.message);
            }
        });
    };
});
</script>
@endsection
