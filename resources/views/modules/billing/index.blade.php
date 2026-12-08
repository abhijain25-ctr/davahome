@extends('layouts.app')

@section('title', 'POS Counter Billing - DAVAHOME')

@section('content')
<style>
    .dh-billing-workspace {
        padding-bottom: 70px;
    }
    
    .dh-payment-drawer {
        position: fixed;
        bottom: 58px;
        left: 0;
        right: 0;
        background: #ffffff;
        z-index: 1039;
        box-shadow: 0 -10px 30px rgba(0,0,0,0.2);
        border-top: 2px solid #cbd5e1;
        transform: translateY(110%);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        max-height: 80vh;
        overflow-y: auto;
    }
    
    .dh-payment-drawer.open {
        transform: translateY(0%);
    }

    .med-search-item.active-item,
    .cust-search-item.active-item,
    .doc-search-item.active-item {
        background-color: #e8f5e9 !important;
        border-left: 4px solid #2E7D32 !important;
    }

    .med-search-dropdown {
        position: absolute;
        top: calc(100% + 2px);
        left: 0;
        right: 0;
        width: 100% !important;
        max-width: 100% !important;
        z-index: 99999 !important;
        background: #ffffff;
        border: 2px solid #2E7D32;
        border-radius: 8px;
        box-shadow: 0 14px 40px rgba(0,0,0,0.3) !important;
        max-height: 380px;
        overflow-y: auto;
    }

    .dh-search-card-body {
        overflow: visible !important;
    }

    .field-search-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        min-width: 320px !important;
        max-width: 400px !important;
        z-index: 99999 !important;
        background: #ffffff;
        border: 1px solid #2E7D32;
        border-radius: 8px;
        box-shadow: 0 14px 40px rgba(0,0,0,0.3) !important;
        max-height: 320px;
        overflow-y: auto;
    }

    /* IN-ROW BATCH SELECTION PANEL ANCHORED DIRECTLY TO BATCH CELL */
    .pos-row-batch-cell {
        position: relative;
    }

    .pos-row-batch-panel {
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 1070;
        background: #ffffff;
        min-width: 320px;
        max-width: 380px;
        box-shadow: 0 12px 30px rgba(0,0,0,0.25);
        border: 2px solid #2E7D32 !important;
        border-radius: 8px;
    }

    .pos-row-batch-panel table tbody tr.active-row {
        background-color: #e8f5e9 !important;
        border-left: 3px solid #2E7D32 !important;
    }

    /* FAST NON-BLOCKING POS SUCCESS TOAST STYLING */
    .pos-success-toast {
        position: fixed;
        top: 38%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 99999;
        pointer-events: none;
    }

    .pos-success-toast-content {
        background: #ffffff;
        border: 2.5px solid #2E7D32;
        box-shadow: 0 16px 48px rgba(0, 0, 0, 0.25);
        border-radius: 16px;
        padding: 22px 38px;
        text-align: center;
        min-width: 290px;
        animation: posToastPop 0.22s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .pos-success-icon-wrap i {
        font-size: 3.6rem;
        color: #2E7D32;
        line-height: 1;
    }

    .pos-success-title {
        font-family: var(--bs-font-monospace), monospace;
        font-weight: 800;
        font-size: 1.15rem;
        color: #1b5e20;
        letter-spacing: 0.5px;
        margin-top: 8px;
    }

    @keyframes posToastPop {
        0% { transform: scale(0.6); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
</style>

<!-- FAST NON-BLOCKING POS SUCCESS TOAST -->
<div id="posSuccessToast" class="pos-success-toast d-none">
    <div class="pos-success-toast-content">
        <div class="pos-success-icon-wrap mb-1">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <div class="pos-success-title">BILL SAVED SUCCESSFULLY</div>
    </div>
</div>

<div class="container-fluid p-0 dh-billing-workspace">
    
    <div id="posErrorAlertBox"></div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show m-2 shadow-sm fw-bold font-monospace" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show m-2 shadow-sm fw-bold font-monospace" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- MAIN POS BILLING FORM -->
    <form action="{{ route('billing.store', [], false) }}" method="POST" id="posBillingForm" onsubmit="return handleFormSubmission(event)">
        @csrf

        <input type="hidden" name="bill_id" value="{{ (isset($editBill) && !request()->filled('duplicate')) ? $editBill->id : '' }}">
        <input type="hidden" name="customer_id" id="selected_customer_id" value="{{ old('customer_id', $editBill->customer_id ?? '') }}">
        <input type="hidden" name="doctor_id" id="selected_doctor_id" value="{{ old('doctor_id', $editBill->doctor_id ?? ($defaultDoctorId ?? '')) }}">
        <input type="hidden" name="status" id="pos_bill_status" value="Completed">
        <input type="hidden" name="hold_reason" id="pos_hold_reason" value="">
        <input type="hidden" name="should_print" id="should_print_input" value="0">
        
        <!-- ========================================================================= -->
        <!-- 1. COMPACT BILLING INFORMATION ROW                                       -->
        <!-- ========================================================================= -->
        <div class="card dh-card mb-2 shadow-sm border-0 rounded-3" style="overflow: visible !important; position: relative; z-index: 1060;">
            <div class="card-body p-2 bg-light-subtle" style="overflow: visible !important; position: relative; z-index: 1060;">
                <div class="d-flex align-items-center gap-2 flex-nowrap">
                    
                    <!-- INVOICE NUMBER -->
                    <div style="flex: 0 0 210px; min-width: 210px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-dark text-white font-monospace fw-bold px-2"># INV</span>
                            <input type="text" 
                                   name="bill_no" 
                                   id="header_bill_no" 
                                   class="form-control fw-extrabold font-monospace bg-white text-success border-success px-2 text-center" 
                                   value="{{ (isset($editBill) && !request()->filled('duplicate')) ? $editBill->bill_no : ($nextBillNo ?? 'INV-2026-000001') }}" 
                                   readonly>
                        </div>
                    </div>

                    <!-- INVOICE DATE & TIME -->
                    <div style="flex: 0 0 245px; min-width: 245px;">
                        <div class="input-group input-group-sm" title="Invoice Date & Time">
                            <span class="input-group-text bg-white text-success fw-bold px-1.5"><i class="bi bi-calendar-event me-1"></i> Date</span>
                            <input type="text" 
                                   name="bill_date_display" 
                                   id="header_bill_date_display" 
                                   class="form-control font-monospace fw-bold bg-white text-dark border-success px-1 text-center" 
                                   style="font-size: 0.78rem;"
                                   value="{{ (isset($editBill) && $editBill->bill_date) ? \Carbon\Carbon::parse($editBill->bill_date)->setTimezone('Asia/Kolkata')->format('d/m/Y h:i A') : \Carbon\Carbon::now('Asia/Kolkata')->format('d/m/Y h:i A') }}" 
                                   readonly>
                        </div>
                    </div>

                    <!-- CUSTOMER NAME -->
                    <div style="flex: 1 1 180px; min-width: 150px;" class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-success fw-bold px-2"><i class="bi bi-person-fill me-1"></i> Patient</span>
                            <input type="text" 
                                   name="customer_name" 
                                   id="customer_name" 
                                   class="form-control fw-semibold" 
                                   placeholder="Patient Name *" 
                                   value="{{ old('customer_name', $editBill->customer_name ?? '') }}" 
                                   required 
                                   autocomplete="off">
                        </div>
                        <div id="cust_name_suggestions_box" class="field-search-dropdown d-none"></div>
                    </div>

                    <!-- MOBILE NUMBER -->
                    <div style="flex: 0 0 190px; min-width: 185px;" class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-success px-2"><i class="bi bi-telephone-fill"></i></span>
                            <input type="text" 
                                   name="customer_phone" 
                                   id="customer_phone" 
                                   class="form-control font-monospace fw-bold px-2" 
                                   placeholder="Mobile *" 
                                   value="{{ old('customer_phone', $editBill->customer_phone ?? '') }}" 
                                   required 
                                   maxlength="10" 
                                   autocomplete="off">
                            <button class="btn btn-outline-success px-2" type="button" onclick="showCustomerHistoryModal()" title="View Patient Purchase History">
                                <i class="bi bi-clock-history"></i>
                            </button>
                        </div>
                        <div id="cust_phone_suggestions_box" class="field-search-dropdown d-none"></div>
                    </div>

                    <!-- DOCTOR NAME -->
                    <div style="flex: 1 1 170px; min-width: 140px;" class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-success px-2"><i class="bi bi-prescription2"></i></span>
                            <input type="text" 
                                   name="doctor_name" 
                                   id="doctor_name" 
                                   class="form-control fw-semibold" 
                                   placeholder="Enter Doctor Name" 
                                   value="{{ old('doctor_name', $editBill->doctor_name ?? '') }}" 
                                   autocomplete="off">
                        </div>
                        <div id="doc_suggestions_box" class="field-search-dropdown d-none"></div>
                    </div>

                    <!-- PAYMENT MODE -->
                    <div style="flex: 0 0 115px; min-width: 110px;">
                        <select name="payment_mode" id="header_payment_mode" class="form-select form-select-sm fw-bold text-dark border-success">
                            <option value="Cash" {{ (isset($editBill) && $editBill->payment_mode === 'Cash') ? 'selected' : '' }}>💵 Cash</option>
                            <option value="UPI" {{ (isset($editBill) && $editBill->payment_mode === 'UPI') ? 'selected' : '' }}>📱 UPI / QR</option>
                            <option value="Card" {{ (isset($editBill) && $editBill->payment_mode === 'Card') ? 'selected' : '' }}>💳 Card</option>
                            <option value="Credit" {{ (isset($editBill) && $editBill->payment_mode === 'Credit') ? 'selected' : '' }}>📒 Credit</option>
                            <option value="Multiple" {{ (isset($editBill) && $editBill->payment_mode === 'Multiple') ? 'selected' : '' }}>🔀 Split</option>
                        </select>
                    </div>

                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. MEDICINE SEARCH WORKSPACE (MAIN FOCUS)                                 -->
        <!-- ========================================================================= -->
        <div class="card dh-card mb-2 shadow-sm border-0 rounded-3" style="overflow: visible !important; position: relative; z-index: 1050;">
            <div class="card-header py-1.5 px-3 bg-white border-bottom d-flex align-items-center justify-content-between">
                <span class="small font-monospace fw-bold uppercase text-dark d-flex align-items-center gap-1.5">
                    <i class="bi bi-search text-success fs-6"></i> MEDICINE SEARCH
                </span>
                <div class="d-flex gap-3 extra-small">
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="search_mode" id="modeBrand" value="brand" checked>
                        <label class="form-check-label fw-bold text-dark" for="modeBrand">Brand Name</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="search_mode" id="modeGeneric" value="generic">
                        <label class="form-check-label fw-semibold text-dark" for="modeGeneric">Generic Salt</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="search_mode" id="modeBarcode" value="barcode">
                        <label class="form-check-label fw-semibold text-dark" for="modeBarcode">Barcode / QR</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="search_mode" id="modeCode" value="code">
                        <label class="form-check-label fw-semibold text-dark" for="modeCode">Product Code</label>
                    </div>
                </div>
            </div>

            <!-- LIVE PRODUCT SEARCH INPUT -->
            <div class="card-body p-2 position-relative bg-white dh-search-card-body" style="overflow: visible !important; z-index: 1050; position: relative;">
                <div class="input-group">
                    <span class="input-group-text text-white px-3 shadow-sm" style="background-color: #16833B !important;">
                        <i class="bi bi-search fs-5 me-1"></i>
                    </span>
                    <input type="text" 
                           id="medicineLiveInput" 
                           class="form-control form-control-lg fs-6 fw-bold border-success text-dark shadow-sm" 
                           placeholder="Search medicine by brand, salt composition, barcode or product code..." 
                           style="border-width: 2px; height: 46px;"
                           autocomplete="off">
                    <span class="input-group-text bg-light text-muted px-3 border-success border-2">
                        <i class="bi bi-qr-code-scan text-success fs-5 me-1.5"></i>
                        <small class="font-monospace fw-bold text-dark extra-small">SCANNER READY</small>
                    </span>
                </div>

                <!-- LIVE DROPDOWN RESULTS (PRODUCTS ONLY) -->
                <div id="med_suggestions_box" class="med-search-dropdown d-none"></div>

                <!-- PART D: TEMPORARY DIAGNOSTIC TEST BUTTONS -->
                <div class="mt-2 text-end d-flex gap-2 justify-content-end">
                    <button type="button" class="btn btn-sm btn-danger font-monospace extra-small fw-bold" id="btnPartDTestMed" onclick="runPartDMedSearch()">
                        🧪 TEST MEDICINE SEARCH
                    </button>
                    <button type="button" class="btn btn-sm btn-primary font-monospace extra-small fw-bold" id="btnPartDTestCust" onclick="runPartDCustSearch()">
                        🧪 TEST CUSTOMER SEARCH
                    </button>
                </div>
                <div id="partDDiagnosticPanel" class="alert alert-dark font-monospace extra-small p-2 mt-2 d-none" style="max-height: 200px; overflow-y: auto; white-space: pre-wrap;"></div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 3. BILLING TABLE GRID (DEEP PHARMACY GREEN HEADER)                         -->
        <!-- ========================================================================= -->
        <div class="card dh-card shadow-sm mb-3 border-0 rounded-3" style="width: 100%; max-width: 100%; overflow: hidden;">
            <div class="card-body p-0" style="width: 100%; max-width: 100%; overflow: hidden;">
                <div style="width: 100%; max-width: 100%; overflow-x: hidden; overflow-y: auto; min-height: 340px; box-sizing: border-box;">
                    <table class="table table-sm table-hover align-middle mb-0" id="posBillingTable" style="table-layout: fixed; width: 100%; max-width: 100%; box-sizing: border-box; margin: 0;">
                        <thead class="text-white small uppercase font-monospace" style="background: linear-gradient(135deg, #064E3B 0%, #16833B 100%) !important;">
                            <tr>
                                <th style="width: 9%;" class="py-2.5 ps-2.5 text-truncate" title="Product Code">Code</th>
                                <th style="width: 19%;" class="py-2.5 text-truncate" title="Product Name">Product Name</th>
                                <th style="width: 17%;" class="py-2.5 text-truncate" title="Composition">Composition</th>
                                <th style="width: 6%;" class="py-2.5 text-center text-truncate" title="Pack">Pack</th>
                                <th style="width: 5%;" class="py-2.5 text-center text-truncate" title="Rack">Rack</th>
                                <th style="width: 11%;" class="py-2.5 text-truncate" title="Batch No">Batch No</th>
                                <th style="width: 7%;" class="py-2.5 text-center text-truncate" title="Expiry">Expiry</th>
                                <th style="width: 6.5%;" class="py-2.5 text-end text-truncate" title="MRP (₹)">MRP (₹)</th>
                                <th style="width: 5.5%;" class="py-2.5 text-center text-truncate" title="Qty">Qty</th>
                                <th style="width: 4.5%;" class="py-2.5 text-center text-truncate" title="Disc %">Disc%</th>
                                <th style="width: 4.5%;" class="py-2.5 text-center text-truncate" title="GST %">GST%</th>
                                <th style="width: 8%;" class="py-2.5 text-end text-truncate pe-2" title="Amount (₹)">Amount (₹)</th>
                                <th style="width: 7%;" class="py-2.5 text-center text-truncate pe-2" title="Action">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemGridBody">
                            <!-- Items populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. SLIDING PAYMENT DRAWER                                                 -->
        <!-- ========================================================================= -->
        <div class="dh-payment-drawer p-3" id="paymentDrawer">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center">
                    <i class="bi bi-calculator text-success me-2 fs-4"></i> POS Counter Settlement
                </h5>
                <button type="button" class="btn-close" id="btnCloseDrawer" aria-label="Close"></button>
            </div>

            <div class="row g-3">
                <div class="col-md-5 border-end pe-3">
                    <div class="bg-light p-3 rounded border">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">MRP Total:</span>
                            <strong class="font-monospace text-dark" id="drawerMrpTotal">₹ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Taxable Subtotal:</span>
                            <strong class="font-monospace text-dark" id="drawerTaxableSubtotal">₹ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small text-danger">
                            <span>Item & Bill Discount:</span>
                            <strong class="font-monospace" id="drawerDiscountAmt">- ₹ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small text-primary">
                            <span>GST Tax Amount (Inclusive):</span>
                            <strong class="font-monospace" id="drawerGstAmt">₹ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small text-secondary">
                            <span>Round Off:</span>
                            <strong class="font-monospace" id="drawerRoundOff">₹ 0.00</strong>
                        </div>

                        <hr class="my-2">

                        <div class="d-flex justify-content-between align-items-center bg-dark text-white p-2 rounded">
                            <span class="fw-bold uppercase">NET PAYABLE:</span>
                            <span class="fs-4 fw-extrabold font-monospace text-warning" id="drawerNetPayableText">₹ 0.00</span>
                        </div>
                    </div>
                </div>

                <div class="col-md-7 ps-3">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Overall Bill Discount (%) @if(!Auth::user()->isAdmin()) <span class="text-danger">(Admin Only)</span> @endif</label>
                            <input type="number" 
                                   name="discount_percent" 
                                   id="drawer_discount_percent" 
                                   class="form-control form-control-sm font-monospace @if(!Auth::user()->isAdmin()) bg-light @endif" 
                                   value="{{ old('discount_percent', $editBill->discount_percent ?? 0) }}" 
                                   min="0" max="100" step="0.5"
                                   @if(!Auth::user()->isAdmin()) readonly @endif>

                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Extra Charges / Delivery (₹)</label>
                            <input type="number" 
                                   name="extra_charges" 
                                   id="drawer_extra_charges" 
                                   class="form-control form-control-sm font-monospace" 
                                   value="0.00" 
                                   min="0" step="1">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Payment Method</label>
                        <select name="payment_mode" id="drawer_payment_mode" class="form-select fw-bold text-dark">
                            <option value="Cash">Cash Payment</option>
                            <option value="UPI">UPI / QR Payment</option>
                            <option value="Card">Credit / Debit Card</option>
                            <option value="Credit">Store Credit / Udhaar</option>
                            <option value="Multiple">Multiple Payment Modes (Split)</option>
                        </select>
                    </div>

                    <div id="multipleSplitSection" class="p-3 bg-warning-subtle border border-warning rounded mb-3 d-none">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-pie-chart-fill me-1"></i> Multiple Payment Split Calculator</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="extra-small fw-bold text-dark">Cash Amount (₹)</label>
                                <input type="number" name="multi_cash" id="multi_cash" class="form-control form-control-sm font-monospace" value="0.00" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="extra-small fw-bold text-dark">Card Amount (₹)</label>
                                <input type="number" name="multi_card" id="multi_card" class="form-control form-control-sm font-monospace" value="0.00" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="extra-small fw-bold text-dark">UPI Amount (Auto)</label>
                                <input type="number" name="multi_upi" id="multi_upi" class="form-control form-control-sm font-monospace bg-light" value="0.00" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-secondary px-3" id="btnCloseDrawer2">Cancel</button>
                        <button type="button" class="btn btn-success fw-bold px-4 shadow-sm" style="background-color: #2E7D32;" id="btnCompleteInvoice" onclick="submitCompletedBillAction(false)">
                            <i class="bi bi-check-circle-fill me-1"></i> COMPLETE SALE (SAVE)
                        </button>
                        <button type="button" class="btn btn-outline-success fw-bold px-3 shadow-sm" onclick="submitCompletedBillAction(true)">
                            <i class="bi bi-printer-fill me-1"></i> SAVE & PRINT
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- CUSTOMER HISTORY MODAL -->
<div class="modal fade" id="customerHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2"></i> Patient Purchase History</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="custHistoryModalBody">
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-search fs-2 d-block mb-2"></i>
                    Enter customer phone number to load purchase history.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SCOPED ENTERPRISE POS BOTTOM BAR -->
<footer class="dh-single-footer px-3">
    <div class="d-flex align-items-center justify-content-between w-100 h-100 text-nowrap gap-2">
        <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="text-white small me-2 d-flex align-items-center gap-2">
                <span class="badge bg-secondary bg-opacity-75 text-white font-monospace px-3 py-2 fs-7 border border-light border-opacity-25 shadow-sm">
                    <span class="text-light extra-small uppercase me-1 fw-bold">Items:</span>
                    <strong class="text-warning fs-6 fw-bold" id="barTotalItems">0</strong>
                </span>
                <span class="badge bg-secondary bg-opacity-75 text-white font-monospace px-3 py-2 fs-7 border border-light border-opacity-25 shadow-sm">
                    <span class="text-light extra-small uppercase me-1 fw-bold">Total Qty:</span>
                    <strong class="text-warning fs-6 fw-bold" id="barTotalQty">0</strong>
                </span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto">
            <button type="button" class="btn btn-warning fw-extrabold text-dark px-3.5 py-2 text-nowrap shadow-sm border-0 d-flex align-items-center gap-1.5" style="background-color: #F59E0B !important; color: #000000 !important;" id="taskbarHoldBill" onclick="saveDraftBillAction()" title="Hold current bill as active draft">
                <i class="bi bi-pause-circle-fill fs-6 me-1"></i> HOLD BILL
            </button>
            <button type="button" class="btn btn-success fw-extrabold text-white px-4 py-2 text-nowrap shadow-sm border-0 d-flex align-items-center gap-1.5" style="background-color: #16833B !important; border-color: #16833B !important;" id="taskbarSavePrint" onclick="submitCompletedBillAction(true)">
                <i class="bi bi-printer-fill fs-6 me-1"></i> SAVE & PRINT
            </button>

            <div class="text-end lh-1 cursor-pointer ms-3 me-2 px-2 py-1 rounded bg-black bg-opacity-40 border border-secondary" onclick="openPaymentDrawerAction()" title="Click to open Payment Settlement Drawer">
                <span class="text-light extra-small uppercase fw-bold d-block opacity-75">NET PAYABLE</span>
                <span class="fs-3 fw-extrabold text-warning font-monospace" style="color: #FBBF24 !important; text-shadow: 0 0 10px rgba(251, 191, 36, 0.4);" id="barNetPayableText">₹ 0.00</span>
            </div>
            <button type="button" class="btn btn-warning fw-extrabold text-dark px-4 py-2 text-nowrap shadow-sm border-0 d-flex align-items-center gap-2" style="background-color: #F3B90E !important; color: #000000 !important; font-weight: 800;" id="taskbarPayment" onclick="openPaymentDrawerAction()">
                <i class="bi bi-credit-card-2-front-fill fs-5"></i> PAYMENT
            </button>
        </div>
    </div>
</footer>

<!-- ========================================================================= -->
<!-- JAVASCRIPT FOR KEYBOARD WORKFLOW & IN-ROW BATCH SELECTION                 -->
<!-- ========================================================================= -->
<script>
let posCart = [];
const canEditDiscount = @json(Auth::check() && Auth::user()->isAdmin());
let currentSearchResults = [];
let currentFocusIndex = -1;
let searchSequence = 0;
let isAddingItem = false;

function getUnitsInPack(packSizeStr, unitsPerPack) {
    if (packSizeStr) {
        const match = String(packSizeStr).match(/1x(\d+)/i);
        if (match && parseInt(match[1]) > 0) {
            return parseInt(match[1]);
        }
    }
    if (unitsPerPack && parseInt(unitsPerPack) > 0) {
        return parseInt(unitsPerPack);
    }
    return 10;
}

// RETAIL MRP GST INCLUSIVE CALCULATION
function calculatePosTotals() {
    let totalItems = posCart.length;
    let totalQty = 0;
    let mrpTotal = 0;
    let totalItemDisc = 0;
    let netSellingTotal = 0;
    let totalTaxable = 0;
    let totalGst = 0;

    posCart.forEach(item => {
        const unitsInPack = item.units_in_pack || 1;
        const unitPrice = (item.mrp || 0) / unitsInPack;
        const qty = parseInt(item.qty) || 0;
        totalQty += qty;

        const lineGross = unitPrice * qty;
        mrpTotal += lineGross;

        const discAmt = (lineGross * (parseFloat(item.disc_percent) || 0)) / 100;
        totalItemDisc += discAmt;

        const lineNet = lineGross - discAmt;
        netSellingTotal += lineNet;

        const gstRate = parseFloat(item.gst || 12);
        const lineTaxable = lineNet / (1 + (gstRate / 100));
        const lineGst = lineNet - lineTaxable;

        totalTaxable += lineTaxable;
        totalGst += lineGst;
    });

    const discInput = document.getElementById('drawer_discount_percent');
    const extraInput = document.getElementById('drawer_extra_charges');
    const overallDiscPercent = discInput ? (parseFloat(discInput.value) || 0) : 0;
    const overallDiscAmt = (netSellingTotal * overallDiscPercent) / 100;
    const extraCharges = extraInput ? (parseFloat(extraInput.value) || 0) : 0;

    const rawNet = (netSellingTotal - overallDiscAmt) + extraCharges;
    const netPayable = Math.round(rawNet);
    const roundOff = netPayable - rawNet;

    const overallTaxable = totalTaxable * (1 - (overallDiscPercent / 100));
    const overallGst = totalGst * (1 - (overallDiscPercent / 100));

    if (document.getElementById('barTotalItems')) document.getElementById('barTotalItems').textContent = totalItems;
    if (document.getElementById('barTotalQty')) document.getElementById('barTotalQty').textContent = totalQty;
    if (document.getElementById('barNetPayableText')) document.getElementById('barNetPayableText').textContent = '₹ ' + netPayable.toFixed(2);

    if (document.getElementById('drawerMrpTotal')) document.getElementById('drawerMrpTotal').textContent = '₹ ' + mrpTotal.toFixed(2);
    if (document.getElementById('drawerTaxableSubtotal')) document.getElementById('drawerTaxableSubtotal').textContent = '₹ ' + overallTaxable.toFixed(2);
    if (document.getElementById('drawerDiscountAmt')) document.getElementById('drawerDiscountAmt').textContent = '- ₹ ' + (totalItemDisc + overallDiscAmt).toFixed(2);
    if (document.getElementById('drawerGstAmt')) document.getElementById('drawerGstAmt').textContent = '₹ ' + overallGst.toFixed(2);
    if (document.getElementById('drawerRoundOff')) document.getElementById('drawerRoundOff').textContent = '₹ ' + roundOff.toFixed(2);
    if (document.getElementById('drawerNetPayableText')) document.getElementById('drawerNetPayableText').textContent = '₹ ' + netPayable.toFixed(2);
}

// RENDER POS BILLING TABLE WITH PRODUCT CODE, TRASH ICON & ACTION BUTTON
function renderPosGrid() {
    const tbody = document.getElementById('itemGridBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (posCart.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="13" class="text-center py-5">
                    <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-2.5 shadow-sm" style="width: 56px; height: 56px; background-color: #E8F5E9 !important; color: #16833B !important;">
                        <i class="bi bi-capsule fs-2"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">Start billing by searching a medicine</h6>
                    <p class="text-muted small mb-0 font-monospace">Search by brand name, generic salt composition, barcode scanner, or product code</p>
                </td>
            </tr>
        `;
        calculatePosTotals();
        return;
    }

    posCart.forEach((item, idx) => {
        const unitsInPack = item.units_in_pack || 1;
        const unitPrice = (item.mrp || 0) / unitsInPack;
        const lineBase = unitPrice * (item.qty || 0);
        const discAmt = (lineBase * (item.disc_percent || 0)) / 100;
        const lineNet = lineBase - discAmt;

        const row = document.createElement('tr');
        row.dataset.cartIndex = idx;

        let batchCellHTML = '';
        const validBatches = item.valid_batches || [];

        if (item.batch_no && !item.is_batch_open) {
            batchCellHTML = `
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-dark font-monospace fw-bold py-0 px-2 text-nowrap" onclick="toggleRowBatchPanel(${idx})">
                        ${item.batch_no} <i class="bi bi-caret-down-fill small text-success"></i>
                    </button>
                    ${validBatches.length > 1 ? `<span class="badge bg-secondary extra-small">+${validBatches.length - 1} more</span>` : ''}
                </div>
            `;
        } else {
            batchCellHTML = `
                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold font-monospace py-0 px-2 text-nowrap shadow-sm" onclick="toggleRowBatchPanel(${idx})">
                    <i class="bi bi-box-seam me-1"></i> Select Batch ▼
                </button>
            `;
        }

        let panelRowsHTML = '';
        if (validBatches.length === 0) {
            panelRowsHTML = `<tr><td colspan="5" class="text-center text-danger fw-bold py-3"><i class="bi bi-exclamation-octagon me-1"></i> No valid batch available for sale.</td></tr>`;
        } else {
            validBatches.forEach((b, bIdx) => {
                const isActive = (bIdx === (item.highlight_batch_index || 0));
                const discPct = item.disc_percent || 0;
                const sellingPrice = parseFloat(b.price || b.mrp);

                let expDisp = b.expiry_date || '--';
                if (expDisp.includes('-')) {
                    const parts = expDisp.split('-');
                    if (parts.length === 3) {
                        if (parts[0].length === 4) {
                            expDisp = parts[1] + '/' + parts[0].substring(2);
                        } else {
                            expDisp = parts[1] + '/' + parts[2].substring(2);
                        }
                    }
                }

                panelRowsHTML += `
                    <tr class="batch-row-item ${isActive ? 'table-success active-row fw-bold border-start border-4 border-success' : ''} cursor-pointer" onclick="selectRowBatch(${idx}, ${bIdx})">
                        <td class="font-monospace fw-bold text-dark text-truncate ps-2" title="${b.batch_no}">${b.batch_no}</td>
                        <td class="text-center font-monospace text-muted">${expDisp}</td>
                        <td class="text-end font-monospace">₹ ${Math.round(b.mrp)}</td>
                        <td class="text-center font-monospace">${discPct}%</td>
                        <td class="text-end font-monospace text-success fw-bold pe-2">₹ ${sellingPrice.toFixed(2)}</td>
                    </tr>
                `;
            });
        }

        const batchPanelHTML = `
            <div class="pos-row-batch-panel shadow-lg border rounded-3 p-2 bg-white ${item.is_batch_open ? '' : 'd-none'}" id="row_batch_panel_${idx}" onclick="event.stopPropagation()" style="position: absolute; top: 100%; left: 0; z-index: 1050; width: 520px; max-width: calc(100vw - 32px); box-sizing: border-box; overflow-x: hidden;">
                <div class="mb-2 pb-1.5 border-bottom extra-small fw-bold d-flex justify-content-between align-items-center bg-light p-2 rounded">
                    <span class="text-dark d-flex align-items-center text-truncate pe-2">
                        <i class="bi bi-box-seam text-success me-1.5 fs-6"></i>
                        <strong class="text-dark">${item.brand_name}</strong>
                        <span class="text-muted ms-1.5 font-monospace extra-small">&mdash; Select Batch</span>
                    </span>
                    <span class="badge bg-success text-white font-monospace extra-small px-2 py-1 shadow-sm">Press ENTER to select</span>
                </div>
                <div style="width: 100%; max-width: 100%; overflow-x: hidden; overflow-y: auto; max-height: 220px; box-sizing: border-box;">
                    <table class="table table-sm table-hover align-middle extra-small mb-0" style="table-layout: fixed; width: 100%; max-width: 100%; box-sizing: border-box; margin: 0;">
                        <thead class="table-dark font-monospace uppercase" style="background-color: #064E3B !important;">
                            <tr>
                                <th style="width: 28%;" class="ps-2 text-truncate">Batch No</th>
                                <th style="width: 20%;" class="text-center text-truncate">Expiry</th>
                                <th style="width: 16%;" class="text-end text-truncate">MRP</th>
                                <th style="width: 14%;" class="text-center text-truncate">Disc</th>
                                <th style="width: 22%;" class="text-end text-truncate pe-2">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${panelRowsHTML}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        row.innerHTML = `
            <td class="ps-2 text-truncate" title="${item.product_code || ''}">
                <span class="font-monospace fw-bold text-secondary extra-small">${item.product_code || ('DAV-PRD-' + String(item.product_id).padStart(6, '0'))}</span>
            </td>
            <td class="text-truncate" title="${item.brand_name || ''}">
                <button type="button" class="btn btn-sm btn-link text-danger p-0 me-1 text-decoration-none" onclick="removePosItem(${idx})" title="Remove item">
                    <i class="bi bi-trash fs-6"></i>
                </button>
                <strong class="text-dark fs-6">${item.brand_name}</strong>
                <input type="hidden" name="items[${idx}][batch_id]" value="${item.batch_id || ''}">
            </td>
            <td class="text-truncate" title="${item.composition || ''}"><small class="text-muted fw-semibold">${item.composition || '-'}</small></td>
            <td class="text-center text-truncate" title="${item.pack_size || ''}"><small>${item.pack_size || '-'}</small></td>
            <td class="text-center"><span class="badge bg-light text-dark border extra-small px-1">${item.rack_number || '-'}</span></td>
            <td class="pos-row-batch-cell">
                ${batchCellHTML}
                ${batchPanelHTML}
            </td>
            <td class="text-center"><span class="fw-semibold font-monospace extra-small">${item.expiry_date}</span></td>
            <td class="text-end font-monospace extra-small fw-bold">₹ ${(item.mrp || 0).toFixed(2)}</td>
            <td class="text-center px-1">
                <input type="number" class="form-control form-control-sm text-center font-monospace fw-bold px-1" 
                       value="${item.qty}" min="1" max="${item.stock || 9999}" 
                       name="items[${idx}][quantity]"
                       id="qty_input_${idx}"
                       onfocus="this.select()"
                       onchange="updatePosQty(${idx}, this.value)"
                       oninput="updatePosQty(${idx}, this.value)"
                       onkeydown="handleQtyKeyDown(event, ${idx})">
            </td>
            <td class="text-center px-1">
                ${canEditDiscount ? `
                    <input type="number" class="form-control form-control-sm text-center font-monospace px-1" 
                           value="${item.disc_percent}" min="0" max="100" step="0.5"
                           onchange="updatePosDisc(${idx}, this.value)"
                           oninput="updatePosDisc(${idx}, this.value)">
                ` : `
                    <span class="badge bg-light text-dark border font-monospace extra-small" title="Discount is fixed by Admin">${item.disc_percent}%</span>
                    <input type="hidden" name="items[${idx}][discount_percent]" value="${item.disc_percent}">
                `}
            </td>
            <td class="text-center font-monospace extra-small">${item.gst}%</td>
            <td class="text-end fw-bold text-dark fs-6 font-monospace pe-2" id="amount_cell_${idx}">₹ ${lineNet.toFixed(2)}</td>
            <td class="text-center pe-2">
                ${item.is_confirmed 
                    ? `<button type="button" class="btn btn-sm btn-outline-success extra-small fw-bold font-monospace px-1.5 py-0 text-nowrap disabled"><i class="bi bi-check-circle-fill me-0.5"></i> ADDED</button>`
                    : `<button type="button" class="btn btn-sm btn-success fw-bold font-monospace px-2 py-0 shadow-sm text-nowrap" id="add_btn_${idx}" onclick="confirmAndAddCurrentItem(${idx})"><i class="bi bi-check2 me-0.5"></i> ADD</button>`
                }
            </td>
        `;
        tbody.appendChild(row);
    });

    calculatePosTotals();
}

window.toggleRowBatchPanel = function(idx) {
    posCart.forEach((item, i) => {
        if (i === idx) {
            item.is_batch_open = !item.is_batch_open;
            item.highlight_batch_index = 0;
        } else {
            item.is_batch_open = false;
        }
    });
    renderPosGrid();
};

window.selectRowBatch = function(cartIdx, batchIdx) {
    if (isAddingItem) return;
    isAddingItem = true;

    setTimeout(() => { isAddingItem = false; }, 200);

    const item = posCart[cartIdx];
    if (!item || !item.valid_batches || !item.valid_batches[batchIdx]) return;

    const b = item.valid_batches[batchIdx];

    // Confirm batch selection details for the row
    item.batch_id = b.id;
    item.batch_no = b.batch_no;
    item.expiry_date = b.expiry_date;
    item.mrp = parseFloat(b.mrp);
    item.ptr = parseFloat(b.ptr || 0);
    item.price = parseFloat(b.price || b.mrp);
    item.stock = parseInt(b.stock_qty || 0);
    item.is_batch_open = false;

    renderPosGrid();

    // STEP 3: FOCUS DIRECTLY TO QUANTITY INPUT & HIGHLIGHT VALUE
    setTimeout(() => {
        const qtyInput = document.getElementById(`qty_input_${cartIdx}`);
        if (qtyInput) {
            qtyInput.focus();
            qtyInput.select();
        }
    }, 50);
};

function processProductSelection(item) {
    if (!item) return;

    searchSequence++;
    const medInput = document.getElementById('medicineLiveInput');
    const medBox = document.getElementById('med_suggestions_box');

    if (medBox) {
        medBox.classList.add('d-none');
        medBox.innerHTML = '';
    }
    if (medInput) medInput.value = '';

    currentSearchResults = [];
    currentFocusIndex = -1;

    const today = new Date().toISOString().split('T')[0];

    let rawBatches = (item.batches && item.batches.length > 0) ? item.batches.map(b => ({
        id: b.batch_id || b.id,
        batch_no: b.batch_no,
        expiry_date: b.expiry || b.expiry_date,
        raw_expiry: b.raw_expiry || b.expiry || b.expiry_date,
        mrp: b.mrp,
        ptr: b.ptr || 0,
        price: b.price || b.mrp,
        stock_qty: b.stock_qty,
        is_fefo: true
    })) : [{
        id: item.batch_id || item.id,
        batch_no: item.batch_no || 'DEFAULT',
        expiry_date: item.expiry_date || item.expiry || '31-12-2027',
        raw_expiry: item.raw_expiry || item.expiry_date || item.expiry || '2027-12-31',
        mrp: item.mrp || 100,
        ptr: item.ptr || 80,
        price: item.price || item.mrp || 100,
        stock_qty: item.stock_qty || 100,
        is_fefo: true
    }];

    const validBatches = rawBatches.filter(b => {
        const expStr = b.raw_expiry || b.expiry_date;
        if (!expStr) return true;
        const expDate = new Date(expStr).toISOString().split('T')[0];
        return expDate >= today && (b.stock_qty > 0 || item.stock_qty > 0);
    });

    validBatches.sort((a, b) => new Date(a.raw_expiry || a.expiry_date) - new Date(b.raw_expiry || b.expiry_date));

    // Close any other open batch panels
    posCart.forEach(i => i.is_batch_open = false);

    const unitsInPack = getUnitsInPack(item.pack_size, item.units_per_pack);
    const defaultBatch = validBatches.length > 0 ? validBatches[0] : null;

    const pTitle = item.product_name || item.brand_name || item.name;

    // STEP 1: Medicine ENTER -> Create UNCONFIRMED item with batch selector OPEN!
    const newItem = {
        product_id: item.product_id || item.id,
        product_code: item.product_code || ('DAV-PRD-' + String(item.product_id || item.id).padStart(6, '0')),
        brand_name: pTitle,
        composition: item.composition,
        pack_size: item.pack_size,
        units_in_pack: unitsInPack,
        rack_number: item.rack_number,
        gst: parseFloat(item.gst || 12),
        qty: unitsInPack,
        disc_percent: 0,
        valid_batches: validBatches,
        highlight_batch_index: 0,
        batch_id: defaultBatch ? defaultBatch.id : null,
        batch_no: defaultBatch ? defaultBatch.batch_no : null,
        expiry_date: defaultBatch ? defaultBatch.expiry_date : '--',
        mrp: defaultBatch ? parseFloat(defaultBatch.mrp) : parseFloat(item.mrp || 0),
        ptr: defaultBatch ? parseFloat(defaultBatch.ptr || 0) : parseFloat(item.ptr || 0),
        price: defaultBatch ? parseFloat(defaultBatch.price || defaultBatch.mrp) : parseFloat(item.price || item.mrp || 0),
        stock: defaultBatch ? parseInt(defaultBatch.stock_qty || 0) : parseInt(item.stock_qty || 0),
        is_confirmed: false, // NEVER confirm on medicine ENTER!
        is_batch_open: true  // ALWAYS open batch selection popup on medicine ENTER!
    };

    posCart.push(newItem);
    renderPosGrid();

    // Focus search input to catch batch ENTER & arrow key navigation!
    setTimeout(() => {
        if (medInput) {
            medInput.value = '';
            medInput.focus();
        }
    }, 50);
}

window.confirmAndAddCurrentItem = function(cartIdx) {
    if (isAddingItem) return;
    isAddingItem = true;

    setTimeout(() => { isAddingItem = false; }, 200);

    const item = posCart[cartIdx];
    if (!item) return;

    if (!item.batch_id) {
        alert(`Please select a batch for '${item.brand_name}' before adding.`);
        toggleRowBatchPanel(cartIdx);
        return;
    }

    const qtyInput = document.getElementById(`qty_input_${cartIdx}`);
    const qty = parseInt(qtyInput ? qtyInput.value : item.qty) || 0;

    if (qty <= 0) {
        alert('Please enter a valid quantity greater than 0.');
        if (qtyInput) {
            qtyInput.focus();
            qtyInput.select();
        }
        return;
    }

    if (qty > item.stock) {
        alert(`Stock limit exceeded. Only ${item.stock} units available in selected batch '${item.batch_no}'.`);
        if (qtyInput) {
            qtyInput.focus();
            qtyInput.select();
        }
        return;
    }

    // CHECK SAME-BATCH DUPLICATE IN CART
    const existingIdx = posCart.findIndex((cartItem, idx) => {
        return idx !== cartIdx 
            && cartItem.is_confirmed 
            && parseInt(cartItem.product_id) === parseInt(item.product_id) 
            && parseInt(cartItem.batch_id) === parseInt(item.batch_id);
    });

    if (existingIdx >= 0) {
        const existingItem = posCart[existingIdx];
        let newQty = parseInt(existingItem.qty || 0) + qty;
        if (newQty > existingItem.stock) {
            newQty = existingItem.stock;
        }
        existingItem.qty = newQty;
        posCart.splice(cartIdx, 1);
    } else {
        item.qty = qty;
        item.is_confirmed = true;
        item.is_batch_open = false;
    }

    currentSearchResults = [];
    currentFocusIndex = -1;
    searchSequence++;

    renderPosGrid();

    // STEP 4: REFOCUS MEDICINE SEARCH BAR FOR NEXT MEDICINE
    setTimeout(() => {
        const medInput = document.getElementById('medicineLiveInput');
        if (medInput) {
            medInput.value = '';
            medInput.focus();
        }
        const medBox = document.getElementById('med_suggestions_box');
        if (medBox) {
            medBox.classList.add('d-none');
            medBox.innerHTML = '';
        }
    }, 50);
};

window.handleQtyKeyDown = function(event, cartIdx) {
    if (event.key === 'Enter') {
        event.preventDefault();
        event.stopPropagation();
        confirmAndAddCurrentItem(cartIdx);
    }
};

function processProductSelection(item) {
    if (!item) return;

    searchSequence++;
    const medInput = document.getElementById('medicineLiveInput');
    const medBox = document.getElementById('med_suggestions_box');

    if (medBox) {
        medBox.classList.add('d-none');
        medBox.innerHTML = '';
    }
    if (medInput) medInput.value = '';

    currentSearchResults = [];
    currentFocusIndex = -1;

    const today = new Date().toISOString().split('T')[0];

    let rawBatches = (item.batches && item.batches.length > 0) ? item.batches : [{
        id: item.batch_id,
        batch_no: item.batch_no,
        expiry_date: item.expiry_date,
        raw_expiry: item.raw_expiry || item.expiry_date,
        mrp: item.mrp,
        ptr: item.ptr,
        price: item.price,
        stock_qty: item.stock_qty,
        is_fefo: true
    }];

    const validBatches = rawBatches.filter(b => {
        const expStr = b.raw_expiry || b.expiry_date;
        if (!expStr) return true;
        const expDate = new Date(expStr).toISOString().split('T')[0];
        return expDate >= today && (b.stock_qty > 0 || item.stock_qty > 0);
    });

    validBatches.sort((a, b) => new Date(a.raw_expiry || a.expiry_date) - new Date(b.raw_expiry || b.expiry_date));

    // Close any other open batch panels
    posCart.forEach(i => i.is_batch_open = false);

    const unitsInPack = getUnitsInPack(item.pack_size, item.units_per_pack);
    const defaultBatch = validBatches.length > 0 ? validBatches[0] : null;

    // STEP 1: Medicine ENTER -> Create UNCONFIRMED item with batch selector OPEN!
    const newItem = {
        product_id: item.product_id,
        product_code: item.product_code || ('DAV-PRD-' + String(item.product_id).padStart(6, '0')),
        brand_name: item.brand_name,
        composition: item.composition,
        pack_size: item.pack_size,
        units_in_pack: unitsInPack,
        rack_number: item.rack_number,
        gst: parseFloat(item.gst || 12),
        qty: unitsInPack,
        disc_percent: 0,
        valid_batches: validBatches,
        highlight_batch_index: 0,
        batch_id: defaultBatch ? defaultBatch.id : null,
        batch_no: defaultBatch ? defaultBatch.batch_no : null,
        expiry_date: defaultBatch ? defaultBatch.expiry_date : '--',
        mrp: defaultBatch ? parseFloat(defaultBatch.mrp) : parseFloat(item.mrp || 0),
        ptr: defaultBatch ? parseFloat(defaultBatch.ptr || 0) : parseFloat(item.ptr || 0),
        price: defaultBatch ? parseFloat(defaultBatch.price || defaultBatch.mrp) : parseFloat(item.price || item.mrp || 0),
        stock: defaultBatch ? parseInt(defaultBatch.stock_qty || 0) : parseInt(item.stock_qty || 0),
        is_confirmed: false, // NEVER confirm on medicine ENTER!
        is_batch_open: true  // ALWAYS open batch selection popup on medicine ENTER!
    };

    posCart.push(newItem);
    renderPosGrid();

    // Focus search input to catch batch ENTER & arrow key navigation!
    setTimeout(() => {
        if (medInput) {
            medInput.value = '';
            medInput.focus();
        }
    }, 50);
}

window.confirmAndAddCurrentItem = function(cartIdx) {
    if (isAddingItem) return;
    isAddingItem = true;

    setTimeout(() => { isAddingItem = false; }, 200);

    const item = posCart[cartIdx];
    if (!item) return;

    if (!item.batch_id) {
        alert(`Please select a batch for '${item.brand_name}' before adding.`);
        toggleRowBatchPanel(cartIdx);
        return;
    }

    const qtyInput = document.getElementById(`qty_input_${cartIdx}`);
    const qty = parseInt(qtyInput ? qtyInput.value : item.qty) || 0;

    if (qty <= 0) {
        alert('Please enter a valid quantity greater than 0.');
        if (qtyInput) {
            qtyInput.focus();
            qtyInput.select();
        }
        return;
    }

    if (qty > item.stock) {
        alert(`Stock limit exceeded. Only ${item.stock} units available in selected batch '${item.batch_no}'.`);
        if (qtyInput) {
            qtyInput.focus();
            qtyInput.select();
        }
        return;
    }

    item.qty = qty;
    item.is_confirmed = true;
    item.is_batch_open = false;

    currentSearchResults = [];
    currentFocusIndex = -1;
    searchSequence++;

    renderPosGrid();

    const medInput = document.getElementById('medicineLiveInput');
    if (medInput) {
        medInput.value = '';
        medInput.focus();
    }
    const medBox = document.getElementById('med_suggestions_box');
    if (medBox) {
        medBox.classList.add('d-none');
        medBox.innerHTML = '';
    }
};

window.handleQtyKeyDown = function(event, cartIdx) {
    if (event.key === 'Enter') {
        event.preventDefault();
        event.stopPropagation();
        confirmAndAddCurrentItem(cartIdx);
    }
};

window.removePosItem = function(idx) {
    posCart.splice(idx, 1);
    renderPosGrid();
};

window.updatePosQty = function(idx, val) {
    const qty = parseInt(val) || 1;
    if (posCart[idx]) {
        posCart[idx].qty = qty;
        calculatePosTotals();
        const amtCell = document.getElementById(`amount_cell_${idx}`);
        if (amtCell) {
            const unitsInPack = posCart[idx].units_in_pack || 1;
            const unitPrice = (posCart[idx].mrp || 0) / unitsInPack;
            const lineBase = unitPrice * qty;
            const discAmt = (lineBase * (posCart[idx].disc_percent || 0)) / 100;
            const lineNet = lineBase - discAmt;
            amtCell.textContent = '₹ ' + lineNet.toFixed(2);
        }
    }
};

window.updatePosDisc = function(idx, val) {
    if (posCart[idx]) {
        posCart[idx].disc_percent = parseFloat(val) || 0;
        calculatePosTotals();
        const amtCell = document.getElementById(`amount_cell_${idx}`);
        if (amtCell) {
            const unitsInPack = posCart[idx].units_in_pack || 1;
            const unitPrice = (posCart[idx].mrp || 0) / unitsInPack;
            const lineBase = unitPrice * posCart[idx].qty;
            const discAmt = (lineBase * posCart[idx].disc_percent) / 100;
            const lineNet = lineBase - discAmt;
            amtCell.textContent = '₹ ' + lineNet.toFixed(2);
        }
    }
};

window.validateBillingForm = function(isFinalSubmit = true) {
    const nameVal = document.getElementById('customer_name')?.value?.trim() || '';
    const phoneVal = document.getElementById('customer_phone')?.value?.trim() || '';
    const docVal = document.getElementById('doctor_name')?.value?.trim() || '';

    if (!nameVal) {
        alert('Customer Name is required.');
        document.getElementById('customer_name')?.focus();
        return false;
    }

    const cleanPhone = phoneVal.replace(/\D/g, '');
    if (!phoneVal || cleanPhone.length < 10) {
        alert('Valid 10-digit Mobile Number is required.');
        document.getElementById('customer_phone')?.focus();
        return false;
    }

    if (!docVal) {
        alert('Doctor Name is required.');
        document.getElementById('doctor_name')?.focus();
        return false;
    }

    if (posCart.length === 0) {
        alert('Please add at least one medicine before saving the bill.');
        return false;
    }

    for (let i = 0; i < posCart.length; i++) {
        if (!posCart[i].batch_id) {
            alert(`Please select a batch for '${posCart[i].brand_name}' before saving.`);
            toggleRowBatchPanel(i);
            return false;
        }
        if (!posCart[i].qty || posCart[i].qty <= 0) {
            alert('Please enter a valid quantity.');
            return false;
        }
    }

    return true;
};

window.handleFormSubmission = function(event) {
    if (!validateBillingForm(true)) {
        event.preventDefault();
        return false;
    }
    if (window.currentActiveBillId) {
        let bills = window.getActiveBills();
        bills = bills.filter(b => b.id !== window.currentActiveBillId);
        window.saveActiveBills(bills);
    }
window.showPosSuccessToast = function() {
    const toast = document.getElementById('posSuccessToast');
    if (!toast) return;

    toast.classList.remove('d-none');

    // Automatically hide after 900ms without blocking UI interactions
    setTimeout(() => {
        toast.classList.add('d-none');
    }, 900);
};

window.showPosErrorAlert = function(msg) {
    const alertBox = document.getElementById('posErrorAlertBox');
    if (alertBox) {
        alertBox.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show m-2 shadow-sm fw-bold font-monospace" role="alert">
                <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
    } else {
        alert(msg);
    }
};

window.resetPosBillingWorkspace = function() {
    // 1. Clear cart
    posCart = [];
    renderPosGrid();

    // 2. Clear customer / doctor / notes inputs
    const nameInp = document.getElementById('customer_name');
    if (nameInp) nameInp.value = '';
    const phoneInp = document.getElementById('customer_phone');
    if (phoneInp) phoneInp.value = '';
    const docInp = document.getElementById('doctor_name');
    if (docInp) docInp.value = '';
    const ageInp = document.getElementById('customer_age');
    if (ageInp) ageInp.value = '';
    const addrInp = document.getElementById('customer_address');
    if (addrInp) addrInp.value = '';
    const selCustId = document.getElementById('selected_customer_id');
    if (selCustId) selCustId.value = '';
    const selDocId = document.getElementById('selected_doctor_id');
    if (selDocId) selDocId.value = '';

    // 3. Clear drawer payment & discount inputs
    const drawerDisc = document.getElementById('drawer_discount_percent');
    if (drawerDisc) drawerDisc.value = '0';
    const drawerExtra = document.getElementById('drawer_extra_charges');
    if (drawerExtra) drawerExtra.value = '0';

    // Close payment drawer if open
    const drawer = document.getElementById('paymentDrawer');
    if (drawer && drawer.classList.contains('open')) {
        drawer.classList.remove('open');
    }

    // 4. Focus Medicine Search Bar immediately!
    setTimeout(() => {
        const medInput = document.getElementById('medicineLiveInput');
        if (medInput) {
            medInput.value = '';
            medInput.focus();
        }
    }, 50);
};

window.handleFormSubmission = function(event) {
    if (event) event.preventDefault();
    submitCompletedBillAction(false);
    return false;
};

window.saveDraftBillAction = function() {
    if (!validateBillingForm(false)) {
        return false;
    }

    const form = document.getElementById('posBillingForm');
    if (!form) return false;

    const statusInput = document.getElementById('pos_bill_status');
    if (statusInput) statusInput.value = 'Hold';

    window.showDavaHomeFullPageLoader('Holding bill as Active Draft...');
    form.submit();
};

window.submitCompletedBillAction = function(shouldPrint = false) {
    if (!validateBillingForm(true)) {
        return false;
    }

    const form = document.getElementById('posBillingForm');
    if (!form) return false;

    const statusInput = document.getElementById('pos_bill_status');
    if (statusInput) statusInput.value = 'Completed';

    let printInput = document.getElementById('should_print_input');
    if (!printInput) {
        printInput = document.createElement('input');
        printInput.type = 'hidden';
        printInput.name = 'should_print';
        printInput.id = 'should_print_input';
        form.appendChild(printInput);
    }
    printInput.value = shouldPrint ? '1' : '0';

    if (window.currentActiveBillId) {
        let bills = window.getActiveBills();
        bills = bills.filter(b => b.id !== window.currentActiveBillId);
        window.saveActiveBills(bills);
    }

    const formData = new FormData(form);

    // Disable submit buttons temporarily to prevent double submission
    const saveBtns = document.querySelectorAll('#btnCompleteInvoice, #taskbarSavePrint, #taskbarSave');
    saveBtns.forEach(b => b.disabled = true);

    fetch("{{ route('billing.store', [], false) }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        saveBtns.forEach(b => b.disabled = false);

        if (data.success) {
            // 1. Show quick non-blocking ✓ BILL SAVED SUCCESSFULLY toast
            showPosSuccessToast();

            // 2. Trigger print if SAVE & PRINT selected
            if (shouldPrint && (data.print_url || data.bill_id)) {
                const printUrl = data.print_url || `{{ url('/billing') }}/${data.bill_id}/print`;
                window.open(printUrl, '_blank');
            }

            // 3. Update header invoice number to next sequential number
            if (data.next_bill_no) {
                const headerNo = document.getElementById('header_bill_no');
                if (headerNo) headerNo.value = data.next_bill_no;
            }

            // 4. Reset billing workspace immediately for next customer
            resetPosBillingWorkspace();
        } else {
            showPosErrorAlert(data.message || 'Failed to save bill.');
        }
    })
    .catch(err => {
        saveBtns.forEach(b => b.disabled = false);
        console.error('Bill save error:', err);
        showPosErrorAlert('Connection error while saving bill. Please check your network.');
    });

    return false;
};

window.minimizeCurrentBill = function() {
    if (window.electronAPI && typeof window.electronAPI.minimizeWindow === 'function') {
        window.electronAPI.minimizeWindow();
        return;
    }
    
    const workspace = document.querySelector('.dh-billing-workspace');
    if (workspace) {
        workspace.classList.toggle('dh-workspace-minimized');
    }
};

window.closeCurrentBill = function() {
    const hasItems = typeof posCart !== 'undefined' && posCart.length > 0;
    const customerName = document.getElementById('customer_name')?.value?.trim();

    let confirmMsg = 'Close POS Terminal?';
    if (hasItems || customerName) {
        confirmMsg = 'You have an unfinished bill in progress. Do you want to close the POS terminal without saving?';
    }

    if (confirm(confirmMsg)) {
        window.location.href = "{{ route('dashboard', [], false) }}";
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const drawer = document.getElementById('paymentDrawer');
    const btnClose1 = document.getElementById('btnCloseDrawer');
    const btnClose2 = document.getElementById('btnCloseDrawer2');

    window.openPaymentDrawerAction = function() {
        if (!validateBillingForm(false)) return;
        if (drawer) drawer.classList.toggle('open');
    };

    if (btnClose1) btnClose1.addEventListener('click', () => drawer.classList.remove('open'));
    if (btnClose2) btnClose2.addEventListener('click', () => drawer.classList.remove('open'));

    // =========================================================================
    // FAST LIVE AUTOCOMPLETE FOR CUSTOMER NAME & MOBILE (FROM 1st CHARACTER!)
    // =========================================================================
    let custDebounceTimer = null;
    let isSelectingCustomer = false;
    let isSelectingDoctor = false;

    let selectedCustomerState = {
        id: document.getElementById('selected_customer_id')?.value || null,
        name: document.getElementById('customer_name')?.value?.trim() || null,
        phone: document.getElementById('customer_phone')?.value?.trim() || null
    };

    let selectedDoctorState = {
        id: document.getElementById('selected_doctor_id')?.value || null,
        name: document.getElementById('doctor_name')?.value?.trim() || null
    };

    const custName = document.getElementById('customer_name');
    const custPhone = document.getElementById('customer_phone');
    const docInput = document.getElementById('doctor_name');
    const nameBox = document.getElementById('cust_name_suggestions_box');
    const phoneBox = document.getElementById('cust_phone_suggestions_box');

    // Watcher: Mobile field manual edit -> Clear old customer link & clear name if it belonged to old customer
    if (custPhone) {
        custPhone.addEventListener('input', function() {
            if (isSelectingCustomer) return;
            const currentPhoneVal = this.value.trim();

            if (selectedCustomerState.phone && currentPhoneVal !== selectedCustomerState.phone) {
                const idInput = document.getElementById('selected_customer_id');
                if (idInput) idInput.value = '';

                if (custName && custName.value.trim() === selectedCustomerState.name) {
                    custName.value = '';
                }

                selectedCustomerState = { id: null, name: null, phone: null };
            }
        });
    }

    // Watcher: Name field manual edit -> Clear old customer link
    if (custName) {
        custName.addEventListener('input', function() {
            if (isSelectingCustomer) return;
            const currentNameVal = this.value.trim();

            if (selectedCustomerState.name && currentNameVal !== selectedCustomerState.name) {
                const idInput = document.getElementById('selected_customer_id');
                if (idInput) idInput.value = '';

                selectedCustomerState = { id: null, name: null, phone: null };
            }
        });
    }

    // Watcher: Doctor field manual edit -> Clear old doctor ID
    if (docInput) {
        docInput.addEventListener('input', function() {
            if (isSelectingDoctor) return;
            const currentDocVal = this.value.trim();
            const docIdInput = document.getElementById('selected_doctor_id');

            if (selectedDoctorState.name && currentDocVal !== selectedDoctorState.name) {
                if (docIdInput) docIdInput.value = '';
                selectedDoctorState = { id: null, name: null };
            }

            if (!currentDocVal && docIdInput) {
                docIdInput.value = '';
                selectedDoctorState = { id: null, name: null };
            }
        });
    }

    function setupCustomerLiveSearch(inputEl, boxEl) {
        if (!inputEl || !boxEl) return;

        let currentCustResults = [];
        let activeCustIndex = -1;

        inputEl.addEventListener('input', function() {
            if (isSelectingCustomer) return;
            clearTimeout(custDebounceTimer);
            const query = this.value.trim();

            if (query.length < 1) {
                boxEl.classList.add('d-none');
                boxEl.innerHTML = '';
                currentCustResults = [];
                activeCustIndex = -1;
                return;
            }

            boxEl.innerHTML = `
                <div class="p-2 text-center text-muted font-monospace extra-small">
                    <div class="spinner-border spinner-border-sm text-success me-1" role="status"></div>
                    Searching patient...
                </div>
            `;
            boxEl.classList.remove('d-none');

            custDebounceTimer = setTimeout(() => {
                fetch(`{{ route('billing.live-customer-search', [], false) }}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => {
                        if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                        return res.json();
                    })
                    .then(resData => {
                        if (isSelectingCustomer) return;
                        const data = (resData && resData.success && Array.isArray(resData.results)) ? resData.results : (Array.isArray(resData) ? resData : []);
                        currentCustResults = data;
                        activeCustIndex = -1;
                        boxEl.innerHTML = '';

                        if (data && data.length > 0) {
                            data.forEach((c, idx) => {
                                const div = document.createElement('div');
                                div.className = 'cust-search-item border-bottom cursor-pointer p-2';
                                div.dataset.index = idx;
                                const cName = c.name;
                                const cPhone = c.mobile || c.phone || '';
                                div.innerHTML = `
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="pe-2 overflow-hidden">
                                            <strong class="text-dark d-block text-truncate" style="font-size: 0.875rem;">${cName}</strong>
                                            <div class="text-success font-monospace extra-small d-flex align-items-center gap-1 mt-0.5">
                                                <i class="bi bi-telephone-fill text-success"></i>
                                                <span>${cPhone}</span>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-success px-2 py-1 fw-bold extra-small text-nowrap flex-shrink-0" style="background-color: #2E7D32;">Select</button>
                                    </div>
                                `;
                                div.addEventListener('mousedown', function(e) { e.preventDefault(); });
                                div.addEventListener('click', function() {
                                    selectCustomerProfile({
                                        id: c.customer_id || c.id,
                                        name: cName,
                                        phone: cPhone,
                                        doctor_name: c.last_doctor_name || null
                                    });
                                });
                                boxEl.appendChild(div);
                            });
                        } else {
                            boxEl.innerHTML = `
                                <div class="p-2 text-center text-muted extra-small font-monospace">
                                    <i class="bi bi-person-x me-1 text-warning"></i> No matching patient found. 
                                    <span class="fw-bold text-dark d-block mt-1">New customer will be registered on Save.</span>
                                </div>
                            `;
                        }
                        boxEl.classList.remove('d-none');
                    })
                    .catch(err => {
                        console.error('Customer search error:', err);
                        boxEl.innerHTML = `
                            <div class="p-2 text-center text-danger extra-small font-monospace">
                                Error loading patient search.
                            </div>
                        `;
                    });
        }, 150);
    });

        // Keyboard ArrowUp / ArrowDown / Enter navigation
        inputEl.addEventListener('keydown', function(e) {
            const items = boxEl.querySelectorAll('.cust-search-item');

            if (e.key === 'Enter') {
                e.preventDefault();
                const query = this.value.trim();
                if (query.length > 0 && currentCustResults.length > 0 && !boxEl.classList.contains('d-none')) {
                    const sel = (activeCustIndex >= 0 && activeCustIndex < currentCustResults.length)
                        ? currentCustResults[activeCustIndex]
                        : currentCustResults[0];
                    selectCustomerProfile(sel);
                } else {
                    boxEl.classList.add('d-none');
                }
                return;
            }

            if (items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeCustIndex++;
                if (activeCustIndex >= items.length) activeCustIndex = 0;
                setActiveCustItem(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeCustIndex--;
                if (activeCustIndex < 0) activeCustIndex = items.length - 1;
                setActiveCustItem(items);
            } else if (e.key === 'Escape') {
                boxEl.classList.add('d-none');
            }
        });

        function setActiveCustItem(items) {
            items.forEach(el => el.classList.remove('active-item', 'bg-light'));
            if (activeCustIndex >= 0 && items[activeCustIndex]) {
                items[activeCustIndex].classList.add('active-item', 'bg-light');
                items[activeCustIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        function selectCustomerProfile(c) {
            if (!c || isSelectingCustomer) return;
            isSelectingCustomer = true;

            if (custName) custName.value = c.name;
            if (custPhone) custPhone.value = c.phone;

            const idInput = document.getElementById('selected_customer_id');
            if (idInput) idInput.value = c.id || '';

            selectedCustomerState = {
                id: c.id || null,
                name: c.name,
                phone: c.phone
            };

            if (nameBox) {
                nameBox.classList.add('d-none');
                nameBox.innerHTML = '';
            }
            if (phoneBox) {
                phoneBox.classList.add('d-none');
                phoneBox.innerHTML = '';
            }
            currentCustResults = [];
            activeCustIndex = -1;

            // DO NOT auto-populate doctor field unless explicitly assigned to customer
            if (c.doctor_id && c.doctor_name) {
                if (docInput) docInput.value = c.doctor_name;
                const docIdInput = document.getElementById('selected_doctor_id');
                if (docIdInput) docIdInput.value = c.doctor_id;
            }

            setTimeout(() => { isSelectingCustomer = false; }, 300);

            const medInput = document.getElementById('medicineLiveInput');
            if (medInput) {
                medInput.focus();
            }
        }
    }

    setupCustomerLiveSearch(custName, nameBox);
    setupCustomerLiveSearch(custPhone, phoneBox);

    window.showCustomerHistoryModal = function() {
        const phone = document.getElementById('customer_phone')?.value?.trim() || '';
        const name = document.getElementById('customer_name')?.value?.trim() || '';
        const modalEl = document.getElementById('customerHistoryModal');
        const modalBody = document.getElementById('custHistoryModalBody');

        if (!modalEl || !modalBody) return;

        const bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();

        if (!phone && !name) {
            modalBody.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-person-exclamation fs-2 text-warning d-block mb-2"></i>
                    Please enter a Patient Name or Mobile Number to search purchase history.
                </div>
            `;
            return;
        }

        modalBody.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-success mb-2" role="status"></div>
                <p class="text-muted small font-monospace">Fetching patient purchase history from database...</p>
            </div>
        `;

        fetch(`{{ route('billing.api.patient-history', [], false) }}?phone=${encodeURIComponent(phone)}&name=${encodeURIComponent(name)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => {
                if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                return res.json();
            })
            .then(data => {
                if (!data.success || !data.bills || data.bills.length === 0) {
                    modalBody.innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-folder-x fs-2 text-muted d-block mb-2"></i>
                            No previous purchase history found for <strong>${name || phone}</strong>.
                        </div>
                    `;
                    return;
                }

                let html = `
                    <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-2 rounded border">
                        <div>
                            <strong class="text-dark fs-6">${data.customer_name || 'Patient'}</strong>
                            <span class="text-muted extra-small d-block font-monospace"><i class="bi bi-telephone me-1"></i>${data.customer_phone}</span>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-success font-monospace px-2 py-1">${data.total_bills} Total Bills</span>
                            <strong class="text-dark font-monospace d-block mt-1">Total: ₹ ${data.total_spent.toFixed(2)}</strong>
                        </div>
                    </div>
                    <div class="accordion" id="custHistoryAccordion">
                `;

                data.bills.forEach((b, bIdx) => {
                    let itemsTableRows = '';
                    b.items.forEach(it => {
                        itemsTableRows += `
                            <tr>
                                <td><strong class="text-dark">${it.product_name}</strong></td>
                                <td><small class="text-muted">${it.composition}</small></td>
                                <td><span class="badge bg-light text-dark border font-monospace">${it.batch_no}</span></td>
                                <td class="text-center font-monospace fw-bold">${it.quantity}</td>
                                <td class="text-end font-monospace">₹ ${it.mrp.toFixed(2)}</td>
                                <td class="text-end font-monospace fw-bold">₹ ${it.total_amount.toFixed(2)}</td>
                            </tr>
                        `;
                    });

                    html += `
                        <div class="accordion-item mb-2 border rounded shadow-sm">
                            <h2 class="accordion-header" id="headingHist${bIdx}">
                                <button class="accordion-button ${bIdx > 0 ? 'collapsed' : ''} py-2 px-3 bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHist${bIdx}">
                                    <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                        <div>
                                            <span class="badge bg-dark font-monospace me-2"># ${b.bill_no}</span>
                                            <small class="text-muted font-monospace me-2"><i class="bi bi-calendar-event me-1"></i>${b.date}</small>
                                            <small class="text-primary fw-semibold"><i class="bi bi-prescription2 me-1"></i>${b.doctor_name}</small>
                                        </div>
                                        <div class="text-end">
                                            <strong class="text-success font-monospace fs-6 me-2">₹ ${b.net_amount.toFixed(2)}</strong>
                                            <span class="badge bg-light text-dark border font-monospace extra-small">${b.payment_mode}</span>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapseHist${bIdx}" class="accordion-collapse collapse ${bIdx === 0 ? 'show' : ''}" data-bs-parent="#custHistoryAccordion">
                                <div class="accordion-body p-2 bg-light">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0 extra-small">
                                            <thead class="table-light uppercase font-monospace">
                                                <tr>
                                                    <th>Product Name</th>
                                                    <th>Salt / Composition</th>
                                                    <th>Batch</th>
                                                    <th class="text-center">Qty</th>
                                                    <th class="text-end">MRP</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${itemsTableRows}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                html += `</div>`;
                modalBody.innerHTML = html;
            })
            .catch(err => {
                console.error(err);
                modalBody.innerHTML = `<div class="p-3 text-center text-danger">Failed to load purchase history.</div>`;
            });
    };

    // =========================================================================
    // FAST LIVE AUTOCOMPLETE FOR DOCTOR NAME
    // =========================================================================
    const docBox = document.getElementById('doc_suggestions_box');

    if (docInput && docBox) {
        let docDebounceTimer = null;
        let currentDocResults = [];
        let activeDocIndex = -1;

        docInput.addEventListener('input', function() {
            if (isSelectingDoctor) return;
            clearTimeout(docDebounceTimer);
            const query = this.value.trim();

            if (query.length < 1) {
                docBox.classList.add('d-none');
                docBox.innerHTML = '';
                currentDocResults = [];
                activeDocIndex = -1;
                return;
            }

            docBox.innerHTML = `
                <div class="p-2 text-center text-muted font-monospace extra-small">
                    <div class="spinner-border spinner-border-sm text-success me-1" role="status"></div>
                    Searching doctor...
                </div>
            `;
            docBox.classList.remove('d-none');

            docDebounceTimer = setTimeout(() => {
                fetch(`{{ route('billing.api.doctors', [], false) }}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => {
                        if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                        return res.json();
                    })
                    .then(data => {
                        if (isSelectingDoctor) return;
                        currentDocResults = data;
                        activeDocIndex = -1;
                        docBox.innerHTML = '';

                        if (data && data.length > 0) {
                            data.forEach((d, idx) => {
                                const div = document.createElement('div');
                                div.className = 'doc-search-item border-bottom cursor-pointer p-2';
                                div.dataset.index = idx;
                                div.innerHTML = `
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="pe-2 overflow-hidden">
                                            <strong class="text-dark d-block text-truncate" style="font-size: 0.875rem;">${d.name}</strong>
                                            <small class="text-muted extra-small d-block text-truncate">${d.qualification || 'MBBS'} &bull; Reg: ${d.registration_no || 'N/A'}</small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-success px-2 py-1 fw-bold extra-small text-nowrap flex-shrink-0" style="background-color: #2E7D32;">Select</button>
                                    </div>
                                `;
                                div.addEventListener('mousedown', function(e) { e.preventDefault(); });
                                div.addEventListener('click', function() {
                                    selectDoctorProfile(d);
                                });
                                docBox.appendChild(div);
                            });
                        } else {
                            docBox.innerHTML = `
                                <div class="p-2 text-center text-muted extra-small font-monospace">
                                    <i class="bi bi-prescription2 me-1 text-warning"></i> No doctor profile found.
                                </div>
                            `;
                        }
                        docBox.classList.remove('d-none');
                    })
                    .catch(err => {
                        console.error('Doctor search error:', err);
                        docBox.innerHTML = `
                            <div class="p-2 text-center text-danger extra-small font-monospace">
                                Error loading doctor search.
                            </div>
                        `;
                    });
            }, 150);
        });

        docInput.addEventListener('keydown', function(e) {
            const items = docBox.querySelectorAll('.doc-search-item');

            if (e.key === 'Enter') {
                e.preventDefault();
                const query = this.value.trim();
                if (query.length > 0 && currentDocResults.length > 0 && !docBox.classList.contains('d-none')) {
                    const sel = (activeDocIndex >= 0 && activeDocIndex < currentDocResults.length)
                        ? currentDocResults[activeDocIndex]
                        : currentDocResults[0];
                    selectDoctorProfile(sel);
                } else {
                    docBox.classList.add('d-none');
                }
                return;
            }

            if (items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeDocIndex++;
                if (activeDocIndex >= items.length) activeDocIndex = 0;
                setActiveDocItem(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeDocIndex--;
                if (activeDocIndex < 0) activeDocIndex = items.length - 1;
                setActiveDocItem(items);
            } else if (e.key === 'Escape') {
                docBox.classList.add('d-none');
            }
        });

        function setActiveDocItem(items) {
            items.forEach(el => el.classList.remove('active-item', 'bg-light'));
            if (activeDocIndex >= 0 && items[activeDocIndex]) {
                items[activeDocIndex].classList.add('active-item', 'bg-light');
                items[activeDocIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        function selectDoctorProfile(d) {
            if (!d || isSelectingDoctor) return;
            isSelectingDoctor = true;

            if (docInput) docInput.value = d.name;
            const docIdInput = document.getElementById('selected_doctor_id');
            if (docIdInput) docIdInput.value = d.id || '';

            selectedDoctorState = {
                id: d.id || null,
                name: d.name
            };

            if (docBox) {
                docBox.classList.add('d-none');
                docBox.innerHTML = '';
            }
            currentDocResults = [];
            activeDocIndex = -1;

            setTimeout(() => { isSelectingDoctor = false; }, 300);

            const medInput = document.getElementById('medicineLiveInput');
            if (medInput) {
                medInput.focus();
            }
        }
    }

    // =========================================================================
    // LIVE MEDICINE SEARCH
    // =========================================================================
    const medInput = document.getElementById('medicineLiveInput');
    const medBox = document.getElementById('med_suggestions_box');

    if (medInput && medBox) {
        let medDebounceTimer = null;

        document.querySelectorAll('input[name="search_mode"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (medInput && medInput.value.trim().length > 0) {
                    medInput.dispatchEvent(new Event('input'));
                }
            });
        });

        window.runPartDMedSearch = function() {
            const panel = document.getElementById('partDDiagnosticPanel');
            if (!panel) return;
            panel.classList.remove('d-none');
            panel.textContent = 'Calling /billing/live-medicine-search?q=augmentin ...';

            fetch('{{ route('billing.live-medicine-search', [], false) }}?q=augmentin', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(r => r.json())
                .then(data => { panel.textContent = JSON.stringify(data, null, 2); })
                .catch(err => { panel.textContent = 'Error: ' + err.message; });
        };

        window.runPartDCustSearch = function() {
            const panel = document.getElementById('partDDiagnosticPanel');
            if (!panel) return;
            panel.classList.remove('d-none');
            panel.textContent = 'Calling /billing/live-customer-search?q=jonty ...';

            fetch('{{ route('billing.live-customer-search', [], false) }}?q=jonty', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(r => r.json())
                .then(data => { panel.textContent = JSON.stringify(data, null, 2); })
                .catch(err => { panel.textContent = 'Error: ' + err.message; });
        };

        medInput.addEventListener('input', function() {
            clearTimeout(medDebounceTimer);
            const query = this.value.trim();
            const mode = document.querySelector('input[name="search_mode"]:checked')?.value || 'brand';

            if (query.length < 1) {
                medBox.classList.add('d-none');
                medBox.innerHTML = '';
                currentSearchResults = [];
                currentFocusIndex = -1;
                return;
            }

            medBox.innerHTML = `
                <div class="p-3 text-center text-muted font-monospace extra-small">
                    <div class="spinner-border spinner-border-sm text-success me-1" role="status"></div>
                    Searching medicines for "<strong class="text-dark">${query}</strong>"...
                </div>
            `;
            medBox.classList.remove('d-none');

            medDebounceTimer = setTimeout(() => {
                fetch(`{{ route('billing.live-medicine-search', [], false) }}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => {
                        if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                        return res.json();
                    })
                    .then(resData => {
                        const data = (resData && resData.success && Array.isArray(resData.results)) ? resData.results : (Array.isArray(resData) ? resData : []);
                        currentSearchResults = data;
                        currentFocusIndex = -1;
                        medBox.innerHTML = '';

                        if (!data || data.length === 0) {
                            medBox.innerHTML = `
                                <div class="p-3 text-center text-muted fw-semibold font-monospace extra-small">
                                    <i class="bi bi-search text-warning me-1"></i> No matching medicine found for "<strong class="text-dark">${query}</strong>".
                                </div>
                            `;
                        } else {
                            data.forEach((item, idx) => {
                                const div = document.createElement('div');
                                div.className = 'list-group-item list-group-item-action py-2 text-start border-bottom med-search-item cursor-pointer';
                                div.dataset.index = idx;
                                
                                const pName = item.name || item.product_name;

                                div.innerHTML = `
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="badge bg-secondary-subtle text-secondary border font-monospace extra-small me-1">${item.product_code || 'DAV-PRD'}</span>
                                            <strong class="text-dark fs-6 me-2">${pName}</strong>
                                            <div class="small text-muted mt-0.5">
                                                <span>Composition: <strong>${item.composition || 'Generic Salt'}</strong></span> &bull; 
                                                <span>Pack: <strong>${item.pack_size || '10'}</strong></span>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-success px-2 py-1 fw-bold extra-small" style="background-color: #16833B;">Select</button>
                                        </div>
                                    </div>
                                `;
                                
                                div.addEventListener('mousedown', function(e) {
                                    e.preventDefault();
                                });

                                div.addEventListener('click', function(e) {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    processProductSelection(item);
                                });
                                
                                medBox.appendChild(div);
                            });
                        }
                        medBox.classList.remove('d-none');
                    })
                    .catch(err => {
                        console.error('Medicine search error:', err);
                        medBox.innerHTML = `
                            <div class="p-3 text-center text-danger font-monospace extra-small">
                                <i class="bi bi-exclamation-triangle me-1"></i> Error loading medicine search results.
                            </div>
                        `;
                    });
            }, 150);
        });

        medInput.addEventListener('keydown', function(e) {
            const openRowIdx = posCart.findIndex(i => i.is_batch_open);

            if (openRowIdx >= 0) {
                const item = posCart[openRowIdx];
                const validCount = item.valid_batches ? item.valid_batches.length : 0;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (validCount > 0) {
                        item.highlight_batch_index = ((item.highlight_batch_index || 0) + 1) % validCount;
                        renderPosGrid();
                    }
                    return;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (validCount > 0) {
                        item.highlight_batch_index = ((item.highlight_batch_index || 0) - 1 + validCount) % validCount;
                        renderPosGrid();
                    }
                    return;
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (validCount > 0) {
                        selectRowBatch(openRowIdx, item.highlight_batch_index || 0);
                    }
                    return;
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    if (!item.is_confirmed) {
                        posCart.splice(openRowIdx, 1);
                    } else {
                        item.is_batch_open = false;
                    }
                    renderPosGrid();
                    medInput.focus();
                    return;
                }
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();

                const query = this.value.trim();

                if (query.length > 0 && currentSearchResults.length > 0 && medBox && !medBox.classList.contains('d-none')) {
                    if (currentFocusIndex >= 0 && currentFocusIndex < currentSearchResults.length) {
                        processProductSelection(currentSearchResults[currentFocusIndex]);
                    } else {
                        processProductSelection(currentSearchResults[0]);
                    }
                    return;
                }
                return;
            }

            const items = medBox.querySelectorAll('.med-search-item');
            if (items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentFocusIndex++;
                if (currentFocusIndex >= items.length) currentFocusIndex = 0;
                setActiveSearchItem(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentFocusIndex--;
                if (currentFocusIndex < 0) currentFocusIndex = items.length - 1;
                setActiveSearchItem(items);
            } else if (e.key === 'Escape') {
                medBox.classList.add('d-none');
            }
        });

        function setActiveSearchItem(items) {
            items.forEach(el => el.classList.remove('active-item', 'bg-light'));
            if (currentFocusIndex >= 0 && items[currentFocusIndex]) {
                items[currentFocusIndex].classList.add('active-item', 'bg-light');
                items[currentFocusIndex].scrollIntoView({ block: 'nearest' });
            }
        }
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.pos-row-batch-cell')) {
            let changed = false;
            posCart.forEach(i => {
                if (i.is_batch_open) {
                    i.is_batch_open = false;
                    changed = true;
                }
            });
            if (changed) renderPosGrid();
        }
    });

    renderPosGrid();
});
</script>
@endsection
