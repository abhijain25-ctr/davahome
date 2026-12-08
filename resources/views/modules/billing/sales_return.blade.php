@extends('layouts.app')

@section('title', 'Process Sales Return - DAVAHOME')

@push('styles')
<style>
/* SCOPED OVERRIDE FOR PARENT WORKSPACE IN SALES RETURN POS VIEWPORT */
body, body.pos-terminal-body, body.dh-desktop-wrapper {
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
}

.dh-workspace, .pos-terminal-body .dh-workspace {
    height: calc(100dvh - 44px) !important;
    max-height: calc(100dvh - 44px) !important;
    padding: 4px 8px 4px 8px !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    box-sizing: border-box !important;
}

/* ONE TRUE PAGE ROOT FOR SALES RETURN DETAIL PAGE */
.sale-return-detail-page {
    height: 100% !important;
    max-height: 100% !important;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    min-height: 0;
    margin: 0;
    padding: 0;
    gap: 4px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #0F172A;
    box-sizing: border-box;
}

/* 1. TOP INVOICE HEADER CARD (Height 52px, flex-shrink: 0) */
.sale-return-top-nav {
    height: 52px;
    min-height: 52px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 12px;
    background: #ffffff;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}

/* 2. INVOICE CUSTOMER SUMMARY (Height 56px, flex-shrink: 0) */
.sale-return-customer-summary {
    height: 56px;
    min-height: 56px;
    flex-shrink: 0;
    display: grid;
    grid-template-columns: 2fr 1.2fr 1.2fr 1fr;
    gap: 10px;
    padding: 5px 12px;
    background: #ffffff;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    align-items: start;
}

/* 3. RETURN ITEMS & FINANCIAL SUMMARY MAIN AREA (FLEX: 1, MIN-HEIGHT: 0) */
.sale-return-items-container {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: #ffffff;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}

/* TABLE HEADER (Fixed top) */
.sale-return-table-header {
    flex-shrink: 0;
    background: #0F172A;
    color: #ffffff;
    z-index: 10;
}

.sale-return-table-header th {
    white-space: nowrap;
    padding: 6px 8px;
    font-size: 11px;
    font-weight: 700;
    color: #ffffff;
    text-transform: uppercase;
    font-family: 'JetBrains Mono', monospace;
    vertical-align: middle;
}

/* TABLE BODY (ONLY THIS AREA SCROLLS) */
.return-items-body {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
}

.return-items-body table {
    width: 100%;
    margin: 0;
}

.return-items-body td {
    padding: 5px 8px;
    vertical-align: middle !important;
    font-size: 12px;
}

/* COMPACT FINANCIAL SUMMARY ROW (HEIGHT 85PX MAX) */
.sale-return-summary-block {
    flex-shrink: 0;
    height: 85px;
    min-height: 85px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 6px 16px;
    display: flex;
    justify-content: flex-end;
    align-items: center;
}

/* 4. RESERVED BOTTOM RETURN ACTION FOOTER BAR (HEIGHT: 72PX, FLEX-SHRINK: 0) */
.sale-return-fixed-footer {
    height: 72px;
    min-height: 72px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 12px;
    background: #ffffff;
    border-radius: 6px;
    border: 1.5px solid #cbd5e1;
    box-shadow: 0 -4px 14px rgba(15, 23, 42, 0.08);
}

/* DAVAHOME TOAST NOTIFICATION CONTAINER */
#davahomeToast {
    position: fixed !important;
    top: 20px !important;
    right: 20px !important;
    z-index: 99999999 !important;
    min-width: 320px;
    max-width: 460px;
    padding: 12px 16px;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
    display: none;
    align-items: center;
    gap: 12px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 13px;
    font-weight: 600;
    transition: opacity 0.25s ease, transform 0.25s ease;
}

#davahomeToast.toast-success {
    background-color: #16833B !important;
    color: #ffffff !important;
    border-left: 5px solid #F4B400 !important;
}

#davahomeToast.toast-error {
    background-color: #DC2626 !important;
    color: #ffffff !important;
    border-left: 5px solid #7F1D1D !important;
}

#davahomeToast.toast-info {
    background-color: #0F172A !important;
    color: #ffffff !important;
    border-left: 5px solid #38BDF8 !important;
}

#davahomeToast.toast-warning {
    background-color: #F4B400 !important;
    color: #0F172A !important;
    border-left: 5px solid #B45309 !important;
}

</style>
@endpush

@section('content')
<div class="sale-return-detail-page">

    <!-- 1. TOP NAV / HEADER (VERTICALLY CENTERED, HEIGHT 52PX) -->
        <div class="d-flex align-items-center gap-2">
            <x-breadcrumb :items="[
                ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
                ['label' => 'Sales History', 'url' => route('billing.history')],
                ['label' => 'Sales Return']
            ]" />
            <span id="displayHeaderBillNo" class="font-monospace fw-bold text-dark fs-6 ms-2" style="display: none;">INV-XXXXXX</span>
            <span id="displayHeaderStatusBadge" class="badge bg-success text-white ms-1" style="display: none;">Completed</span>
        </div>

        <!-- RIGHT HEADER ACTIONS & INVOICE LOOKUP FORM -->
        <div class="d-flex align-items-center gap-2">
            <!-- LOADED INVOICE ACTION BUTTONS (PRINT, WHATSAPP, SALES HISTORY) -->
            <div id="headerInvoiceActions" class="d-flex align-items-center gap-1.5 me-2" style="display: none !important;">
                <button type="button" id="btnPrintLoadedInvoice" class="btn btn-outline-primary btn-sm font-monospace fw-bold py-1 px-2.5 text-nowrap" style="font-size: 12px; height: 32px;" onclick="printCurrentLoadedBill()">
                    <i class="bi bi-printer-fill me-1"></i> Print Invoice
                </button>
                <a href="{{ route('billing.history') }}" class="btn btn-outline-secondary btn-sm font-monospace fw-bold py-1 px-2.5 text-nowrap" style="font-size: 12px; height: 32px; display: inline-flex; align-items: center;">
                    <i class="bi bi-clock-history me-1"></i> Sales History
                </a>
            </div>

            <!-- SEARCH INVOICE INPUT FORM (NO LOAD BUTTON) -->
            <form id="searchInvoiceForm" onsubmit="loadInvoiceDetails(event)" class="d-flex flex-column align-items-end" style="position: relative;">
                <div class="input-group input-group-sm" style="width: 250px;">
                    <span class="input-group-text bg-light font-monospace fw-bold text-muted" style="font-size: 11px;">INV #</span>
                    <input type="text" id="invoiceNumberInput" class="form-control font-monospace fw-bold text-dark text-uppercase" placeholder="e.g. INV-20260821-0001" value="{{ $billNo }}" style="font-size: 12px; height: 32px; border-top-right-radius: 6px; border-bottom-right-radius: 6px;">
                </div>
                <div id="invoiceSearchError" class="text-danger font-monospace extra-small fw-bold mt-1 d-none" style="font-size: 10.5px; position: absolute; top: 100%; right: 0;">Invoice not found.</div>
            </form>
        </div>
    </div>

    <!-- INITIAL EMPTY STATE (WHEN NO INVOICE LOADED) -->
    <div id="noInvoiceState" class="card dh-card p-4 text-center shadow-sm border-0 flex-grow-1 d-flex flex-column justify-content-center align-items-center" style="{{ !empty($billNo) ? 'display:none !important;' : '' }}">
        <div class="py-3">
            <i class="bi bi-receipt-cutoff display-4 text-secondary opacity-25 d-block mb-2"></i>
            <h5 class="fw-bold text-dark mb-1">Enter Invoice Number to Start Sales Return</h5>
            <p class="text-muted small mb-3">Type or paste original sale invoice number above (e.g. <code>INV-20260821-0001</code>) and click Load.</p>

            @if(count($recentBills) > 0)
                <div class="mt-3 pt-3 border-top" style="max-width: 600px; margin: auto;">
                    <span class="extra-small font-monospace fw-bold text-muted text-uppercase d-block mb-2">Or select from recent completed sales:</span>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        @foreach($recentBills as $rb)
                            <button type="button" class="btn btn-outline-secondary btn-sm font-monospace extra-small py-1 px-2.5" onclick="quickLoadBill('{{ $rb->bill_no }}')">
                                <i class="bi bi-receipt me-1"></i>{{ $rb->bill_no }} <span class="text-success ms-1">₹{{ number_format($rb->net_amount, 0) }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- LOADED INVOICE CONTAINER (2. SUMMARY, 3. ITEMS TABLE & FINANCIAL SUMMARY, & 4. RESERVED ACTION FOOTER) -->
    <div id="loadedInvoiceContainer" class="sale-return-detail-page" style="display: none;">

        <!-- 2. INVOICE CUSTOMER SUMMARY (GRID 2FR 1.2FR 1.2FR 1FR, HEIGHT 56PX) -->
        <div class="sale-return-customer-summary">
            <div>
                <span class="text-muted extra-small text-uppercase d-block" style="font-size: 9.5px; line-height: 1.1;">CUSTOMER / PATIENT</span>
                <strong id="displayCustomerName" class="d-block text-dark text-truncate" style="font-size: 12px; line-height: 1.2;">Walk-in Customer</strong>
                <small id="displayCustomerPhone" class="text-success d-block" style="font-size: 10px;">--</small>
            </div>
            <div>
                <span class="text-muted extra-small text-uppercase d-block" style="font-size: 9.5px; line-height: 1.1;">PRESCRIBING DOCTOR</span>
                <strong id="displayDoctorName" class="d-block text-dark text-truncate" style="font-size: 12px; line-height: 1.2;">Self / Direct</strong>
            </div>
            <div>
                <span class="text-muted extra-small text-uppercase d-block" style="font-size: 9.5px; line-height: 1.1;">BILL DATE & TIME</span>
                <strong id="displayBillDate" class="text-dark d-block" style="font-size: 11px; line-height: 1.2;">--/--/----</strong>
            </div>
            <div>
                <span class="text-muted extra-small text-uppercase d-block" style="font-size: 9.5px; line-height: 1.1;">ORIGINAL NET & PAY MODE</span>
                <strong id="displayOriginalNet" class="text-success fs-6 d-block" style="line-height: 1.1;">₹ 0.00</strong>
                <small class="text-muted extra-small">Mode: <span id="displayOriginalPayMode" class="badge bg-secondary py-0.5 px-1.5" style="font-size: 9.5px;">Cash</span></small>
            </div>
        </div>

        <!-- 3. RETURN ITEMS TABLE & FINANCIAL SUMMARY MAIN AREA (FLEX: 1, INTERNAL BODY SCROLL ONLY) -->
        <div class="sale-return-items-container">
            <!-- FIXED TABLE HEADER -->
            <div class="sale-return-table-header">
                <table class="table table-sm mb-0">
                    <thead class="font-monospace extra-small">
                        <tr>
                            <th style="width: 35px;" class="text-center">#</th>
                            <th style="width: 140px;">MEDICINE ITEM</th>
                            <th>SALT COMPOSITION</th>
                            <th style="width: 80px;">BATCH NO</th>
                            <th style="width: 75px;">EXPIRY</th>
                            <th style="width: 75px;" class="text-end">MRP (₹)</th>
                            <th style="width: 95px;" class="text-end">PER TAB RATE (₹)</th>
                            <th style="width: 65px;" class="text-center">QTY (TABS)</th>
                            <th style="width: 55px;" class="text-end">DISC %</th>
                            <th style="width: 55px;" class="text-end">GST %</th>
                            <th style="width: 95px;" class="text-end">AMOUNT (₹)</th>
                            <th style="width: 110px;" class="text-center text-warning">SELECT RETURN</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <!-- SCROLLABLE TABLE BODY ONLY -->
            <div class="return-items-body">
                <table class="table table-hover align-middle mb-0" style="font-size: 12px;">
                    <tbody id="returnItemsTbody">
                        <!-- JS DYNAMICALLY RENDERS RETURNABLE BILL ITEMS -->
                    </tbody>
                </table>
            </div>

            <!-- COMPACT FINANCIAL SUMMARY BLOCK (HEIGHT 85PX MAX) -->
            <div class="sale-return-summary-block">
                <div class="font-monospace text-end" style="font-size: 11.5px; line-height: 1.35;">
                    <div class="d-flex justify-content-between gap-5"><span class="text-muted">Subtotal Base Amount:</span><strong class="text-dark" id="summaryReturnSubtotal">₹ 0.00</strong></div>
                    <div class="d-flex justify-content-between gap-5"><span class="text-muted">Total Discount Amount:</span><strong class="text-dark">- ₹ 0.00</strong></div>
                    <div class="d-flex justify-content-between gap-5"><span class="text-muted">GST Tax (CGST+SGST):</span><strong class="text-dark" id="summaryReturnGst">₹ 0.00</strong></div>
                    <div class="d-flex justify-content-between gap-5 p-1 rounded bg-success-subtle text-success border border-success-subtle fw-bold mt-1" style="font-size: 13px;">
                        <span>Net Paid Amount:</span>
                        <span id="summaryTotalRefund">₹ 0.00</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. RESERVED BOTTOM RETURN ACTION FOOTER BAR (HEIGHT: 72PX, FLEX-SHRINK: 0, ALWAYS 100% VISIBLE & UNCLIPPED) -->
        <div class="sale-return-fixed-footer">
            <div class="d-flex align-items-center justify-content-between w-100 gap-3">
                
                <!-- LEFT/CENTER: REFUND MODE & MANDATORY REASON INPUT -->
                <div class="d-flex align-items-center gap-2" style="flex: 1; max-width: 720px;">
                    <div style="width: 140px; flex-shrink: 0;">
                        <label class="form-label font-monospace extra-small fw-bold text-dark mb-0 text-nowrap" style="font-size: 10px;">REFUND MODE *</label>
                        <select id="refundModeSelect" class="form-select form-select-sm fw-bold border-danger py-1" style="font-size: 12px; height: 38px;">
                            <option value="Cash" selected>Cash (Default)</option>
                            <option value="UPI">UPI / QR Code</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Multiple">Multiple Methods</option>
                        </select>
                    </div>
                    <div style="flex: 1;">
                        <label class="form-label font-monospace extra-small fw-bold text-danger mb-0 text-nowrap" style="font-size: 10px;">Reason for Sales Return *</label>
                        <input type="text" id="returnReasonInput" class="form-control form-control-sm border-danger py-1" placeholder="e.g. Patient changed prescription / Unopened strip returned" required style="font-size: 12px; height: 38px;">
                    </div>
                </div>

                <!-- RIGHT: ACTION BUTTON GROUP (CANCEL & CONFIRM RETURN) -->
                <div class="d-flex align-items-center gap-2" style="flex-shrink: 0;">
                    <button type="button" class="btn btn-light btn-sm font-monospace fw-bold px-3 text-nowrap" style="font-size: 12px; height: 44px;" onclick="handleBackNavClick(event)">
                        CANCEL
                    </button>
                    <button type="button" id="btnConfirmReturn" class="btn btn-danger btn-sm font-monospace fw-bold px-4 text-nowrap shadow" style="background-color: #DC2626 !important; border-color: #DC2626 !important; font-size: 13px; height: 44px; flex-shrink: 0;" onclick="submitSalesReturn()">
                        <i class="bi bi-check-circle-fill me-1.5"></i> Confirm Selected Items Return
                    </button>
                </div>

            </div>
        </div>

    </div>

</div>

<!-- REUSABLE DAVAHOME UNSAVED RETURN CONFIRMATION MODAL -->
<div id="unsavedReturnModal" class="dh-modal-backdrop" style="display: none; z-index: 99999999;">
    <div class="dh-modal-dialog" style="max-width: 440px;">
        <div class="dh-modal-header bg-danger text-white">
            <span><i class="bi bi-exclamation-triangle-fill me-2"></i> UNSAVED RETURN</span>
            <button type="button" class="btn-close btn-close-white" onclick="closeUnsavedReturnModal()"></button>
        </div>
        <div class="p-3 text-dark font-monospace" style="font-size: 13px;">
            <p class="mb-2 fw-bold text-danger fs-6">This return has unsaved changes.</p>
            <p class="mb-0 text-muted">Leave this page without saving?</p>
        </div>
        <div class="p-3 bg-light d-flex justify-content-end gap-2 border-top">
            <button type="button" class="btn btn-secondary btn-sm fw-bold px-3" onclick="closeUnsavedReturnModal()">CANCEL</button>
            <button type="button" class="btn btn-danger btn-sm fw-bold px-3" onclick="confirmLeaveUnsavedReturn()">LEAVE</button>
        </div>
    </div>
</div>

<!-- REUSABLE DAVAHOME TOAST NOTIFICATION COMPONENT -->
<div id="davahomeToast" role="status"></div>
@endsection

@push('scripts')
<script>
// -------------------------------------------------------------------------
// REUSABLE DAVAHOME TOAST NOTIFICATION HELPER
// -------------------------------------------------------------------------
window.showDavahomeToast = function(type = 'success', title = '', message = '') {
    const toast = document.getElementById('davahomeToast');
    if (!toast) return;

    toast.className = `toast-${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

    let icon = '✓';
    if (type === 'error') icon = '✕';
    else if (type === 'warning') icon = '⚠';
    else if (type === 'info') icon = 'ℹ';

    toast.innerHTML = `
        <div style="font-size: 18px; font-weight: 800; flex-shrink: 0;">${icon}</div>
        <div style="flex: 1 1 auto; line-height: 1.3;">
            ${title ? `<div style="font-weight: 700; font-size: 13px;">${title}</div>` : ''}
            ${message ? `<div style="font-size: 11px; opacity: 0.95; margin-top: 2px;">${message}</div>` : ''}
        </div>
    `;

    toast.style.display = 'flex';
    toast.style.opacity = '1';

    if (window.toastTimer) clearTimeout(window.toastTimer);
    window.toastTimer = setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => { toast.style.display = 'none'; }, 250);
    }, 3200);
};

// -------------------------------------------------------------------------
// UNSAVED RETURN SAFETY NAVIGATION HANDLERS
// -------------------------------------------------------------------------
window.isReturnDataModified = function() {
    const reason = document.getElementById('returnReasonInput')?.value.trim();
    if (reason && reason.length > 0) return true;

    const checkboxes = document.querySelectorAll('.item-checkbox');
    for (let cb of checkboxes) {
        if (cb.checked) {
            const idx = parseInt(cb.dataset.index);
            const qtyInput = document.getElementById(`returnQty_${idx}`);
            const val = parseInt(qtyInput?.value) || 0;
            if (val > 0) return true;
        }
    }
    return false;
};

window.handleBackNavClick = function(e) {
    if (e) e.preventDefault();
    if (isReturnDataModified()) {
        showUnsavedReturnModal();
    } else if (currentLoadedInvoice) {
        resetReturnForm();
    } else {
        goBackInApp();
    }
};

window.showUnsavedReturnModal = function() {
    const modal = document.getElementById('unsavedReturnModal');
    if (modal) modal.style.display = 'flex';
};

window.closeUnsavedReturnModal = function() {
    const modal = document.getElementById('unsavedReturnModal');
    if (modal) modal.style.display = 'none';
};

window.confirmLeaveUnsavedReturn = function() {
    closeUnsavedReturnModal();
    if (currentLoadedInvoice) {
        resetReturnForm();
    } else {
        goBackInApp(true);
    }
};

document.addEventListener('DOMContentLoaded', function() {
    let currentLoadedInvoice = null;
    let currentLoadedItems = [];
    let searchDebounceTimer = null;

    const invInput = document.getElementById('invoiceNumberInput');
    if (invInput) {
        invInput.addEventListener('input', function() {
            const val = this.value.trim();
            const errDiv = document.getElementById('invoiceSearchError');
            if (errDiv) errDiv.classList.add('d-none');

            if (searchDebounceTimer) clearTimeout(searchDebounceTimer);

            if (!val) {
                document.getElementById('loadedInvoiceContainer').style.display = 'none';
                document.getElementById('noInvoiceState').style.display = 'flex';
                document.getElementById('headerInvoiceActions').style.setProperty('display', 'none', 'important');
                document.getElementById('displayHeaderBillNo').style.display = 'none';
                document.getElementById('displayHeaderStatusBadge').style.display = 'none';
                return;
            }

            searchDebounceTimer = setTimeout(() => {
                fetchInvoiceData(val, true);
            }, 300);
        });

        invInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const val = this.value.trim();
                if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
                if (val) {
                    fetchInvoiceData(val, false);
                }
            }
        });
    }

    // Auto-load if bill_no parameter passed in URL
    const urlBillNo = "{{ $billNo }}";
    if (urlBillNo && urlBillNo.trim() !== '') {
        document.getElementById('invoiceNumberInput').value = urlBillNo;
        fetchInvoiceData(urlBillNo, false);
    }

    window.quickLoadBill = function(billNo) {
        document.getElementById('invoiceNumberInput').value = billNo;
        fetchInvoiceData(billNo, false);
    };

    window.loadInvoiceDetails = function(e) {
        if (e) e.preventDefault();
        const billNo = document.getElementById('invoiceNumberInput').value.trim();
        if (!billNo) return;
        fetchInvoiceData(billNo, false);
    };

    window.printCurrentLoadedBill = function() {
        if (currentLoadedInvoice && currentLoadedInvoice.id) {
            window.open('/billing/' + currentLoadedInvoice.id + '/print', '_blank');
        }
    };

    function fetchInvoiceData(billNo, isSilent = false) {
        const errDiv = document.getElementById('invoiceSearchError');
        if (errDiv) errDiv.classList.add('d-none');

        if (!isSilent) {
            showDavahomeLoader('LOADING INVOICE...', 'Fetching original bill details');
        }

        fetch(`/sales-return/fetch-invoice?bill_no=${encodeURIComponent(billNo)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                if (errDiv) {
                    errDiv.textContent = data.message || 'Invoice not found.';
                    errDiv.classList.remove('d-none');
                }
                document.getElementById('loadedInvoiceContainer').style.display = 'none';
                document.getElementById('noInvoiceState').style.display = 'flex';
                document.getElementById('headerInvoiceActions').style.setProperty('display', 'none', 'important');
                document.getElementById('displayHeaderBillNo').style.display = 'none';
                document.getElementById('displayHeaderStatusBadge').style.display = 'none';
                return;
            }

            if (errDiv) errDiv.classList.add('d-none');

            if (!data.items || data.items.length === 0) {
                showDavahomeToast('info', 'No Bill Items', 'No saleable items found in this invoice.');
            }

            currentLoadedInvoice = data.invoice;
            currentLoadedItems = data.items;

            renderInvoiceHeader(data.invoice);
            renderReturnItemsTable(data.items);

            document.getElementById('noInvoiceState').style.display = 'none';
            document.getElementById('loadedInvoiceContainer').style.display = 'flex';
            document.getElementById('headerInvoiceActions').style.setProperty('display', 'flex', 'important');
            document.getElementById('displayHeaderBillNo').style.display = 'inline-block';
            document.getElementById('displayHeaderStatusBadge').style.display = 'inline-block';
        })
        .catch(err => {
            if (errDiv) {
                errDiv.textContent = err.message || 'Invoice not found.';
                errDiv.classList.remove('d-none');
            }
        })
        .finally(() => {
            if (!isSilent) {
                hideDavahomeLoader();
            }
        });
    }

    function renderInvoiceHeader(inv) {
        document.getElementById('displayHeaderBillNo').innerText = inv.bill_no;
        document.getElementById('displayBillDate').innerText = inv.bill_date;
        document.getElementById('displayCustomerName').innerText = inv.customer_name;
        document.getElementById('displayCustomerPhone').innerText = inv.customer_phone ? ('📞 ' + inv.customer_phone) : '--';
        document.getElementById('displayDoctorName').innerText = inv.doctor_name || 'Self / Direct';
        document.getElementById('displayOriginalNet').innerText = '₹ ' + inv.net_amount.toFixed(2);
        document.getElementById('displayOriginalPayMode').innerText = inv.payment_mode || 'Cash';

        const statusBadge = document.getElementById('displayHeaderStatusBadge');
        statusBadge.innerText = inv.status;
        if (inv.status === 'Returned') {
            statusBadge.className = 'badge bg-danger text-white ms-1';
        } else if (inv.status === 'Partially Returned') {
            statusBadge.className = 'badge bg-warning text-dark ms-1';
        } else {
            statusBadge.className = 'badge bg-success text-white ms-1';
        }
    }

    function renderReturnItemsTable(items) {
        const tbody = document.getElementById('returnItemsTbody');
        tbody.innerHTML = '';

        if (!items || !items.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="15" class="text-center py-4 text-muted font-monospace">
                        No returnable items found in this invoice.
                    </td>
                </tr>
            `;
            calculateReturnTotals();
            return;
        }

        items.forEach((item, idx) => {
            const tr = document.createElement('tr');
            const isReturnable = item.returnable_qty > 0;
            const mrpVal = (item.mrp || (item.unit_price * 1.2)).toFixed(2);

            tr.innerHTML = `
                <td class="text-center font-monospace text-muted" style="width: 35px;">${idx + 1}</td>
                <td style="width: 140px;">
                    <strong class="text-dark d-block text-truncate">${item.product_name}</strong>
                </td>
                <td>
                    <small class="text-muted d-block extra-small text-truncate">${item.composition}</small>
                </td>
                <td class="font-monospace fw-bold text-dark" style="width: 80px;">${item.batch_no}</td>
                <td class="font-monospace extra-small" style="width: 75px;">${item.expiry_date}</td>
                <td class="text-end font-monospace" style="width: 75px;">₹ ${mrpVal}</td>
                <td class="text-end font-monospace fw-bold" style="width: 95px;">₹ ${item.unit_price.toFixed(2)}</td>
                <td class="text-center font-monospace fw-bold" style="width: 65px;">${item.sold_qty}</td>
                <td class="text-end font-monospace" style="width: 55px;">0.0%</td>
                <td class="text-end font-monospace" style="width: 55px;">${item.gst_rate}%</td>
                <td class="text-end font-monospace fw-bold" style="width: 95px;">₹ ${item.total_amount.toFixed(2)}</td>
                <td class="text-center" style="width: 110px;">
                    <div class="d-flex align-items-center justify-content-center gap-1.5">
                        <input type="checkbox" class="form-check-input item-checkbox m-0" data-index="${idx}" ${isReturnable ? '' : 'disabled'} onchange="handleItemCheckChange(${idx}, this)">
                        <input type="number" class="form-control form-control-sm text-center font-monospace fw-bold item-qty-input border-danger p-0" style="width: 55px; height: 26px;" id="returnQty_${idx}" data-index="${idx}" min="1" max="${item.returnable_qty}" value="0" disabled oninput="validateAndRecalculateRow(${idx})">
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });

        const selectAllCb = document.getElementById('selectAllCheckbox');
        if (selectAllCb) selectAllCb.checked = false;
        calculateReturnTotals();
    }

    window.toggleSelectAllItems = function(masterCb) {
        const checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach((cb) => {
            if (!cb.disabled) {
                cb.checked = masterCb.checked;
                const idx = parseInt(cb.dataset.index);
                handleItemCheckChange(idx, cb);
            }
        });
    };

    window.handleItemCheckChange = function(idx, cb) {
        const qtyInput = document.getElementById(`returnQty_${idx}`);
        const item = currentLoadedItems[idx];
        if (!qtyInput || !item) return;

        if (cb.checked) {
            qtyInput.disabled = false;
            if (parseInt(qtyInput.value) <= 0) {
                qtyInput.value = item.returnable_qty > 0 ? 1 : 0;
            }
        } else {
            qtyInput.value = 0;
            qtyInput.disabled = true;
        }

        validateAndRecalculateRow(idx);
    };

    window.validateAndRecalculateRow = function(idx) {
        const qtyInput = document.getElementById(`returnQty_${idx}`);
        const item = currentLoadedItems[idx];
        if (!qtyInput || !item) return;

        let val = parseInt(qtyInput.value) || 0;

        if (val > item.returnable_qty) {
            showDavahomeToast('error', 'Quantity Exceeded', `Maximum returnable quantity is ${item.returnable_qty} units.`);
            val = item.returnable_qty;
            qtyInput.value = val;
        }

        if (val < 0) {
            val = 0;
            qtyInput.value = 0;
        }

        calculateReturnTotals();
    };

    function calculateReturnTotals() {
        let selectedCount = 0;
        let subtotalBase = 0;
        let totalGst = 0;
        let grandRefund = 0;

        const checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                const idx = parseInt(cb.dataset.index);
                const item = currentLoadedItems[idx];
                const qtyInput = document.getElementById(`returnQty_${idx}`);
                const val = parseInt(qtyInput?.value) || 0;

                if (item && val > 0) {
                    selectedCount++;
                    const base = item.unit_price * val;
                    const gst = base * (item.gst_rate / 100);
                    subtotalBase += base;
                    totalGst += gst;
                    grandRefund += (base + gst);
                }
            }
        });

        document.getElementById('summaryReturnSubtotal').innerText = '₹ ' + subtotalBase.toFixed(2);
        document.getElementById('summaryReturnGst').innerText = '₹ ' + totalGst.toFixed(2);
        document.getElementById('summaryTotalRefund').innerText = '₹ ' + grandRefund.toFixed(2);
    }

    window.resetReturnForm = function() {
        currentLoadedInvoice = null;
        currentLoadedItems = [];
        document.getElementById('invoiceNumberInput').value = '';
        if (document.getElementById('returnReasonInput')) document.getElementById('returnReasonInput').value = '';
        document.getElementById('loadedInvoiceContainer').style.display = 'none';
        document.getElementById('noInvoiceState').style.display = 'flex';
        document.getElementById('headerInvoiceActions').style.setProperty('display', 'none', 'important');
        document.getElementById('displayHeaderBillNo').style.display = 'none';
        document.getElementById('displayHeaderStatusBadge').style.display = 'none';
        window.history.replaceState({}, '', '{{ route("sales-return.index") }}');
    };

    window.submitSalesReturn = function() {
        if (!currentLoadedInvoice) {
            showDavahomeToast('error', 'No Invoice', 'Please load an invoice first.');
            return;
        }

        const refundMode = document.getElementById('refundModeSelect').value;
        const reason = document.getElementById('returnReasonInput').value.trim();

        if (!reason) {
            showDavahomeToast('error', 'Missing Reason', 'Return reason is mandatory.');
            document.getElementById('returnReasonInput').focus();
            return;
        }

        const returnItemsPayload = [];
        const checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                const idx = parseInt(cb.dataset.index);
                const item = currentLoadedItems[idx];
                const qtyInput = document.getElementById(`returnQty_${idx}`);
                const val = parseInt(qtyInput?.value) || 0;

                if (item && val > 0) {
                    returnItemsPayload.push({
                        bill_item_id: item.bill_item_id,
                        return_qty: val
                    });
                }
            }
        });

        if (!returnItemsPayload.length) {
            showDavahomeToast('error', 'No Items Selected', 'Please check at least one item and enter a return quantity > 0.');
            return;
        }

        const btnConfirm = document.getElementById('btnConfirmReturn');
        btnConfirm.disabled = true;
        showDavahomeLoader('PROCESSING SALES RETURN...', 'Updating inventory and recording refund');

        fetch('/sales-return/process', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                bill_id: currentLoadedInvoice.id,
                refund_mode: refundMode,
                reason: reason,
                items: returnItemsPayload
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showDavahomeToast('success', 'Sales Return Processed Successfully', `✓ Return ${data.return_no} completed! Refund: ₹ ${data.refund_amount.toFixed(2)} (${refundMode})`);
                // Reload fresh invoice details to show updated returnable quantities & status
                fetchInvoiceData(currentLoadedInvoice.bill_no);
                document.getElementById('returnReasonInput').value = '';
            } else {
                showDavahomeToast('error', 'Return Error', data.message || 'Unable to process sales return.');
            }
        })
        .catch(err => {
            showDavahomeToast('error', 'Server Error', err.message || 'Server error processing sales return.');
        })
        .finally(() => {
            btnConfirm.disabled = false;
            hideDavahomeLoader();
        });
    };
});
</script>
@endpush
