@extends('layouts.app')

@section('title', 'Sale Invoice POS - DAVAHOME Pharmacy')

@push('styles')
<style>
/* SINGLE-SCREEN POS VIEWPORT LAYOUT FIT UNDER MAIN NAVIGATION */
html, body {
    overflow-x: hidden !important;
    margin: 0 !important;
    padding: 0 !important;
    background-color: #f5f7f6 !important;
}

.dh-workspace.sale-invoice-workspace {
    padding: 0 !important;
    margin: 0 !important;
    min-height: 100vh !important;
    height: 100vh !important;
    max-height: 100vh !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
    width: 100vw !important;
    max-width: 100vw !important;
}

.dh-pos-container {
    flex: 1 1 0px !important;
    min-height: 0 !important;
    height: 100% !important;
    max-height: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    overflow: hidden !important;
    background-color: #f5f7f6;
    padding: 4px 0 0 0 !important;
    margin: 0 !important;
    box-sizing: border-box;
    width: 100% !important;
}

.dh-pos-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 4px 8px;
    margin: 0 8px 4px 8px !important;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.dh-pos-label {
    font-family: 'JetBrains Mono', monospace;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: #475569;
    margin-bottom: 2px;
    display: block;
}

.dh-pos-input {
    font-family: 'JetBrains Mono', monospace;
    font-size: 12px;
    font-weight: 600;
    color: #0f172a;
    border: 1px solid #94a3b8;
    border-radius: 4px;
    padding: 2px 6px;
    height: 26px;
    width: 100%;
}

.dh-pos-input:focus {
    border-color: #16833B !important;
    box-shadow: 0 0 0 2px rgba(22, 131, 59, 0.25) !important;
    outline: none;
}

/* SEARCH WRAPPERS AND ANCHORED CONTAINER STYLES */
.sale-product-search-wrapper {
    position: relative !important;
    overflow: visible !important;
    z-index: 1000 !important;
}

/* HIGH-VISIBILITY AUTOCOMPLETE DROPDOWN OVERLAYS */
#saleProductSuggestions {
    position: absolute !important;
    top: calc(100% + 3px) !important;
    left: 0 !important;
    width: 100% !important;
    max-height: 300px;
    overflow-y: auto;
    background: #ffffff !important;
    border: 1px solid #16833B !important;
    border-radius: 6px !important;
    box-shadow: 0 8px 20px rgba(0,0,0,0.16) !important;
    z-index: 999999 !important;
    display: none;
}

#saleCustomerSuggestions, #saleMobileSuggestions, #saleDoctorSuggestions {
    position: absolute !important;
    top: calc(100% + 3px) !important;
    left: 0 !important;
    width: 100% !important;
    background: #ffffff !important;
    border: 1px solid #16833B !important;
    border-radius: 6px !important;
    box-shadow: 0 6px 18px rgba(0,0,0,0.16) !important;
    z-index: 999999 !important;
    max-height: 220px;
    overflow-y: auto;
    display: none;
}

/* MEDICINE SUGGESTION CARD UNIFIED CLASS STRUCTURE */
.medicine-suggestion-card {
    display: block;
    padding: 8px 12px;
    background: #ffffff;
    color: #111827;
    border-bottom: 1px solid #E5E7EB;
    cursor: pointer;
    transition: background 0.1s ease;
}

.medicine-suggestion-card:hover, .medicine-suggestion-card.highlighted {
    background: #16833B !important;
    color: #ffffff !important;
    border-left: 4px solid #F4B400 !important;
}

.medicine-suggestion-card:hover .medicine-suggestion-name, .medicine-suggestion-card.highlighted .medicine-suggestion-name {
    color: #ffffff !important;
}

.medicine-suggestion-card:hover .medicine-suggestion-meta, .medicine-suggestion-card.highlighted .medicine-suggestion-meta {
    color: #f1f5f9 !important;
}

.medicine-suggestion-name {
    font-size: 14px;
    font-weight: 700;
    color: #111827;
    line-height: 1.2;
}

.medicine-suggestion-meta {
    font-size: 12px;
    font-weight: 400;
    color: #4B5563;
    margin-top: 2px;
}

.dh-suggest-item {
    display: block;
    padding: 6px 10px;
    background: #ffffff;
    color: #111827;
    border-bottom: 1px solid #e5e7eb;
    cursor: pointer;
    transition: background 0.1s ease;
    min-height: 40px;
}

.dh-suggest-item:hover, .dh-suggest-item.highlighted {
    background: #16833B !important;
    color: #ffffff !important;
    border-left: 4px solid #F4B400 !important;
}

.dh-suggest-item:hover .dh-suggest-title, .dh-suggest-item.highlighted .dh-suggest-title {
    color: #ffffff !important;
}

.dh-suggest-item:hover .dh-suggest-sub, .dh-suggest-item.highlighted .dh-suggest-sub {
    color: #f1f5f9 !important;
}

.dh-suggest-title {
    font-weight: 700;
    font-size: 14px;
    color: #0f172a;
    line-height: 1.2;
}

.dh-suggest-sub {
    font-size: 12px;
    color: #475569;
    margin-top: 2px;
}

/* MODAL POPUPS */
.dh-modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.6);
    z-index: 99999999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.dh-modal-dialog {
    background: #ffffff;
    border: 2px solid #16833B;
    border-radius: 8px;
    width: 680px;
    max-width: 95vw;
    box-shadow: 0 20px 40px rgba(0,0,0,0.35);
    overflow: hidden;
}

.dh-modal-header {
    background: #16833B;
    color: #ffffff;
    padding: 8px 14px;
    font-weight: 700;
    font-size: 13px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dh-batch-row {
    cursor: pointer;
    transition: background 0.15s ease;
}

.dh-batch-row:hover, .dh-batch-row.highlighted {
    background-color: #e8f5e9 !important;
    border-left: 4px solid #16833B !important;
    font-weight: 700;
}

.dh-table-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    flex: 1 1 0px !important;
    min-height: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
    margin: 0 8px 0 8px !important;
    position: relative;
    z-index: 1;
}

/* DEDICATED DAVAHOME BRAND WATERMARK LAYER CENTERED IN OPEN WHITE BILLING AREA */
.sale-invoice-watermark-layer {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none !important;
    z-index: 1;
    user-select: none;
}

.sale-invoice-watermark-layer img {
    width: min(28vw, 320px) !important;
    max-width: 320px !important;
    height: auto !important;
    opacity: 0.14 !important;
    filter: none !important;
    pointer-events: none !important;
    user-select: none !important;
}

.dh-table-scroll-area {
    flex: 1 1 0px !important;
    overflow-y: auto !important;
    min-height: 0 !important;
    position: relative;
    z-index: 2;
}

.dh-settlement-bar {
    background: #0f172a;
    color: #ffffff;
    border-radius: 0 !important;
    padding: 4px 16px !important;
    flex: 0 0 auto !important;
    margin-top: auto !important;
    margin-bottom: 0 !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
    height: 58px !important;
    min-height: 56px !important;
    max-height: 64px !important;
    display: flex !important;
    align-items: center !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
    position: relative !important;
    z-index: 100 !important;
}

.dh-settlement-grid {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    width: 100% !important;
    height: 100% !important;
    padding: 0 18px !important;
    box-sizing: border-box !important;
    font-family: 'JetBrains Mono', monospace !important;
    white-space: nowrap !important;
}

.dh-btn-gold {
    background-color: #F4B400 !important;
    border-color: #E6A100 !important;
    color: #0f172a !important;
    font-weight: 800 !important;
}

.dh-btn-gold:hover {
    background-color: #e6a100 !important;
    color: #000000 !important;
}

/* PROFESSIONAL FOOTER BUTTON HOVER / ACTIVE / FOCUS VISUAL EFFECTS */
#btnHoldBill, #btnSaveBill, #btnSavePrint, #btnCompletePayment {
    transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease, background-color 0.18s ease, border-color 0.18s ease !important;
    cursor: pointer;
}

#btnHoldBill i, #btnSaveBill i, #btnSavePrint i, #btnCompletePayment i {
    transition: transform 0.18s ease !important;
    display: inline-block;
}

/* 1. HOLD BILL HOVER & ACTIVE */
#btnHoldBill:hover:not(:disabled) {
    transform: translateY(-1px) !important;
    filter: brightness(1.15) !important;
    box-shadow: 0 4px 12px rgba(244, 180, 0, 0.3) !important;
}
#btnHoldBill:active:not(:disabled) {
    transform: translateY(0) !important;
    filter: brightness(1.0) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2) !important;
}

/* 2. SAVE BILL HOVER & ACTIVE */
#btnSaveBill:hover:not(:disabled) {
    transform: translateY(-1px) !important;
    filter: brightness(1.15) !important;
    box-shadow: 0 4px 12px rgba(22, 131, 59, 0.4) !important;
}
#btnSaveBill:active:not(:disabled) {
    transform: translateY(0) !important;
    filter: brightness(1.0) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2) !important;
}

/* 3. SAVE & PRINT HOVER & ACTIVE */
#btnSavePrint:hover:not(:disabled) {
    transform: translateY(-1px) !important;
    filter: brightness(1.15) !important;
    box-shadow: 0 4px 12px rgba(22, 131, 59, 0.4) !important;
}
#btnSavePrint:active:not(:disabled) {
    transform: translateY(0) !important;
    filter: brightness(1.0) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2) !important;
}

/* 4. COMPLETE PAYMENT HOVER & ACTIVE */
#btnCompletePayment:hover:not(:disabled) {
    transform: translateY(-2px) !important;
    filter: brightness(1.1) !important;
    box-shadow: 0 6px 18px rgba(244, 180, 0, 0.45) !important;
}
#btnCompletePayment:active:not(:disabled) {
    transform: translateY(0) !important;
    filter: brightness(1.0) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25) !important;
}

/* SUBTLE ICON TRANSLATE ON HOVER */
#btnHoldBill:hover:not(:disabled) i,
#btnSaveBill:hover:not(:disabled) i,
#btnSavePrint:hover:not(:disabled) i,
#btnCompletePayment:hover:not(:disabled) i {
    transform: translateX(1px) !important;
}

/* KEYBOARD FOCUS-VISIBLE STATE */
#btnHoldBill:focus-visible,
#btnSaveBill:focus-visible,
#btnSavePrint:focus-visible,
#btnCompletePayment:focus-visible {
    outline: 2px solid rgba(255, 255, 255, 0.85) !important;
    outline-offset: 2px !important;
}

/* DISABLED BUTTON STATE */
#btnHoldBill:disabled,
#btnSaveBill:disabled,
#btnSavePrint:disabled,
#btnCompletePayment:disabled,
#btnHoldBill.disabled,
#btnSaveBill.disabled,
#btnSavePrint.disabled,
#btnCompletePayment.disabled {
    cursor: not-allowed !important;
    opacity: 0.55 !important;
    transform: none !important;
    box-shadow: none !important;
    filter: none !important;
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
<div class="dh-pos-container">

    <!-- 1. COMPACT TOP HEADER SECTION (COMPACT ROWS) -->
    <div class="dh-pos-card" style="z-index: 500000; position: relative; overflow: visible;">

        <!-- COMPACT BREADCRUMB NAVIGATION ROW (Sales > New) -->
        <div class="d-flex align-items-center justify-content-between mb-1 pb-1 border-bottom">
            <div class="d-flex align-items-center gap-1.5 font-monospace" style="font-size: 13px;">
                <a href="{{ route('billing.history') }}" id="dhNavSalesLink" onclick="handleSalesNavClick(event)" class="fw-bold text-success text-decoration-none" style="color: #16833B !important; cursor: pointer;">
                    <i class="bi bi-receipt-cutoff me-1"></i>Sales
                </a>
                <span class="text-muted mx-1">&gt;</span>
                <span class="fw-bold text-dark" style="cursor: default;">New</span>
            </div>
        </div>

        <!-- ROW 1: INVOICE NO (18%), DATE & TIME (22%), DOCTOR NAME (30%), DOCTOR REG NO (30%) -->
        <div class="d-flex align-items-center gap-2 mb-1.5" style="position: relative; z-index: 100000; overflow: visible;">
            <div style="width: 18%;">
                <label class="dh-pos-label">Invoice No.</label>
                <input type="text" id="saleInvoiceNumberInput" class="dh-pos-input bg-light fw-bold text-success" value="{{ $invoiceNumber }}" readonly>
            </div>

            <div style="width: 22%;">
                <label class="dh-pos-label">Date & Time</label>
                <input type="text" id="saleDateTimeInput" class="dh-pos-input bg-light" value="{{ $currentDateTime }}" readonly>
            </div>

            <div style="width: 30%; position: relative; overflow: visible; z-index: 100005;">
                <label class="dh-pos-label"><i class="bi bi-heart-pulse-fill text-danger me-1"></i> Doctor Name *</label>
                <input type="text" id="doctorName" class="dh-pos-input border-success" value="" placeholder="Doctor Name..." autocomplete="off">
                <div id="doctorNameError" class="invalid-feedback text-danger font-monospace fw-bold" style="display: none; font-size: 10px; margin-top: 2px;">Doctor name is required.</div>
                <!-- ANCHORED DIRECTLY UNDER DOCTOR NAME INPUT -->
                <div id="saleDoctorSuggestions"></div>
            </div>

            <div style="width: 30%;">
                <label class="dh-pos-label"><i class="bi bi-journal-medical text-primary me-1"></i> Doctor Reg. No.</label>
                <input type="text" id="doctorRegNo" class="dh-pos-input" value="" placeholder="Reg No. (e.g. RMC-9874)..." autocomplete="off">
            </div>
        </div>

        <!-- ROW 2: PATIENT NAME, MOBILE NUMBER, HISTORY BUTTON, REMINDER CONTAINER -->
        <div class="row g-2 align-items-end" style="position: relative; z-index: 50000; overflow: visible;">
            <div class="col-md-4" style="position: relative; overflow: visible; z-index: 2000;">
                <label class="dh-pos-label"><i class="bi bi-person-fill text-success me-1"></i> Patient / Customer Name *</label>
                <input type="text" id="saleCustomerName" class="dh-pos-input border-success" value="" placeholder="Enter Patient / Customer Name..." autocomplete="off">
                <div id="customerNameError" class="invalid-feedback text-danger font-monospace fw-bold" style="display: none; font-size: 10px; margin-top: 2px;">Customer name is required.</div>
                <!-- ANCHORED DIRECTLY UNDER CUSTOMER NAME INPUT -->
                <div id="saleCustomerSuggestions"></div>
            </div>

            <div class="col-md-3" style="position: relative; overflow: visible; z-index: 2000;">
                <label class="dh-pos-label"><i class="bi bi-telephone-fill text-success me-1"></i> Mobile Number *</label>
                <input type="text" id="saleCustomerMobile" class="dh-pos-input border-success" value="" placeholder="Enter Mobile Number..." autocomplete="off">
                <div id="customerMobileError" class="invalid-feedback text-danger font-monospace fw-bold" style="display: none; font-size: 10px; margin-top: 2px;">Mobile number is required.</div>
                <!-- ANCHORED DIRECTLY UNDER MOBILE INPUT -->
                <div id="saleMobileSuggestions"></div>
            </div>

            <div class="col-md-2" style="position: relative; z-index: 2500;">
                <button type="button" id="btnCustomerHistory" class="btn btn-success btn-sm w-100 fw-bold font-monospace d-flex align-items-center justify-content-center gap-1" style="height: 26px; background-color: #16833B; font-size: 11px;" onclick="toggleCustomerHistory()">
                    <i class="bi bi-clock-history"></i> HISTORY
                </button>
                
                <!-- CUSTOMER PURCHASE HISTORY OVERLAY DROPDOWN -->
                <div id="customerHistoryDropdown" class="shadow-lg border border-success rounded-3 bg-white" style="display: none; position: absolute; top: calc(100% + 4px); right: 0; width: 480px; max-height: 300px; overflow-y: auto; z-index: 999999;"></div>
            </div>

            <!-- COMPACT REMINDER CONTAINER -->
            <div class="col-md-3" style="position: relative; z-index: 2000;">
                <div class="border rounded-2 p-1 bg-white d-flex align-items-center justify-content-between shadow-xs" style="height: 26px; border-color: #cbd5e1 !important; font-size: 11px;">
                    <div class="d-flex align-items-center gap-1">
                        <i class="bi bi-bell-fill text-warning" style="font-size: 11px;"></i>
                        <span class="fw-bold text-dark font-monospace" style="font-size: 10px;">REMINDER</span>
                    </div>

                    <div class="d-flex align-items-center gap-1">
                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center" title="Toggle Follow-Up Reminder">
                            <input class="form-check-input ms-0 cursor-pointer" type="checkbox" id="chkSetReminder" onchange="toggleReminderState()" style="width: 24px; height: 13px;">
                        </div>
                        <span id="lblReminderToggle" class="fw-bold font-monospace text-secondary extra-small" style="font-size: 10px;">OFF</span>
                    </div>

                    <div id="reminderDaysBox" class="d-flex align-items-center gap-1" style="opacity: 0.4;">
                        <input type="number" id="txtReminderDays" class="dh-pos-input text-center font-monospace fw-bold p-0 border-secondary" style="width: 36px; height: 20px; font-size: 11px;" value="" placeholder="Days" min="1" max="365" oninput="onReminderDaysManualChange()">
                        <span class="text-muted font-monospace" style="font-size: 10px;">D</span>
                        <span class="border-start ps-1 text-muted font-monospace" style="font-size: 10px;">DUE: <strong id="lblReminderDueDate" class="text-secondary">--/--/----</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: CLEAN SEARCH STRIP WITH SMART SEARCH & ADVANCED MODES -->
    <div class="dh-pos-card" style="z-index: 10000; position: relative; overflow: visible;">
        <div class="d-flex align-items-center mb-1 font-monospace extra-small fw-bold">
            <div class="d-flex align-items-center gap-3">
                <label class="cursor-pointer text-success fw-bold"><input type="radio" name="search_mode" value="smart" checked> <i class="bi bi-magic me-1"></i>Smart Search</label>
                <label class="cursor-pointer"><input type="radio" name="search_mode" value="product"> Product Name</label>
                <label class="cursor-pointer"><input type="radio" name="search_mode" value="generic"> Generic / Salt</label>
                <label class="cursor-pointer"><input type="radio" name="search_mode" value="code"> Product Code</label>
                <label class="cursor-pointer"><input type="radio" name="search_mode" value="barcode"> Barcode</label>
                <label class="cursor-pointer"><input type="radio" name="search_mode" value="batch"> Batch No.</label>
            </div>
        </div>

        <!-- CLEAN FULL-WIDTH PRODUCT SEARCH INPUT -->
        <div class="sale-product-search-wrapper w-100">
            <input type="text" id="saleProductSearch" class="dh-pos-input fs-6 border-success shadow-sm" value="" placeholder="🔍 Type product name / salt / barcode / code (e.g. dolo or amoxi)..." autocomplete="off" style="height: 28px;">

            <!-- OVERLAY DROPDOWN FOR MEDICINE SUGGESTIONS -->
            <div id="saleProductSuggestions"></div>
        </div>

        <!-- HIDDEN CONTROLS CONTAINER (MAINTAINS JS DOM INTEGRITY) -->
        <div style="display: none !important;">
            <select id="saleBatchSelect"><option value="">Select Batch...</option></select>
            <input type="hidden" id="selectedRate" value="0.00">
            <input type="hidden" id="selectedStock" value="0">
            <input type="number" id="saleQuantity" value="1">
            <button type="button" id="addToCartBtn" onclick="addCurrentProductToCart()"></button>
            <div id="saleStockSummary"></div>
        </div>
    </div>

    <!-- 4. SALES INVOICE DETAIL GRID TABLE -->
    <div class="dh-table-card position-relative overflow-hidden" style="background: #ffffff !important;">
        <!-- DEDICATED DAVAHOME BRAND WATERMARK LAYER (CENTERED IN OPEN WHITE BILLING AREA) -->
        <div id="saleInvoiceWatermark" class="sale-invoice-watermark-layer">
            <x-app-logo variant="dashboard" style="width: min(28vw, 320px); max-width: 320px; height: auto; opacity: 0.14; filter: none; background: transparent; border: none;" />
        </div>

        <div class="dh-table-scroll-area" style="background: transparent !important;">
            <table class="table table-sm table-hover align-middle mb-0 font-monospace extra-small" id="saleItemsTable" style="background: transparent !important;">
                <thead class="text-white sticky-top" style="background-color: #16833B; z-index: 10;">
                    <tr>
                        <th style="width: 35px;" class="text-center">#</th>
                        <th style="width: 45px;" class="text-center"><i class="bi bi-trash"></i></th>
                        <th style="width: 105px;">PRODUCT CODE</th>
                        <th>PRODUCT NAME</th>
                        <th>GENERIC / COMPOSITION</th>
                        <th style="width: 100px;">PACK</th>
                        <th style="width: 95px;">BATCH NO.</th>
                        <th style="width: 75px;">LOCATION</th>
                        <th style="width: 80px;">EXP DATE</th>
                        <th style="width: 80px;" class="text-end">MRP</th>
                        <th style="width: 85px;" class="text-center">QTY (UNITS)</th>
                        <th style="width: 65px;" class="text-end">DISC %</th>
                        <th style="width: 85px;" class="text-end">D.PRICE</th>
                        <th style="width: 65px;" class="text-end">GST %</th>
                        <th style="width: 100px;" class="text-end">AMOUNT</th>
                    </tr>
                </thead>
                <tbody id="saleItemsTbody" class="small" style="background: transparent !important;">
                    <tr id="emptyCartRow" style="background: transparent !important; border: none !important;">
                        <td colspan="15" class="text-center py-5 text-muted border-0" style="background: transparent !important; background-color: transparent !important;">
                            <span class="fw-bold d-block text-dark opacity-75" style="font-size: 13px;">No medicines added to sale bill.</span>
                            <span class="extra-small text-muted">Type in product search bar above to start billing.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. FIXED BOTTOM SETTLEMENT AREA (STRUCTURED 5-COLUMN NON-OVERLAPPING CSS GRID LAYOUT) -->
    <div class="dh-settlement-bar">
        <div class="dh-settlement-grid">
            
            <!-- GROUP 1: COUNTS (TOTAL ITEMS | TOTAL QTY) -->
            <div class="dh-footer-group dh-group-counts d-flex align-items-center" style="gap: 14px;">
                <div>
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">TOTAL ITEMS</span>
                    <span id="footerItemCount" class="fw-bold text-white" style="font-size: 15px; line-height: 1.1;">0</span>
                </div>
                <div class="border-start border-secondary ps-3 ms-1">
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">TOTAL QTY</span>
                    <span id="footerTotalQty" class="fw-bold text-white" style="font-size: 15px; line-height: 1.1;">0</span>
                </div>
            </div>

            <!-- GROUP SEPARATOR -->
            <div class="border-start border-secondary h-50 mx-1" style="opacity: 0.35;"></div>

            <!-- GROUP 2: ACTION BUTTONS (HOLD BILL | SAVE BILL | SAVE & PRINT) -->
            <div class="dh-footer-group dh-group-actions d-flex align-items-center" style="gap: 12px;">
                <button type="button" id="btnHoldBill" class="btn btn-outline-warning btn-sm text-warning fw-bold px-3 py-1" style="white-space: nowrap; flex-shrink: 0; margin: 0; font-size: 12px;" onclick="saveBill('Hold')">
                    <i class="bi bi-pause-circle me-1"></i> HOLD BILL
                </button>
                <button type="button" id="btnSaveBill" class="btn btn-success btn-sm text-white fw-bold px-3 py-1" style="background-color: #16833B !important; border-color: #16833B !important; white-space: nowrap; flex-shrink: 0; margin: 0; font-size: 12px;" onclick="saveBill('Completed', false)">
                    <i class="bi bi-floppy me-1"></i> SAVE BILL
                </button>
                <button type="button" id="btnSavePrint" class="btn btn-success btn-sm fw-bold px-3 py-1" style="background-color: #16833B !important; border-color: #16833B !important; white-space: nowrap; flex-shrink: 0; margin: 0; font-size: 12px;" onclick="saveBill('Completed', true)">
                    <i class="bi bi-printer me-1"></i> SAVE & PRINT
                </button>
            </div>

            <!-- GROUP SEPARATOR -->
            <div class="border-start border-secondary h-50 mx-1" style="opacity: 0.35;"></div>

            <!-- GROUP 3: PAYMENT MODE & TOTAL MRP & SET DISC % -->
            <div class="dh-footer-group dh-group-payment d-flex align-items-center" style="gap: 14px;">
                <!-- PAYMENT MODE -->
                <div class="dh-grid-section dh-section-payment-mode d-flex align-items-center" style="gap: 6px;">
                    <div>
                        <label class="text-light opacity-75 d-block mb-0.5" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">PAYMENT MODE</label>
                        <select id="paymentMode" class="dh-pos-input border-warning bg-dark text-warning fw-bold py-0" style="height: 26px; font-size: 11px; min-width: 145px; width: 145px;" onchange="handlePaymentModeSelectChange()">
                            <option value="cash" selected>Cash</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="debit_card">Debit Card</option>
                            <option value="upi">UPI</option>
                            <option value="multiple">Multiple</option>
                        </select>
                    </div>
                    <!-- MULTIPLE PAYMENT LIVE SUMMARY INDICATOR -->
                    <div id="splitSummaryIndicator" class="text-start" style="display: none; max-width: 100px;">
                        <div class="extra-small text-warning fw-bold lh-1 text-truncate" id="splitBreakupText" style="font-size: 9px;">Cash ₹0 | UPI ₹0</div>
                        <div class="extra-small text-light opacity-75 text-truncate" id="splitPaidBalanceText" style="font-size: 8px;">Paid: ₹0 | Bal: ₹0</div>
                    </div>
                </div>

                <!-- TOTAL MRP -->
                <div class="border-start border-secondary ps-3">
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">TOTAL MRP</span>
                    <span id="footerTotalMrp" class="fw-bold text-light" style="font-size: 13px; line-height: 1.1;">₹ 0.00</span>
                </div>

                <!-- READ-ONLY DISCOUNT ON MRP DISPLAY INDICATOR -->
                <div class="border-start border-secondary ps-3 text-start">
                    <span class="text-warning opacity-90 d-block fw-bold" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">DISCOUNT ON MRP</span>
                    <div class="d-flex align-items-center gap-1">
                        <span id="footerMrpDiscountPercent" class="fw-bold text-warning" style="font-size: 13px; line-height: 1.1;">0.00%</span>
                        <input type="hidden" id="billDiscountPercent" value="0">
                    </div>
                </div>
            </div>

            <!-- GROUP SEPARATOR -->
            <div class="border-start border-secondary h-50 mx-1" style="opacity: 0.35;"></div>

            <!-- GROUP 4: DISCOUNT & ROUND-OFF TOTALS -->
            <div class="dh-footer-group dh-group-totals d-flex align-items-center" style="gap: 14px;">
                <div>
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">TOTAL DISC</span>
                    <span id="footerTotalDiscount" class="fw-bold text-success" style="font-size: 12px; line-height: 1.1;">₹ 0.00</span>
                </div>
                
                <div class="border-start border-secondary ps-3">
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">ROUND-OFF</span>
                    <span id="footerAdjustment" class="fw-bold text-warning" style="font-size: 12px; line-height: 1.1;">₹ 0.00</span>
                </div>
            </div>

            <!-- GROUP SEPARATOR -->
            <div class="border-start border-secondary h-50 mx-1" style="opacity: 0.35;"></div>

            <!-- GROUP 5: FINAL SETTLEMENT (NET PAYABLE & COMPLETE PAYMENT) -->
            <div class="dh-footer-group dh-group-final d-flex align-items-center ms-auto" style="gap: 20px;">
                <div class="text-end">
                    <span class="text-light opacity-75 d-block" style="font-size: 10px; line-height: 1.1; text-transform: uppercase;">NET PAYABLE</span>
                    <span id="footerNetPayable" class="fw-bold" style="color: #F4B400; font-size: 20px; line-height: 1.1;">₹ 0.00</span>
                </div>

                <button type="button" id="btnCompletePayment" class="btn btn-warning fw-bold px-3.5 shadow dh-btn-gold text-nowrap" style="font-size: 13px; height: 38px; min-width: 190px; white-space: nowrap; flex-shrink: 0;" onclick="saveBill('Completed', false)">
                    <i class="bi bi-check-circle-fill me-1.5"></i> COMPLETE PAYMENT
                </button>
            </div>

        </div>
    </div>

</div>

<!-- REUSABLE DAVAHOME TOAST NOTIFICATION COMPONENT -->
<div id="davahomeToast" role="status"></div>

<!-- BATCH SELECTOR MODAL OVERLAY -->
<div id="dhBatchModalBackdrop" class="dh-modal-backdrop" style="display: none;">

<!-- UNSAVED SALE CONFIRMATION MODAL OVERLAY -->
<div id="unsavedSaleModal" class="dh-modal-backdrop" style="display: none; z-index: 99999999;">
    <div class="dh-modal-dialog" style="max-width: 440px;">
        <div class="dh-modal-header bg-danger text-white">
            <span><i class="bi bi-exclamation-triangle-fill me-2"></i> UNSAVED BILL</span>
            <button type="button" class="btn-close btn-close-white" onclick="closeUnsavedSaleModal()"></button>
        </div>
        <div class="p-3 text-dark font-monospace" style="font-size: 13px;">
            <p class="mb-2 fw-bold text-danger fs-6">This bill has unsaved information.</p>
            <p class="mb-0 text-muted">Leave this page without saving?</p>
        </div>
        <div class="p-3 bg-light d-flex justify-content-end gap-2 border-top">
            <button type="button" class="btn btn-secondary btn-sm fw-bold px-3" onclick="closeUnsavedSaleModal()">CANCEL</button>
            <button type="button" class="btn btn-danger btn-sm fw-bold px-3" onclick="confirmLeaveUnsavedSale()">LEAVE</button>
        </div>
    </div>
</div>
    <div class="dh-modal-dialog">
        <div class="dh-modal-header">
            <span><i class="bi bi-boxes me-1"></i> SELECT BATCH FOR: <strong id="modalProdName" class="text-warning">MEDICINE</strong></span>
            <button type="button" class="btn-close btn-close-white" onclick="closeBatchModal()"></button>
        </div>
        <div class="p-2 bg-white">
            <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                <table class="table table-sm table-bordered table-hover font-monospace extra-small align-middle mb-0">
                    <thead class="bg-light fw-bold text-uppercase">
                        <tr>
                            <th>BATCH NO.</th>
                            <th>EXPIRY</th>
                            <th class="text-center">STOCK QTY</th>
                        </tr>
                    </thead>
                    <tbody id="modalBatchTbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- CLEAN QUANTITY MODAL OVERLAY -->
<div id="dhQuantityModalBackdrop" class="dh-modal-backdrop" style="display: none;">
    <div class="dh-modal-dialog" style="width: 440px;">
        <div class="dh-modal-header">
            <span><i class="bi bi-calculator me-1"></i> ENTER QUANTITY FOR: <strong id="qtyModalProdName" class="text-warning">MEDICINE</strong></span>
            <button type="button" class="btn-close btn-close-white" onclick="closeQuantityModal()"></button>
        </div>
        <div class="p-3 bg-white">
            <div class="mb-2 font-monospace extra-small text-dark">
                <strong>Batch:</strong> <span id="qtyModalBatchNo" class="text-success fw-bold"></span> | 
                <strong>Pack:</strong> <span id="qtyModalPackSize" class="fw-bold text-primary"></span> | 
                <strong>Unit Rate:</strong> <span id="qtyModalRate" class="fw-bold"></span>
            </div>
            <div class="mb-2 font-monospace extra-small text-dark border-top border-bottom py-1 my-2">
                <i class="bi bi-box-seam text-success me-1"></i> <strong>AVAILABLE STOCK:</strong> <span id="qtyModalStockSummary" class="text-success fw-bold"></span>
            </div>
            <div class="mb-3">
                <label id="qtyModalLabel" class="dh-pos-label">QTY (UNITS) *</label>
                <input type="number" id="modalQuantityInput" class="dh-pos-input fs-4 fw-bold text-center border-success" value="10" min="1" oninput="updateQtyModalHelperText()">
                <div id="qtyModalStripHelper" class="text-center font-monospace extra-small text-success mt-1 fw-bold"></div>
            </div>
            <button type="button" class="btn btn-success w-100 fw-bold font-monospace" onclick="submitQuantityModal()">
                + ADD TO BILL
            </button>
        </div>
    </div>
</div>

<!-- MULTIPLE PAYMENT BREAKDOWN MODAL OVERLAY -->
<div id="dhSplitPaymentModalBackdrop" class="dh-modal-backdrop" style="display: none;">
    <div class="dh-modal-dialog" style="width: 520px;">
        <div class="dh-modal-header bg-success">
            <span><i class="bi bi-wallet2 me-1"></i> MULTIPLE PAYMENT BREAKDOWN</span>
            <button type="button" class="btn-close btn-close-white" onclick="closeSplitPaymentModal()"></button>
        </div>
        <div class="p-3 bg-white">
            <table class="table table-sm table-bordered align-middle font-monospace extra-small mb-2">
                <thead class="bg-light fw-bold">
                    <tr>
                        <th style="width: 45%;">PAYMENT MODE</th>
                        <th style="width: 45%;" class="text-end">AMOUNT (₹)</th>
                        <th style="width: 10%;" class="text-center"><i class="bi bi-trash"></i></th>
                    </tr>
                </thead>
                <tbody id="splitPaymentTbody">
                    <!-- Rows dynamically generated -->
                </tbody>
            </table>

            <button type="button" class="btn btn-outline-success btn-sm font-monospace fw-bold extra-small mb-3" onclick="addSplitPaymentRow('UPI', 0)">
                + ADD PAYMENT MODE ROW
            </button>

            <!-- LIVE SUMMARY ROW INSIDE MODAL -->
            <div class="p-2.5 rounded border bg-light font-monospace extra-small mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">NET PAYABLE AMOUNT:</span>
                    <strong class="fs-6 text-dark" id="modalSplitNetPayable">₹ 0.00</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">TOTAL PAID AMOUNT:</span>
                    <strong class="fs-6 text-success" id="modalSplitTotalPaid">₹ 0.00</strong>
                </div>
                <div class="d-flex justify-content-between pt-1 border-top">
                    <span class="fw-bold" id="modalSplitBalanceLabel">BALANCE DUE:</span>
                    <strong class="fs-6" id="modalSplitBalanceAmount">₹ 0.00</strong>
                </div>
            </div>

            <button type="button" id="btnConfirmSplitModal" class="btn btn-success w-100 fw-bold font-monospace" onclick="confirmSplitPaymentModal()">
                CONFIRM MULTIPLE PAYMENT
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// PRE-LOADED DATASETS FROM LARAVEL CONTROLLER
window.saleProducts = {!! json_encode($allProductsData ?? []) !!};
window.saleCustomers = @json($customers ?? []);

// -------------------------------------------------------------------------
// REUSABLE DAVAHOME TOAST NOTIFICATION HELPER (ZERO NATIVE ALERTS)
// -------------------------------------------------------------------------
window.showDavahomeToast = function(type, title, message) {
    const toast = document.getElementById('davahomeToast');
    if (!toast) return;

    toast.className = `toast-${type}`;
    if (type === 'error') {
        toast.setAttribute('role', 'alert');
    } else {
        toast.setAttribute('role', 'status');
    }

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

document.addEventListener('DOMContentLoaded', function() {

    let cartItems = [];
    let selectedCustomerId = null;
    let selectedCustomerObj = null;

    let selectedProductId = null;
    let selectedProductObj = null;
    let selectedBatchObj = null;
    let currentProductBatches = [];

    // Multiple Payment State
    let splitRows = [];

    const productInput = document.getElementById('saleProductSearch');
    const medicineBox = document.getElementById('saleProductSuggestions');

    const customerNameInput = document.getElementById('saleCustomerName') || document.getElementById('saleCustomerSearch');
    const mobileInput = document.getElementById('saleCustomerMobile');
    const customerNameBox = document.getElementById('saleCustomerSuggestions');
    const mobileBox = document.getElementById('saleMobileSuggestions');
    const historyDropdown = document.getElementById('customerHistoryDropdown');

    const batchSelectEl = document.getElementById('saleBatchSelect');
    const rateInput = document.getElementById('selectedRate');
    const stockInput = document.getElementById('selectedStock');
    const quantityInput = document.getElementById('saleQuantity');
    const addToCartBtn = document.getElementById('addToCartBtn');
    const stockSummaryEl = document.getElementById('saleStockSummary');

    // -------------------------------------------------------------------------
    // RESET SELECTION STATE
    // -------------------------------------------------------------------------
    function resetProductSelectionState() {
        selectedProductId = null;
        selectedProductObj = null;
        selectedBatchObj = null;
        currentProductBatches = [];
        batchSelectEl.innerHTML = '<option value="">Select Batch...</option>';
        batchSelectEl.disabled = true;
        rateInput.value = '0.00';
        stockInput.value = '0';
        addToCartBtn.disabled = true;
        if (stockSummaryEl) {
            stockSummaryEl.innerHTML = '<i class="bi bi-box-seam me-1 text-success"></i> AVAILABLE QUANTITY: --';
        }
    }

    resetProductSelectionState();

    // -------------------------------------------------------------------------
    // REUSABLE PACK SIZE DISPLAY NORMALIZER (e.g. 10 -> "1×10 Tablets", 100 mL -> "1×100 mL")
    // -------------------------------------------------------------------------
    function formatPackDisplay(val, dosageForm) {
        if (!val) return '1×10 Tablets';
        let str = (val + '').trim();

        // Standardize 'x' or '*' to '×'
        str = str.replace(/(\d+)\s*[x*]\s*(\d+)/gi, '$1×$2');

        // Deduplicate accidental unit strings
        str = str.replace(/Capsules\s+Tablets/gi, 'Capsules');
        str = str.replace(/Tablets\s+Tablets/gi, 'Tablets');
        str = str.replace(/Capsules\s+Capsules/gi, 'Capsules');
        str = str.replace(/Strips?\s+Strips?/gi, 'Strip');
        str = str.replace(/mL\s+mL/gi, 'mL');
        str = str.replace(/ml\s+ml/gi, 'ml');

        // If format is already "1×10 Tablets" or "1×100 mL", return normalized
        if (/^\d+[\s×x*]+\d+\s+[A-Za-z]+$/i.test(str)) {
            return str.replace(/(\d+)[x*](\d+)/gi, '$1×$2');
        }

        // If format is "100 mL" or "60 ml" -> prepend "1×"
        if (/^(\d+)\s*(ml|mL|gm|g|bottle|tube|kg|l)$/i.test(str)) {
            const m = str.match(/^(\d+)\s*(ml|mL|gm|g|bottle|tube|kg|l)$/i);
            const unit = m[2].toLowerCase() === 'ml' ? 'mL' : m[2];
            return `1×${m[1]} ${unit}`;
        }

        // If format is "15 Tablets" or "10 Capsules" -> prepend "1×"
        if (/^(\d+)\s*(tablets?|capsules?|tabs?|caps?|pills?|sachets?|softgels?)$/i.test(str)) {
            const m = str.match(/^(\d+)\s*(tablets?|capsules?|tabs?|caps?|pills?|sachets?|softgels?)$/i);
            let u = m[2];
            u = u.charAt(0).toUpperCase() + u.slice(1);
            if (!u.endsWith('s') && !u.endsWith('mL')) u += 's';
            return `1×${m[1]} ${u}`;
        }

        // If format is a pure number e.g. "10" or "15" -> check dosage form or default to "Tablets"
        if (/^\d+$/.test(str)) {
            const num = str;
            let u = 'Tablets';
            if (dosageForm) {
                const df = (dosageForm + '').toLowerCase();
                if (df.includes('capsule')) u = 'Capsules';
                else if (df.includes('syrup') || df.includes('liquid')) u = 'mL';
                else if (df.includes('cream') || df.includes('ointment')) u = 'g';
                else if (df.includes('sachet')) u = 'Sachets';
            }
            return `1×${num} ${u}`;
        }

        // If format is "1×10" (without unit word) -> append "Tablets"
        if (/^\d+\s*[×x*]\s*\d+$/i.test(str)) {
            const m = str.match(/^(\d+)\s*[×x*]\s*(\d+)$/i);
            return `${m[1]}×${m[2]} Tablets`;
        }

        return str;
    }

    // -------------------------------------------------------------------------
    // UNIT COUNT PACK PARSER ENGINE (e.g. "1x10 Tablets" -> 10, "1x15" -> 15)
    // -------------------------------------------------------------------------
    function parseUnitCountFromPack(packStr) {
        if (!packStr) return 10;
        packStr = (packStr + '').trim().replace(/[×*]/g, 'x');

        // Non-countable liquid/syrup/cream/tube/bottle products -> 1 unit
        if (/ml|bottle|gm|gram|tube|\bl\b|kg|suspension|syrup|ointment|drop|cream|gel|lotion|solution|eye/i.test(packStr)) {
            return 1;
        }

        // Format "1x10 Tablets" or "1 x 15 Capsules" or "1x10"
        const multiMatch = packStr.match(/(\d+)\s*x\s*(\d+)/i);
        if (multiMatch) {
            const s = parseInt(multiMatch[1], 10) || 1;
            const u = parseInt(multiMatch[2], 10) || 10;
            return s * u;
        }

        // Format "15 Tablets" or "10 Capsules"
        const singleMatch = packStr.match(/(\d+)\s*(tablets?|capsules?|tabs?|caps?|pills?|units?|sachets?|softgels?|caplets?)/i);
        if (singleMatch) {
            return parseInt(singleMatch[1], 10) || 10;
        }

        // Format pure number e.g. "10" or "15"
        const numMatch = packStr.match(/^(\d+)$/);
        if (numMatch) {
            return parseInt(numMatch[1], 10) || 10;
        }

        return 10;
    }

    // -------------------------------------------------------------------------
    // STOCK QUANTITY & STRIP SUMMARY FORMATTER ENGINE
    // -------------------------------------------------------------------------
    function formatStockSummary(stockUnits, packSizeStr) {
        if (stockUnits === undefined || stockUnits === null || stockUnits <= 0) return '0 Units';
        const packStr = (packSizeStr || '').trim();

        let unitName = 'Units';
        if (/capsule/i.test(packStr)) {
            unitName = 'Capsules';
        } else if (/tablet/i.test(packStr)) {
            unitName = 'Tablets';
        } else if (/ml/i.test(packStr)) {
            unitName = 'mL';
        } else if (/gm|gram/i.test(packStr)) {
            unitName = 'gm';
        }

        const isNonStrip = /ml|bottle|gm|gram|tube|l|kg|suspension|syrup|ointment|drop/i.test(packStr);
        if (isNonStrip) {
            return `${stockUnits} ${unitName}`;
        }

        const unitsPerStrip = parseUnitCountFromPack(packStr);
        if (unitsPerStrip > 1) {
            const fullStrips = Math.floor(stockUnits / unitsPerStrip);
            const remainder = stockUnits % unitsPerStrip;
            
            let stripText = `${fullStrips} ${fullStrips === 1 ? 'Strip' : 'Strips'}`;
            if (remainder > 0) {
                stripText += ` + ${remainder} ${unitName}`;
            }
            return `${stockUnits} ${unitName} (${stripText})`;
        }

        return `${stockUnits} ${unitName}`;
    }

    // -------------------------------------------------------------------------
    // SINGLE UNIFIED MEDICINE SUGGESTION CARD RENDERER
    // -------------------------------------------------------------------------
    function renderMedicineSuggestionCard(item, idx, mode = 'name') {
        const productName = item.product_name || item.name || item.brand_name || 'Medicine';
        let composition = item.composition || item.salt_composition || item.generic_name || item.salt || 'Generic Composition';
        
        if (composition.trim().toLowerCase() === productName.trim().toLowerCase()) {
            composition = 'Generic Composition';
        }

        const normPack = formatPackDisplay(item.pack_size, item.composition);

        let drugClassBadge = '';
        const dc = (item.drug_class || item.schedule || 'OTC').toUpperCase();
        if (dc === 'H1') {
            drugClassBadge = `<div style="margin-top: 3px;"><span class="badge" style="color: #DC2626; font-weight: 700; background: #FEF2F2; border: 1px solid #FCA5A5; border-radius: 5px; padding: 2px 6px; font-size: 11px; display: inline-block;">🔴 H1 • PRESCRIPTION REQUIRED</span></div>`;
        } else if (dc === 'H') {
            drugClassBadge = `<div style="margin-top: 3px;"><span class="badge" style="color: #D97706; font-weight: 700; background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 5px; padding: 2px 6px; font-size: 11px; display: inline-block;">H • PRESCRIPTION</span></div>`;
        } else if (dc === 'X') {
            drugClassBadge = `<div style="margin-top: 3px;"><span class="badge" style="color: #7C2D12; font-weight: 700; background: #FFEDD5; border: 1px solid #FDBA74; border-radius: 5px; padding: 2px 6px; font-size: 11px; display: inline-block;">X • PRESCRIPTION REQUIRED</span></div>`;
        }

        const card = document.createElement('div');
        card.className = 'medicine-suggestion-card p-2 border-bottom hover-bg-light cursor-pointer';
        card.style.cssText = 'cursor: pointer; padding: 8px 12px; transition: background 0.15s ease;';
        card.innerHTML = `
            <div class="fw-bold text-dark font-monospace" style="font-size: 13px;">${productName}</div>
            <div class="text-success extra-small font-monospace fw-semibold">${composition} &bull; Pack: ${normPack}</div>
            ${drugClassBadge}
        `;
        card.addEventListener('mouseenter', () => {
            medIndex = idx;
            highlightMedRow();
        });
        card.addEventListener('click', () => {
            onProductSelect(item);
        });
        return card;
    }

    // -------------------------------------------------------------------------
    // 1. LIVE MEDICINE SEARCH ENGINE (PRODUCT NAME & GENERIC / SALT)
    // -------------------------------------------------------------------------
    window.saleProducts = @json($products ?? []);
    let medResults = [];
    let medIndex = -1;
    let searchDebounceTimer = null;
    let searchAbortController = null;

    function filterProductsInstant() {
        if (!productInput || !medicineBox) return;
        const query = productInput.value.trim();
        const mode = document.querySelector('input[name="search_mode"]:checked')?.value || 'product';

        resetProductSelectionState();

        if (query.length < 2) {
            hideBox(medicineBox);
            medResults = [];
            medIndex = -1;
            return;
        }

        // Compact pharmacy loading state
        medicineBox.innerHTML = `
            <div class="p-3 text-center text-success font-monospace extra-small">
                <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                Searching medicines...
            </div>
        `;
        showBox(medicineBox);

        if (searchAbortController) {
            searchAbortController.abort();
        }
        searchAbortController = new AbortController();

        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            fetch(`/sale-invoice/search/medicines?q=${encodeURIComponent(query)}&mode=${mode}`, {
                signal: searchAbortController.signal,
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                let fetchedProducts = (data && data.success && Array.isArray(data.medicines)) ? data.medicines : [];
                
                // Fallback to local filter if empty or error
                if (!fetchedProducts.length) {
                    const qLower = query.toLowerCase();
                    fetchedProducts = (window.saleProducts || []).filter(p => {
                        const name = (p.name || p.product_name || '').toLowerCase();
                        const comp = (p.composition || p.salt_composition || '').toLowerCase();
                        const code = (p.product_code || '').toLowerCase();
                        if (mode === 'salt' || mode === 'generic') {
                            return comp.includes(qLower) || name.includes(qLower) || code.includes(qLower);
                        } else if (mode === 'code') {
                            return code.includes(qLower);
                        } else {
                            return name.includes(qLower) || comp.includes(qLower) || code.includes(qLower);
                        }
                    });
                }

                medResults = fetchedProducts;
                medIndex = -1;
                medicineBox.innerHTML = '';

                if (!medResults.length) {
                    medicineBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small"><i class="bi bi-search me-1"></i> No matching medicines found for "${query}".</div>`;
                } else {
                    medResults.forEach((item, idx) => {
                        const cardNode = renderMedicineSuggestionCard(item, idx, mode);
                        medicineBox.appendChild(cardNode);
                    });
                }
                showBox(medicineBox);
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                
                // Local fallback
                const qLower = query.toLowerCase();
                const localMatches = (window.saleProducts || []).filter(p => {
                    const name = (p.name || p.product_name || '').toLowerCase();
                    const comp = (p.composition || p.salt_composition || '').toLowerCase();
                    const code = (p.product_code || '').toLowerCase();
                    if (mode === 'salt' || mode === 'generic') {
                        return comp.includes(qLower) || name.includes(qLower) || code.includes(qLower);
                    } else if (mode === 'code') {
                        return code.includes(qLower);
                    } else {
                        return name.includes(qLower) || comp.includes(qLower) || code.includes(qLower);
                    }
                });

                medResults = localMatches;
                medIndex = -1;
                medicineBox.innerHTML = '';

                if (!medResults.length) {
                    medicineBox.innerHTML = `<div class="p-3 text-center text-muted font-monospace extra-small">No matching medicines found for "${query}".</div>`;
                } else {
                    medResults.forEach((item, idx) => {
                        const cardNode = renderMedicineSuggestionCard(item, idx, mode);
                        medicineBox.appendChild(cardNode);
                    });
                }
                showBox(medicineBox);
            });
        }, 150);
    }

    // -------------------------------------------------------------------------
    // HANDS-FREE BARCODE AUTO-SCAN & REPEATED SCAN INCREMENT ENGINE
    // -------------------------------------------------------------------------
    let isBarcodeScanning = false;

    function performBarcodeScan(scannedCode) {
        if (!scannedCode || isBarcodeScanning) return;
        const cleanCode = scannedCode.trim().replace(/[^\w\-\.\/]/g, '');
        if (!cleanCode) return;

        isBarcodeScanning = true;
        hideBox(medicineBox);

        fetch(`/sale-invoice/search/barcode-scan?barcode=${encodeURIComponent(cleanCode)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            isBarcodeScanning = false;
            if (data && data.success) {
                if (data.auto_add && data.product && data.batch) {
                    addBarcodeProductToCart(data.product, data.batch);
                } else if (data.requires_batch_selection && data.product && data.batches) {
                    showDavahomeToast('info', 'Batch Selection Required', data.message || 'Multiple batches found. Please select batch.');
                    openBatchModal(data.product, data.batches);
                }
            } else {
                const errorMsg = (data && data.message) ? data.message : `Barcode "${cleanCode}" not found.`;
                showDavahomeToast('error', 'Barcode Scan Failed', errorMsg);
                if (productInput) {
                    productInput.value = '';
                    productInput.focus();
                }
            }
        })
        .catch(err => {
            isBarcodeScanning = false;
            showDavahomeToast('error', 'Barcode Scan Error', `Failed to lookup barcode "${cleanCode}".`);
            if (productInput) {
                productInput.value = '';
                productInput.focus();
            }
        });
    }

    function addBarcodeProductToCart(productObj, batchObj) {
        const unitsPerPack = parseInt(productObj.units_per_pack, 10) || parseUnitCountFromPack(productObj.pack_size);
        const qtyToAdd = unitsPerPack; // default 1 pack / strip unit count

        const availableStock = parseInt(batchObj.available_qty !== undefined ? batchObj.available_qty : (batchObj.stock_qty || 0), 10);
        const existingIndex = cartItems.findIndex(i => i.product_id === productObj.id && i.batch_id === batchObj.id);
        const currentCartQty = existingIndex !== -1 ? cartItems[existingIndex].qty : 0;
        const totalRequestedUnits = currentCartQty + qtyToAdd;

        if (availableStock > 0 && totalRequestedUnits > availableStock) {
            showDavahomeToast('error', 'Insufficient Stock', `Available: ${availableStock} units | Requested: ${totalRequestedUnits} units for ${productObj.name || productObj.product_name}`);
            if (productInput) {
                productInput.value = '';
                productInput.focus();
            }
            return false;
        }

        const packMRP = parseFloat(batchObj.mrp) || 0;
        const packPrice = parseFloat(batchObj.price || batchObj.mrp) || packMRP;
        const discPercent = parseFloat(batchObj.discount_percent || productObj.discount_percent || 0) || 0;
        const gstRate = parseFloat(productObj.gst_rate) || 12;
        const displayExp = formatExpiryMMYY(batchObj.expiry || batchObj.expiry_date);
        const displayPack = formatPackDisplay(productObj.pack_size, productObj.composition);

        let newTotalQty = qtyToAdd;
        let isIncrement = false;

        if (existingIndex !== -1) {
            cartItems[existingIndex].qty += qtyToAdd;
            newTotalQty = cartItems[existingIndex].qty;
            isIncrement = true;
        } else {
            cartItems.push({
                product_id: productObj.id,
                product_code: productObj.product_code || ('PRD-' + productObj.id),
                name: productObj.product_name || productObj.name,
                composition: productObj.composition || '',
                pack_size: displayPack,
                units_per_pack: unitsPerPack,
                batch_id: batchObj.id,
                batch_no: batchObj.batch_no,
                location: batchObj.location || productObj.location || 'Rack-1',
                expiry: displayExp,
                pack_mrp: packMRP,
                pack_price: packPrice,
                mrp: packMRP,
                price: packPrice,
                qty: qtyToAdd,
                disc_percent: discPercent,
                gst_rate: gstRate,
                drug_class: productObj.drug_class || productObj.schedule || 'OTC',
            });
        }

        renderCart();

        const prodName = productObj.product_name || productObj.name;
        const rxText = (productObj.is_prescription_required || productObj.requires_prescription) ? ' 🔴 (Rx Required)' : '';

        if (isIncrement) {
            showDavahomeToast('success', 'Barcode Scan', `${prodName} quantity → ${newTotalQty}${rxText}`);
        } else {
            showDavahomeToast('success', 'Barcode Scan', `${prodName} added ×1${rxText}`);
        }

        if (productInput) {
            productInput.value = '';
            hideBox(medicineBox);
            setTimeout(() => {
                productInput.focus();
                productInput.select();
            }, 50);
        }

        return true;
    }

    if (productInput) {
        productInput.addEventListener('input', filterProductsInstant);
        productInput.addEventListener('focus', filterProductsInstant);

        productInput.addEventListener('keydown', function(e) {
            const mode = document.querySelector('input[name="search_mode"]:checked')?.value || 'smart';
            const val = productInput.value.trim();

            if (e.key === 'Enter') {
                e.preventDefault();
                // If in smart/barcode/code mode and user/scanner hit Enter:
                if ((mode === 'smart' || mode === 'barcode' || mode === 'code') && val.length >= 2) {
                    // Check if an autocomplete item was explicitly highlighted
                    if (medIndex >= 0 && medIndex < medResults.length) {
                        onProductSelect(medResults[medIndex]);
                        return;
                    }
                    // Otherwise execute direct hands-free barcode scan lookup
                    performBarcodeScan(val);
                    return;
                }

                if (medicineBox.style.display !== 'none' && medResults.length) {
                    if (medIndex >= 0 && medIndex < medResults.length) {
                        onProductSelect(medResults[medIndex]);
                    } else {
                        onProductSelect(medResults[0]);
                    }
                }
                return;
            }

            if (medicineBox.style.display === 'none' || !medResults.length) {
                if (e.key === 'Escape') hideBox(medicineBox);
                return;
            }

            const rows = medicineBox.querySelectorAll('.medicine-suggestion-card');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                medIndex = (medIndex + 1) % rows.length;
                highlightMedRow();
                rows[medIndex]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                medIndex = (medIndex - 1 + rows.length) % rows.length;
                highlightMedRow();
                rows[medIndex]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Escape') {
                hideBox(medicineBox);
            }
        });
    }

    function highlightMedRow() {
        const rows = medicineBox.querySelectorAll('.medicine-suggestion-card');
        rows.forEach((r, i) => {
            if (i === medIndex) r.classList.add('highlighted');
            else r.classList.remove('highlighted');
        });
    }

    document.querySelectorAll('input[name="search_mode"]').forEach(radio => {
        radio.addEventListener('change', filterProductsInstant);
    });

    // -------------------------------------------------------------------------
    // 2. PRODUCT SELECTION -> OPENS BATCH SELECTOR MODAL
    // -------------------------------------------------------------------------
    function onProductSelect(item) {
        hideBox(medicineBox);
        selectedProductId = item.id;
        selectedProductObj = item;
        productInput.value = item.product_name || item.name;

        showDavahomeLoader('Loading batch information...', 'Searching available batches');

        fetch(`/sale-invoice/search/batches/${item.id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            hideDavahomeLoader();
            const rawBatches = Array.isArray(data.batches) ? data.batches : [];
            openBatchModal(item, rawBatches);
        })
        .catch(() => {
            hideDavahomeLoader();
            showDavahomeToast('error', 'Batch Search Error', 'Unable to load product batches.');
        });
    }

    // -------------------------------------------------------------------------
    // 3. EXPIRY DATE PARSER & FORMATTER (MM/YY DISPLAY)
    // -------------------------------------------------------------------------
    let modalBatchIndex = 0;
    const batchModalBackdrop = document.getElementById('dhBatchModalBackdrop');
    const modalBatchTbody = document.getElementById('modalBatchTbody');
    const modalProdName = document.getElementById('modalProdName');

    const quantityModalBackdrop = document.getElementById('dhQuantityModalBackdrop');
    const modalQuantityInput = document.getElementById('modalQuantityInput');

    function parseExpiryToDate(expStr) {
        if (!expStr) return new Date(2099, 11, 31);
        expStr = (expStr + '').trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(expStr)) {
            return new Date(expStr + 'T23:59:59');
        }
        if (/^\d{1,2}[-\/]\d{1,2}[-\/]\d{4}$/.test(expStr)) {
            const parts = expStr.split(/[-\/]/);
            return new Date(parseInt(parts[2], 10), parseInt(parts[1], 10) - 1, parseInt(parts[0], 10), 23, 59, 59);
        }
        if (/^\d{1,2}[-\/]\d{2,4}$/.test(expStr)) {
            const parts = expStr.split(/[-\/]/);
            let month = parseInt(parts[0], 10);
            let year = parseInt(parts[1], 10);
            if (year < 100) year += 2000;
            return new Date(year, month, 0, 23, 59, 59);
        }
        return new Date(expStr);
    }

    function formatExpiryMMYY(expStr) {
        if (!expStr) return '11/26';
        const dateObj = parseExpiryToDate(expStr);
        if (isNaN(dateObj.getTime())) return (expStr + '').trim();
        const month = String(dateObj.getMonth() + 1).padStart(2, '0');
        const year = String(dateObj.getFullYear()).slice(-2);
        return `${month}/${year}`;
    }

    function openBatchModal(item, batches) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        let validBatches = batches.filter(b => {
            const stockQty = parseInt(b.stock_qty || 0, 10);
            const expDate = parseExpiryToDate(b.expiry || b.expiry_date);
            return stockQty > 0 && expDate >= today;
        });

        modalProdName.innerText = item.name || item.product_name;
        modalBatchTbody.innerHTML = '';
        modalBatchIndex = 0;

        if (!validBatches.length) {
            currentProductBatches = [];
            modalBatchTbody.innerHTML = `
                <tr id="noValidBatchRow">
                    <td colspan="3" class="text-center py-4 text-muted">
                        <i class="bi bi-exclamation-triangle-fill fs-3 text-warning d-block mb-1"></i>
                        <strong class="d-block text-dark fs-6">No saleable batch available.</strong>
                        <span class="extra-small text-secondary">All batches for this medicine are expired or out of stock.</span>
                    </td>
                </tr>
            `;
            batchModalBackdrop.style.display = 'flex';
            document.addEventListener('keydown', handleBatchModalKeydown);
            return;
        }

        validBatches.sort((a, b) => {
            const dateA = parseExpiryToDate(a.expiry || a.expiry_date);
            const dateB = parseExpiryToDate(b.expiry || b.expiry_date);
            return dateA - dateB;
        });

        currentProductBatches = validBatches;

        validBatches.forEach((b, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'dh-batch-row';
            const displayExp = formatExpiryMMYY(b.expiry || b.expiry_date);
            tr.innerHTML = `
                <td class="fw-bold text-success">${b.batch_no}</td>
                <td class="fw-bold">${displayExp}</td>
                <td class="text-center fw-bold">${b.stock_qty}</td>
            `;
            tr.addEventListener('click', () => {
                selectBatchFromModal(b);
            });
            modalBatchTbody.appendChild(tr);
        });

        batchModalBackdrop.style.display = 'flex';
        highlightBatchRow();
        document.addEventListener('keydown', handleBatchModalKeydown);
    }

    window.closeBatchModal = function() {
        batchModalBackdrop.style.display = 'none';
        document.removeEventListener('keydown', handleBatchModalKeydown);
    };

    function highlightBatchRow() {
        const rows = modalBatchTbody.querySelectorAll('.dh-batch-row');
        rows.forEach((r, i) => {
            if (i === modalBatchIndex) r.classList.add('highlighted');
            else r.classList.remove('highlighted');
        });
    }

    function handleBatchModalKeydown(e) {
        if (batchModalBackdrop.style.display === 'none') return;
        if (!currentProductBatches.length) {
            if (e.key === 'Escape') closeBatchModal();
            return;
        }
        const rows = modalBatchTbody.querySelectorAll('.dh-batch-row');
        if (!rows.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            modalBatchIndex = (modalBatchIndex + 1) % rows.length;
            highlightBatchRow();
            rows[modalBatchIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            modalBatchIndex = (modalBatchIndex - 1 + rows.length) % rows.length;
            highlightBatchRow();
            rows[modalBatchIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (modalBatchIndex >= 0 && modalBatchIndex < currentProductBatches.length) {
                selectBatchFromModal(currentProductBatches[modalBatchIndex]);
            }
        } else if (e.key === 'Escape') {
            closeBatchModal();
        }
    }

    function selectBatchFromModal(b) {
        closeBatchModal();
        selectedBatchObj = b;

        const displayExp = formatExpiryMMYY(b.expiry || b.expiry_date);

        batchSelectEl.innerHTML = '';
        const opt = document.createElement('option');
        opt.value = b.id;
        opt.text = `${b.batch_no} (${displayExp}) - Stock: ${b.stock_qty}`;
        opt.selected = true;
        batchSelectEl.appendChild(opt);
        batchSelectEl.disabled = false;

        // Update Main Page Available Quantity Display Badge
        if (stockSummaryEl) {
            const stockSummaryText = formatStockSummary(b.stock_qty, selectedProductObj.pack_size);
            stockSummaryEl.innerHTML = `<i class="bi bi-box-seam me-1 text-success"></i> <span class="text-muted">AVAILABLE QUANTITY:</span> <span class="text-success fw-bold">${stockSummaryText}</span>`;
        }

        const unitsPerPack = parseUnitCountFromPack(selectedProductObj.pack_size);
        const packPrice = parseFloat(b.price || b.mrp) || 100;
        const unitPrice = unitsPerPack > 0 ? (packPrice / unitsPerPack) : packPrice;

        rateInput.value = unitPrice.toFixed(2);
        stockInput.value = b.stock_qty ?? 50;

        addToCartBtn.disabled = false;

        // Open Clean Quantity Prompt Modal with DEFAULT UNIT COUNT (e.g. 10 for 1x10 pack)
        openQuantityModal(b, unitsPerPack, unitPrice);
    }

    function updateQtyModalHelperText() {
        const val = parseInt(modalQuantityInput.value, 10) || 0;
        const helperEl = document.getElementById('qtyModalStripHelper');
        if (!helperEl || !selectedProductObj) return;

        const packStr = selectedProductObj.pack_size || '';
        const isContainer = /ml|bottle|gm|gram|tube|\bl\b|kg|suspension|syrup|ointment|drop|cream|gel|lotion|solution|eye/i.test(packStr);
        
        if (isContainer) {
            helperEl.innerText = `${val} ${val === 1 ? 'Unit' : 'Units'}`;
        } else {
            const unitsPerStrip = parseUnitCountFromPack(packStr);
            if (unitsPerStrip > 1) {
                const strips = (val / unitsPerStrip).toFixed(1).replace(/\.0$/, '');
                helperEl.innerText = `${val} Units (${strips} ${parseFloat(strips) === 1 ? 'Strip/Pack' : 'Strips/Packs'})`;
            } else {
                helperEl.innerText = `${val} Units`;
            }
        }
    }

    function openQuantityModal(b, defaultUnitQty, unitPrice) {
        const prodName = selectedProductObj.name || selectedProductObj.product_name;
        const packStr = formatPackDisplay(selectedProductObj.pack_size, selectedProductObj.composition);
        const stockSummaryText = formatStockSummary(b.stock_qty, selectedProductObj.pack_size);

        document.getElementById('qtyModalProdName').innerText = prodName;
        document.getElementById('qtyModalBatchNo').innerText = b.batch_no;
        document.getElementById('qtyModalPackSize').innerText = packStr;
        document.getElementById('qtyModalRate').innerText = '₹ ' + unitPrice.toFixed(2) + ' / unit';
        document.getElementById('qtyModalStockSummary').innerText = stockSummaryText;

        modalQuantityInput.value = defaultUnitQty;
        updateQtyModalHelperText();
        quantityModalBackdrop.style.display = 'flex';

        setTimeout(() => {
            modalQuantityInput.focus();
            modalQuantityInput.select();
        }, 100);

        document.addEventListener('keydown', handleQuantityModalKeydown);
    }

    window.closeQuantityModal = function() {
        quantityModalBackdrop.style.display = 'none';
        document.removeEventListener('keydown', handleQuantityModalKeydown);
    };

    window.submitQuantityModal = function() {
        const val = parseInt(modalQuantityInput.value) || 1;
        quantityInput.value = val;
        closeQuantityModal();
        addCurrentProductToCart();
    };

    function handleQuantityModalKeydown(e) {
        if (quantityModalBackdrop.style.display === 'none') return;
        if (e.key === 'Enter') {
            e.preventDefault();
            submitQuantityModal();
        } else if (e.key === 'Escape') {
            closeQuantityModal();
        }
    }

    // -------------------------------------------------------------------------
    // 4. INDEPENDENT LIVE CUSTOMER & MOBILE AUTOCOMPLETE ENGINE
    // -------------------------------------------------------------------------
    let custResults = [];
    let custIndex = -1;
    let activeCustomerTargetBox = null;
    let custSearchDebounceTimer = null;
    let custSearchAbortController = null;

    function filterCustomersInstant(e) {
        const isMobile = (e.target === mobileInput);
        const targetBox = isMobile ? mobileBox : customerNameBox;
        const otherBox = isMobile ? customerNameBox : mobileBox;

        if (otherBox) hideBox(otherBox);
        activeCustomerTargetBox = targetBox;

        const activeQuery = e.target.value.trim();

        // 10. STALE CUSTOMER CLEAR RULE
        if (selectedCustomerObj) {
            const curName = (customerNameInput ? customerNameInput.value.trim() : '').toLowerCase();
            const curMob = (mobileInput ? mobileInput.value.trim() : '').toLowerCase();
            const selName = (selectedCustomerObj.name || '').toLowerCase();
            const selMob = (selectedCustomerObj.mobile || selectedCustomerObj.phone || '').toLowerCase();

            if (curName !== selName || curMob !== selMob) {
                selectedCustomerId = null;
                selectedCustomerObj = null;
            }
        }

        if (activeQuery.length < 2) {
            hideBox(targetBox);
            custResults = [];
            custIndex = -1;
            return;
        }

        // Show compact pharmacy loading state
        targetBox.innerHTML = `
            <div class="p-2 text-center text-success font-monospace extra-small">
                <div class="spinner-border spinner-border-sm text-success me-1" role="status" style="width:12px; height:12px;"></div>
                Searching customers...
            </div>
        `;
        showBox(targetBox);

        if (custSearchAbortController) {
            custSearchAbortController.abort();
        }
        custSearchAbortController = new AbortController();

        clearTimeout(custSearchDebounceTimer);
        custSearchDebounceTimer = setTimeout(() => {
            fetch(`/sale-invoice/search/customers?q=${encodeURIComponent(activeQuery)}`, {
                signal: custSearchAbortController.signal,
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                let fetchedCustomers = (data && data.success && Array.isArray(data.customers)) ? data.customers : [];
                
                // Fallback to local saleCustomers if empty
                if (!fetchedCustomers.length) {
                    const qLower = activeQuery.toLowerCase();
                    fetchedCustomers = (window.saleCustomers || []).filter(c => {
                        const nameMatch = c.name && c.name.toLowerCase().includes(qLower);
                        const mobMatch = (c.mobile || c.phone || '').includes(qLower);
                        return nameMatch || mobMatch;
                    });
                }

                custResults = fetchedCustomers.slice(0, 10);
                custIndex = -1;
                targetBox.innerHTML = '';

                if (!custResults.length) {
                    targetBox.innerHTML = `<div class="p-2 text-center text-muted font-monospace extra-small"><i class="bi bi-search me-1"></i> No matching customers found for "${activeQuery}".</div>`;
                } else {
                    custResults.forEach((c, idx) => {
                        const row = document.createElement('div');
                        row.className = 'dh-suggest-item';
                        row.innerHTML = `
                            <div class="dh-suggest-title" style="font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.2;">${c.name}</div>
                            <div class="dh-suggest-sub font-monospace text-success" style="font-size: 11px; margin-top: 2px;"><i class="bi bi-telephone-fill me-1"></i>${c.mobile || c.phone || ''}</div>
                        `;
                        row.addEventListener('mouseenter', () => {
                            custIndex = idx;
                            highlightCustRow(targetBox);
                        });
                        row.addEventListener('click', () => {
                            selectCust(c);
                        });
                        targetBox.appendChild(row);
                    });
                }
                showBox(targetBox);
            })
            .catch(err => {
                if (err.name === 'AbortError') return;

                const qLower = activeQuery.toLowerCase();
                const localMatches = (window.saleCustomers || []).filter(c => {
                    const nameMatch = c.name && c.name.toLowerCase().includes(qLower);
                    const mobMatch = (c.mobile || c.phone || '').includes(qLower);
                    return nameMatch || mobMatch;
                });

                custResults = localMatches.slice(0, 10);
                custIndex = -1;
                targetBox.innerHTML = '';

                if (!custResults.length) {
                    targetBox.innerHTML = `<div class="p-2 text-center text-muted font-monospace extra-small">No matching customers found for "${activeQuery}".</div>`;
                } else {
                    custResults.forEach((c, idx) => {
                        const row = document.createElement('div');
                        row.className = 'dh-suggest-item';
                        row.innerHTML = `
                            <div class="dh-suggest-title" style="font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.2;">${c.name}</div>
                            <div class="dh-suggest-sub font-monospace text-success" style="font-size: 11px; margin-top: 2px;"><i class="bi bi-telephone-fill me-1"></i>${c.mobile || c.phone || ''}</div>
                        `;
                        row.addEventListener('mouseenter', () => {
                            custIndex = idx;
                            highlightCustRow(targetBox);
                        });
                        row.addEventListener('click', () => {
                            selectCust(c);
                        });
                        targetBox.appendChild(row);
                    });
                }
                showBox(targetBox);
            });
        }, 150);
    }

    function selectCust(c) {
        selectedCustomerId = c.id;
        selectedCustomerObj = c;
        if (customerNameInput) customerNameInput.value = c.name;
        if (mobileInput) mobileInput.value = c.mobile || c.phone || '';
        if (customerNameBox) hideBox(customerNameBox);
        if (mobileBox) hideBox(mobileBox);
    }

    function highlightCustRow(targetBox) {
        if (!targetBox) return;
        const rows = targetBox.querySelectorAll('.dh-suggest-item');
        rows.forEach((r, i) => {
            if (i === custIndex) r.classList.add('highlighted');
            else r.classList.remove('highlighted');
        });
    }

    function handleCustKeydown(e) {
        const targetBox = activeCustomerTargetBox;
        if (!targetBox || targetBox.style.display === 'none' || !custResults.length) {
            if (e.key === 'Escape' && targetBox) hideBox(targetBox);
            return;
        }
        const rows = targetBox.querySelectorAll('.dh-suggest-item');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            custIndex = (custIndex + 1) % rows.length;
            highlightCustRow(targetBox);
            rows[custIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            custIndex = (custIndex - 1 + rows.length) % rows.length;
            highlightCustRow(targetBox);
            rows[custIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (custIndex >= 0 && custIndex < custResults.length) {
                selectCust(custResults[custIndex]);
            } else if (custResults.length) {
                selectCust(custResults[0]);
            }
        } else if (e.key === 'Escape') {
            hideBox(targetBox);
        }
    }

    if (customerNameInput) {
        customerNameInput.addEventListener('input', filterCustomersInstant);
        customerNameInput.addEventListener('focus', filterCustomersInstant);
        customerNameInput.addEventListener('keydown', handleCustKeydown);
    }

    if (mobileInput) {
        mobileInput.addEventListener('input', filterCustomersInstant);
        mobileInput.addEventListener('focus', filterCustomersInstant);
        mobileInput.addEventListener('keydown', handleCustKeydown);
    }

    // -------------------------------------------------------------------------
    // 4.1 INDEPENDENT LIVE DOCTOR & REG NO AUTOCOMPLETE ENGINE
    // -------------------------------------------------------------------------
    const doctorInput = document.getElementById('doctorName');
    const doctorRegInput = document.getElementById('doctorRegNo');
    const doctorBox = document.getElementById('saleDoctorSuggestions');

    let docResults = [];
    let docIndex = -1;
    let docSearchDebounceTimer = null;
    let docSearchAbortController = null;

    window.saleDoctors = @json($doctors ?? []);

    function filterDoctorsInstant(e) {
        const activeQuery = (doctorInput ? doctorInput.value.trim() : '');

        if (activeQuery.length < 2) {
            if (doctorBox) hideBox(doctorBox);
            docResults = [];
            docIndex = -1;
            return;
        }

        const qLower = activeQuery.toLowerCase();

        // 1. Instant local match first
        const localMatches = (window.saleDoctors || []).filter(d => {
            const name = (d.name || '').toLowerCase();
            const reg = (d.registration_no || '').toLowerCase();
            const qual = (d.qualification || '').toLowerCase();
            const hosp = (d.hospital_name || '').toLowerCase();
            return name.includes(qLower) || reg.includes(qLower) || qual.includes(qLower) || hosp.includes(qLower);
        });

        if (localMatches.length) {
            renderDoctorSuggestions(localMatches);
        }

        // 2. Debounced server search
        if (docSearchDebounceTimer) clearTimeout(docSearchDebounceTimer);
        if (docSearchAbortController) docSearchAbortController.abort();
        docSearchAbortController = new AbortController();

        docSearchDebounceTimer = setTimeout(() => {
            fetch(`/sale-invoice/search/doctors?q=${encodeURIComponent(activeQuery)}`, {
                headers: { 'Accept': 'application/json' },
                signal: docSearchAbortController.signal
            })
            .then(r => r.json())
            .then(data => {
                const apiResults = (data && data.success && Array.isArray(data.doctors)) ? data.doctors : [];
                if (apiResults.length) {
                    renderDoctorSuggestions(apiResults);
                } else if (!localMatches.length) {
                    if (doctorBox) {
                        doctorBox.innerHTML = `<div class="p-2.5 text-center text-muted font-monospace extra-small">No doctors found for "${activeQuery}".</div>`;
                        showBox(doctorBox);
                    }
                }
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                if (!localMatches.length && doctorBox) {
                    doctorBox.innerHTML = `<div class="p-2.5 text-center text-muted font-monospace extra-small">No matching doctors found.</div>`;
                    showBox(doctorBox);
                }
            });
        }, 150);
    }

    function renderDoctorSuggestions(results) {
        if (!doctorBox) return;
        docResults = results;
        docIndex = -1;
        doctorBox.innerHTML = '';

        if (!docResults.length) {
            doctorBox.innerHTML = `<div class="p-2.5 text-center text-muted font-monospace extra-small">No matching doctors found.</div>`;
            showBox(doctorBox);
            return;
        }

        docResults.forEach((doc, idx) => {
            const itemNode = document.createElement('div');
            itemNode.className = 'dh-suggest-item';
            itemNode.dataset.index = idx;

            const regStr = doc.registration_no ? `Reg No: ${doc.registration_no}` : 'Reg No: N/A';
            const qualStr = doc.qualification ? ` (${doc.qualification})` : '';
            const hospStr = doc.hospital_name ? ` | ${doc.hospital_name}` : '';

            itemNode.innerHTML = `
                <div class="dh-suggest-title font-monospace fw-bold" style="font-size: 12px;">👨‍⚕️ ${doc.name}${qualStr}</div>
                <div class="dh-suggest-sub font-monospace extra-small" style="font-size: 10px;">${regStr}${hospStr}</div>
            `;

            itemNode.addEventListener('mousedown', function(e) {
                e.preventDefault();
                onDoctorSelect(doc);
            });

            doctorBox.appendChild(itemNode);
        });

        showBox(doctorBox);
    }

    function onDoctorSelect(doc) {
        if (doctorBox) hideBox(doctorBox);
        if (doctorInput) doctorInput.value = doc.name || '';
        if (doctorRegInput) doctorRegInput.value = doc.registration_no || '';
    }

    function highlightDocRow() {
        if (!doctorBox) return;
        const rows = doctorBox.querySelectorAll('.dh-suggest-item');
        rows.forEach((r, i) => {
            if (i === docIndex) r.classList.add('highlighted');
            else r.classList.remove('highlighted');
        });
    }

    function handleDocKeydown(e) {
        if (!doctorBox || doctorBox.style.display === 'none' || !docResults.length) {
            if (e.key === 'Escape' && doctorBox) hideBox(doctorBox);
            return;
        }
        const rows = doctorBox.querySelectorAll('.dh-suggest-item');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            docIndex = (docIndex + 1) % rows.length;
            highlightDocRow();
            rows[docIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            docIndex = (docIndex - 1 + rows.length) % rows.length;
            highlightDocRow();
            rows[docIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (docIndex >= 0 && docIndex < docResults.length) {
                onDoctorSelect(docResults[docIndex]);
            } else if (docResults.length) {
                onDoctorSelect(docResults[0]);
            }
        } else if (e.key === 'Escape') {
            hideBox(doctorBox);
        }
    }

    if (doctorInput) {
        doctorInput.addEventListener('input', filterDoctorsInstant);
        doctorInput.addEventListener('focus', filterDoctorsInstant);
        doctorInput.addEventListener('keydown', handleDocKeydown);
    }

    // CUSTOMER PURCHASE HISTORY OVERLAY SYSTEM WITH PHARMACY LOADER
    window.toggleCustomerHistory = function() {
        if (!historyDropdown) return;
        if (historyDropdown.style.display === 'block') {
            historyDropdown.style.display = 'none';
            return;
        }

        const nameVal = customerNameInput ? customerNameInput.value.trim() : '';
        const phoneVal = mobileInput ? mobileInput.value.trim() : '';

        if (!nameVal && !phoneVal && !selectedCustomerId) {
            historyDropdown.innerHTML = `
                <div class="p-2 bg-success text-white fw-bold extra-small d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history me-1"></i> CUSTOMER PURCHASE HISTORY</span>
                    <button type="button" class="btn-close btn-close-white btn-sm" onclick="hideCustomerHistory()"></button>
                </div>
                <div class="p-3 text-center text-muted font-monospace extra-small">
                    <i class="bi bi-exclamation-circle text-warning fs-4 d-block mb-1"></i>
                    Select a customer to view purchase history.
                </div>
            `;
            historyDropdown.style.display = 'block';
            return;
        }

        showDavahomeLoader('Loading customer history...', 'Retrieving past purchases');

        const params = new URLSearchParams({
            customer_id: selectedCustomerId || '',
            name: nameVal,
            phone: phoneVal
        });

        fetch(`/sale-invoice/customer-history?${params.toString()}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(res => {
            hideDavahomeLoader();
            if (!res.success || !res.history || !res.history.length) {
                historyDropdown.innerHTML = `
                    <div class="p-2 bg-success text-white fw-bold extra-small d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock-history me-1"></i> CUSTOMER PURCHASE HISTORY</span>
                        <button type="button" class="btn-close btn-close-white btn-sm" onclick="hideCustomerHistory()"></button>
                    </div>
                    <div class="p-3 text-center text-muted font-monospace extra-small">
                        <i class="bi bi-cart-x text-secondary fs-4 d-block mb-1"></i>
                        No previous purchases found for this customer.
                    </div>
                `;
                historyDropdown.style.display = 'block';
                return;
            }

            let htmlStr = `
                <div class="p-2 bg-success text-white fw-bold extra-small d-flex justify-content-between align-items-center sticky-top">
                    <span><i class="bi bi-clock-history me-1"></i> CUSTOMER PURCHASE HISTORY</span>
                    <button type="button" class="btn-close btn-close-white btn-sm" onclick="hideCustomerHistory()"></button>
                </div>
            `;

            res.history.forEach(h => {
                const normPack = formatPackDisplay(h.pack_size, h.composition);
                htmlStr += `
                    <div class="medicine-suggestion-card border-bottom p-2.5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-dark font-monospace extra-small border">${h.bill_date}</span>
                            <span class="font-monospace extra-small text-muted">${h.bill_no}</span>
                        </div>
                        <div class="medicine-suggestion-name fs-6 fw-bold text-dark">${h.product_name}</div>
                        <div class="medicine-suggestion-meta extra-small text-secondary mt-1">
                            ${h.composition} • Pack: ${normPack} • Qty: <strong>${h.qty}</strong>
                        </div>
                    </div>
                `;
            });

            historyDropdown.innerHTML = htmlStr;
            historyDropdown.style.display = 'block';
        })
        .catch(() => {
            hideDavahomeLoader();
            historyDropdown.innerHTML = `
                <div class="p-2 bg-success text-white fw-bold extra-small d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history me-1"></i> CUSTOMER PURCHASE HISTORY</span>
                    <button type="button" class="btn-close btn-close-white btn-sm" onclick="hideCustomerHistory()"></button>
                </div>
                <div class="p-3 text-center text-danger font-monospace extra-small">Unable to load customer history.</div>
            `;
            historyDropdown.style.display = 'block';
        });
    };

    window.hideCustomerHistory = function() {
        if (historyDropdown) historyDropdown.style.display = 'none';
    };

    // -------------------------------------------------------------------------
    // 5. EXTENDED MULTIPLE PAYMENT MODE SYSTEM
    // -------------------------------------------------------------------------
    const paymentModeSelect = document.getElementById('paymentMode');
    const splitPaymentModal = document.getElementById('dhSplitPaymentModalBackdrop');
    const splitPaymentTbody = document.getElementById('splitPaymentTbody');
    const splitSummaryIndicator = document.getElementById('splitSummaryIndicator');
    const splitBreakupText = document.getElementById('splitBreakupText');
    const splitPaidBalanceText = document.getElementById('splitPaidBalanceText');

    window.handlePaymentModeSelectChange = function() {
        const mode = paymentModeSelect.value;
        if (mode === 'multiple' || mode === 'split') {
            openSplitPaymentModal();
        } else {
            splitSummaryIndicator.style.display = 'none';
            updateCartFooterTotals();
        }
    };

    window.openSplitPaymentModal = function() {
        paymentModeSelect.value = 'multiple';
        const netPayable = getCurrentNetPayable();

        if (!splitRows.length) {
            splitRows = [
                { mode: 'Cash', amount: Math.round(netPayable * 0.5 * 100) / 100 },
                { mode: 'UPI', amount: Math.round((netPayable - (Math.round(netPayable * 0.5 * 100) / 100)) * 100) / 100 }
            ];
        }

        renderSplitPaymentRows();
        updateSplitModalSummary();
        splitPaymentModal.style.display = 'flex';
    };

    window.closeSplitPaymentModal = function() {
        splitPaymentModal.style.display = 'none';
    };

    window.addSplitPaymentRow = function(defaultMode = 'UPI', defaultAmt = 0) {
        splitRows.push({ mode: defaultMode, amount: defaultAmt });
        renderSplitPaymentRows();
        updateSplitModalSummary();
    };

    window.removeSplitPaymentRow = function(index) {
        if (splitRows.length <= 1) {
            showDavahomeToast('warning', 'Multiple Payment Requirement', 'At least one payment row is required.');
            return;
        }
        splitRows.splice(index, 1);
        renderSplitPaymentRows();
        updateSplitModalSummary();
    };

    function renderSplitPaymentRows() {
        splitPaymentTbody.innerHTML = '';
        splitRows.forEach((row, index) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select class="dh-pos-input fw-bold border-success py-0" style="height:26px;" onchange="updateSplitRowMode(${index}, this.value)">
                        <option value="Cash" ${row.mode === 'Cash' ? 'selected' : ''}>Cash</option>
                        <option value="UPI" ${row.mode === 'UPI' ? 'selected' : ''}>UPI</option>
                        <option value="Credit Card" ${row.mode === 'Credit Card' ? 'selected' : ''}>Credit Card</option>
                        <option value="Debit Card" ${row.mode === 'Debit Card' ? 'selected' : ''}>Debit Card</option>
                        <option value="Other" ${row.mode === 'Other' ? 'selected' : ''}>Other</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" class="dh-pos-input text-end font-monospace fw-bold py-0" style="height:26px;" value="${row.amount}" oninput="updateSplitRowAmount(${index}, this.value)">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-link text-danger p-0 border-0" onclick="removeSplitPaymentRow(${index})"><i class="bi bi-trash-fill fs-6"></i></button>
                </td>
            `;
            splitPaymentTbody.appendChild(tr);
        });
    }

    window.updateSplitRowMode = function(index, val) {
        splitRows[index].mode = val;
        updateSplitModalSummary();
    };

    window.updateSplitRowAmount = function(index, val) {
        splitRows[index].amount = parseFloat(val) || 0;
        updateSplitModalSummary();
    };

    function getCurrentNetPayable() {
        let total = 0;
        cartItems.forEach(item => {
            const packUnits = parseInt(item.units_per_pack, 10) || parseUnitCountFromPack(item.pack_size) || 1;
            const packPriceVal = parseFloat(item.pack_price || item.price) || 0;
            const unitPrice = packPriceVal / packUnits;
            const discPct = parseFloat(item.disc_percent) || 0;
            total += (unitPrice * item.qty) * (1 - (discPct / 100));
        });
        return Math.round(total);
    }

    function getMergedSplitRows() {
        const merged = {};
        splitRows.forEach(r => {
            const m = r.mode || 'Cash';
            const a = parseFloat(r.amount) || 0;
            if (a > 0) {
                merged[m] = (merged[m] || 0) + a;
            }
        });

        const result = [];
        for (const m in merged) {
            result.push({ mode: m, amount: merged[m] });
        }
        return result;
    }

    function updateSplitModalSummary() {
        const netPayable = getCurrentNetPayable();
        let totalPaid = 0;
        splitRows.forEach(r => {
            totalPaid += (parseFloat(r.amount) || 0);
        });

        const balance = netPayable - totalPaid;

        document.getElementById('modalSplitNetPayable').innerText = '₹ ' + netPayable.toFixed(2);
        document.getElementById('modalSplitTotalPaid').innerText = '₹ ' + totalPaid.toFixed(2);

        const lblEl = document.getElementById('modalSplitBalanceLabel');
        const amtEl = document.getElementById('modalSplitBalanceAmount');

        if (balance > 0.01) {
            lblEl.innerText = 'BALANCE DUE:';
            lblEl.className = 'fw-bold text-danger';
            amtEl.innerText = '₹ ' + balance.toFixed(2);
            amtEl.className = 'fs-6 text-danger fw-bold';
        } else if (Math.abs(balance) <= 0.01) {
            lblEl.innerText = 'BALANCE:';
            lblEl.className = 'fw-bold text-success';
            amtEl.innerText = '₹ 0.00';
            amtEl.className = 'fs-6 text-success fw-bold';
        } else {
            const change = Math.abs(balance);
            lblEl.innerText = 'CHANGE / RETURN:';
            lblEl.className = 'fw-bold text-warning-emphasis';
            amtEl.innerText = '₹ ' + change.toFixed(2);
            amtEl.className = 'fs-6 text-success fw-bold';
        }
    }

    window.confirmSplitPaymentModal = function() {
        const netPayable = getCurrentNetPayable();
        const merged = getMergedSplitRows();
        
        let totalPaid = 0;
        merged.forEach(m => { totalPaid += m.amount; });

        if (totalPaid < (netPayable - 0.05)) {
            const due = (netPayable - totalPaid).toFixed(2);
            showDavahomeToast('error', 'Underpayment Error', `Total Paid: ₹ ${totalPaid.toFixed(2)} | Net Payable: ₹ ${netPayable.toFixed(2)} | Balance Due: ₹ ${due}`);
            return;
        }

        closeSplitPaymentModal();

        // Update multiple summary indicator on main footer
        paymentModeSelect.value = 'multiple';
        splitSummaryIndicator.style.display = 'block';

        const breakupStr = merged.map(m => `${m.mode} ₹${m.amount.toFixed(0)}`).join(' | ');
        const bal = (netPayable - totalPaid);
        const balStr = bal > 0 ? `Bal: ₹${bal.toFixed(0)}` : (bal < 0 ? `Change: ₹${Math.abs(bal).toFixed(0)}` : 'Bal: ₹0');

        splitBreakupText.innerText = breakupStr;
        splitPaidBalanceText.innerText = `Paid: ₹${totalPaid.toFixed(0)} | ${balStr}`;
    };

    function showBox(box) {
        if (!box) return;
        box.style.setProperty('display', 'block', 'important');
        box.style.setProperty('visibility', 'visible', 'important');
        box.style.setProperty('opacity', '1', 'important');
    }

    function hideBox(box) {
        if (!box) return;
        box.style.setProperty('display', 'none', 'important');
        box.innerHTML = '';
    }

    document.addEventListener('click', function(e) {
        if (productInput && !productInput.contains(e.target) && !medicineBox.contains(e.target)) hideBox(medicineBox);
        if (customerNameInput && customerNameBox && !customerNameInput.contains(e.target) && !customerNameBox.contains(e.target)) hideBox(customerNameBox);
        if (mobileInput && mobileBox && !mobileInput.contains(e.target) && !mobileBox.contains(e.target)) hideBox(mobileBox);
        if (doctorInput && doctorBox && !doctorInput.contains(e.target) && !doctorBox.contains(e.target)) hideBox(doctorBox);
        if (historyDropdown && !historyDropdown.contains(e.target) && !e.target.closest('#btnCustomerHistory')) hideCustomerHistory();
    });

    // -------------------------------------------------------------------------
    // 6. ADD TO CART WITH STRICT STOCK VALIDATION & SAME BATCH MERGING
    // -------------------------------------------------------------------------
    window.addCurrentProductToCart = function() {
        if (!selectedProductObj || !selectedBatchObj) return;

        const unitsPerPack = parseInt(selectedProductObj.units_per_pack, 10) || parseUnitCountFromPack(selectedProductObj.pack_size);
        const qty = parseInt(quantityInput.value) || unitsPerPack;
        
        const availableStock = parseInt(selectedBatchObj.stock_qty || 0, 10);
        const existingIndex = cartItems.findIndex(i => i.product_id === selectedProductObj.id && i.batch_id === selectedBatchObj.id);
        const currentCartQty = existingIndex !== -1 ? cartItems[existingIndex].qty : 0;
        const totalRequestedUnits = currentCartQty + qty;

        // STRICT FRONTEND STOCK VALIDATION WITH DAVAHOME ERROR TOAST
        if (availableStock > 0 && totalRequestedUnits > availableStock) {
            showDavahomeToast('error', 'Insufficient Stock', `Available: ${availableStock} units | Requested: ${totalRequestedUnits} units for ${selectedProductObj.name || selectedProductObj.product_name}`);
            return;
        }

        const packMRP = parseFloat(selectedBatchObj.mrp) || 0;
        const packPrice = parseFloat(selectedBatchObj.price || selectedBatchObj.mrp) || packMRP;
        
        const discPercent = parseFloat(selectedBatchObj.discount_percent || selectedProductObj.discount_percent || selectedProductObj.disc_percent || 0) || 0;
        const gstRate = parseFloat(selectedProductObj.gst_rate) || 12;
        const displayExp = formatExpiryMMYY(selectedBatchObj.expiry || selectedBatchObj.expiry_date);
        const displayPack = formatPackDisplay(selectedProductObj.pack_size, selectedProductObj.composition);

        // SAME BATCH MERGE RULE: Merge individual unit count quantities
        if (existingIndex !== -1) {
            cartItems[existingIndex].qty += qty;
        } else {
            cartItems.push({
                product_id: selectedProductObj.id,
                product_code: selectedProductObj.product_code || ('PRD-' + selectedProductObj.id),
                name: selectedProductObj.product_name || selectedProductObj.name,
                composition: selectedProductObj.composition || '',
                pack_size: displayPack,
                units_per_pack: unitsPerPack,
                batch_id: selectedBatchObj.id,
                batch_no: selectedBatchObj.batch_no,
                location: selectedBatchObj.location || selectedProductObj.location || 'Rack-1',
                expiry: displayExp,
                pack_mrp: packMRP,
                pack_price: packPrice,
                mrp: packMRP,
                price: packPrice,
                qty: qty,
                disc_percent: discPercent,
                gst_rate: gstRate,
                drug_class: selectedProductObj.drug_class || selectedProductObj.schedule || 'OTC',
            });
        }

        renderCart();

        resetProductSelectionState();

        if (productInput) {
            productInput.value = '';
            hideBox(medicineBox);
            setTimeout(() => {
                productInput.focus();
                productInput.select();
            }, 50);
        }
    };

    function renderCart() {
        const tbody = document.getElementById('saleItemsTbody');
        const watermarkEl = document.getElementById('saleInvoiceWatermark');
        tbody.innerHTML = '';

        if (!cartItems.length) {
            if (watermarkEl) watermarkEl.style.display = 'flex';
            tbody.innerHTML = `
                <tr id="emptyCartRow" style="background: transparent !important; border: none !important;">
                    <td colspan="16" class="text-center py-5 text-muted border-0" style="background: transparent !important; background-color: transparent !important;">
                        <span class="fw-bold d-block text-dark opacity-75" style="font-size: 13px;">No medicines added to sale bill.</span>
                        <span class="extra-small text-muted">Type in product search bar above to start billing.</span>
                    </td>
                </tr>
            `;
            updateFooter(0, 0, 0);
            return;
        }

        if (watermarkEl) watermarkEl.style.display = 'none';

        let totalQty = 0;
        let grandTotal = 0;

        cartItems.forEach((item, index) => {
            const packUnits = parseInt(item.units_per_pack, 10) || parseUnitCountFromPack(item.pack_size) || 1;
            const packMrpVal = parseFloat(item.pack_mrp || item.mrp) || 0;
            const packPriceVal = parseFloat(item.pack_price || item.price) || 0;

            const unitMrp = packMrpVal / packUnits;
            const unitPrice = packPriceVal / packUnits;
            const discPct = parseFloat(item.disc_percent) || 0;
            const discountedUnitPrice = unitPrice * (1 - (discPct / 100));

            const lineAmount = discountedUnitPrice * item.qty;

            totalQty += item.qty;
            grandTotal += lineAmount;

            let drugBadgeCart = '';
            const dcCart = (item.drug_class || 'OTC').toUpperCase();
            if (dcCart === 'H1') {
                drugBadgeCart = `<div style="margin-top: 2px;"><span class="badge" style="color: #DC2626; font-weight: 700; background: #FEF2F2; border: 1px solid #FCA5A5; border-radius: 5px; padding: 2px 6px; font-size: 10px; display: inline-block;">🔴 H1 • PRESCRIPTION REQUIRED</span></div>`;
            } else if (dcCart === 'H') {
                drugBadgeCart = `<div style="margin-top: 2px;"><span class="badge" style="color: #D97706; font-weight: 700; background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 5px; padding: 2px 6px; font-size: 10px; display: inline-block;">H • PRESCRIPTION</span></div>`;
            } else if (dcCart === 'X') {
                drugBadgeCart = `<div style="margin-top: 2px;"><span class="badge" style="color: #7C2D12; font-weight: 700; background: #FFEDD5; border: 1px solid #FDBA74; border-radius: 5px; padding: 2px 6px; font-size: 10px; display: inline-block;">X • PRESCRIPTION REQUIRED</span></div>`;
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center font-monospace">${index + 1}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-link text-danger p-0 border-0" onclick="removeItem(${index})"><i class="bi bi-trash-fill fs-6"></i></button>
                </td>
                <td class="font-monospace extra-small text-dark fw-bold">${item.product_code}</td>
                <td>
                    <strong class="text-dark d-block">${item.name}</strong>
                    ${drugBadgeCart}
                </td>
                <td class="extra-small text-muted">${item.composition}</td>
                <td class="extra-small fw-bold text-success">${item.pack_size}</td>
                <td class="font-monospace fw-bold text-success">${item.batch_no}</td>
                <td class="extra-small">${item.location}</td>
                <td class="font-monospace extra-small fw-bold">${item.expiry}</td>
                <td class="text-end font-monospace">₹ ${unitMrp.toFixed(2)}</td>
                <td class="text-center">
                    <input type="number" class="dh-pos-input text-center font-monospace fw-bold p-0" style="width:65px; height:24px; margin:auto;" value="${item.qty}" min="1" onchange="updateQty(${index}, this.value)">
                </td>
                <td class="text-end font-monospace text-muted">${discPct.toFixed(2)}%</td>
                <td class="text-end font-monospace text-success fw-bold">₹ ${discountedUnitPrice.toFixed(2)}</td>
                <td class="text-end font-monospace">${item.gst_rate}%</td>
                <td class="text-end font-monospace fw-bold text-dark">₹ ${lineAmount.toFixed(2)}</td>
            `;
            tbody.appendChild(tr);
        });

        updateFooter(cartItems.length, totalQty, grandTotal);
    }

    function updateCartFooterTotals() {
        let count = cartItems.length;
        let qty = 0;
        let grandTotal = 0;

        cartItems.forEach(item => {
            const packUnits = parseInt(item.units_per_pack, 10) || parseUnitCountFromPack(item.pack_size) || 1;
            const packPriceVal = parseFloat(item.pack_price || item.price) || 0;
            const unitPrice = packPriceVal / packUnits;
            const discPct = parseFloat(item.disc_percent) || 0;
            const discountedUnitPrice = unitPrice * (1 - (discPct / 100));

            qty += item.qty;
            grandTotal += (discountedUnitPrice * item.qty);
        });

        updateFooter(count, qty, grandTotal);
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

    // -------------------------------------------------------------------------
    // CUSTOMER FOLLOW-UP REMINDER CONTROLLER & DUE DATE CALCULATOR
    // -------------------------------------------------------------------------
    window.toggleReminderState = function() {
        const chk = document.getElementById('chkSetReminder');
        const lbl = document.getElementById('lblReminderToggle');
        const box = document.getElementById('reminderDaysBox');
        const txt = document.getElementById('txtReminderDays');
        if (chk && chk.checked) {
            if (lbl) { lbl.innerText = 'ON'; lbl.className = 'fw-bold font-monospace text-success extra-small'; }
            if (box) box.style.opacity = '1';
            if (txt) txt.focus();
        } else {
            if (lbl) { lbl.innerText = 'OFF'; lbl.className = 'fw-bold font-monospace text-secondary extra-small'; }
            if (box) box.style.opacity = '0.4';
            if (txt) { txt.value = ''; txt.classList.remove('border-danger'); }
            updateReminderDueDate();
        }
    };

    window.onReminderDaysManualChange = function() {
        updateReminderDueDate();
    };

    function updateReminderDueDate() {
        const txt = document.getElementById('txtReminderDays');
        const lbl = document.getElementById('lblReminderDueDate');
        if (!txt || !lbl) return;

        const val = txt.value.trim();
        if (!val) {
            lbl.innerText = '--/--/----';
            lbl.className = 'text-secondary';
            return;
        }

        let days = parseInt(val, 10);
        if (isNaN(days) || days < 1) {
            lbl.innerText = '--/--/----';
            lbl.className = 'text-danger';
            return;
        }
        if (days > 365) {
            days = 365;
            txt.value = 365;
        }

        txt.classList.remove('border-danger');

        const today = new Date();
        today.setDate(today.getDate() + days);

        const dd = String(today.getDate()).padStart(2, '0');
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const yyyy = today.getFullYear();

        lbl.innerText = `${dd}/${mm}/${yyyy}`;
        lbl.className = 'text-success';
    }

    window.clearCart = function() {
        cartItems = [];
        renderCart();
        const chkRem = document.getElementById('chkSetReminder');
        if (chkRem) chkRem.checked = false;
        // Fetch unique new invoice number from server
        fetch("{{ route('sale-invoice.api.next-number') }}", { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                if (data && data.success && data.invoice_number) {
                    const invInput = document.getElementById('saleInvoiceNumberInput');
                    if (invInput) invInput.value = data.invoice_number;
                }
            })
            .catch(err => console.error('Next invoice number fetch error:', err));

        toggleReminderState();

        if (customerNameInput) { customerNameInput.value = ''; customerNameInput.classList.remove('border-danger'); }
        if (mobileInput) { mobileInput.value = ''; mobileInput.classList.remove('border-danger'); }
        const docNameEl = document.getElementById('doctorName');
        if (docNameEl) { docNameEl.value = ''; docNameEl.classList.remove('border-danger'); }
        if (document.getElementById('doctorRegNo')) document.getElementById('doctorRegNo').value = '';
        selectedCustomerId = null;
        selectedCustomerObj = null;
        splitRows = [];
        if (paymentModeSelect) paymentModeSelect.value = 'cash';
        if (splitSummaryIndicator) splitSummaryIndicator.style.display = 'none';
        resetProductSelectionState();
        hideCustomerHistory();
    };

    function updateLiveClock() {
        const now = new Date();
        const dd = String(now.getDate()).padStart(2, '0');
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const yyyy = now.getFullYear();

        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        const hh = String(hours).padStart(2, '0');

        const formattedDateTime = `${dd}/${mm}/${yyyy} ${hh}:${minutes}:${seconds} ${ampm}`;
        const clockEl = document.getElementById('saleDateTimeInput');
        if (clockEl) clockEl.value = formattedDateTime;
    }

    setInterval(updateLiveClock, 1000);
    updateLiveClock();

    function updateFooter(count, qty, total) {
        document.getElementById('footerItemCount').innerText = count;
        document.getElementById('footerTotalQty').innerText = qty;

        let totalMrp = 0;
        let totalDiscountAmt = 0;

        cartItems.forEach(item => {
            const itemQty = parseInt(item.qty, 10) || 0;
            const packUnits = parseInt(item.units_per_pack, 10) || parseUnitCountFromPack(item.pack_size) || 1;
            const packMrpVal = parseFloat(item.pack_mrp || item.mrp) || 0;
            const packPriceVal = parseFloat(item.pack_price || item.price) || 0;

            const unitMrp = packMrpVal / packUnits;
            const unitPrice = packPriceVal / packUnits;
            const discPct = parseFloat(item.disc_percent) || 0;
            const discountedUnitPrice = unitPrice * (1 - (discPct / 100));

            const itemMrpTotal = unitMrp * itemQty;
            const lineAmount = discountedUnitPrice * itemQty;
            const itemDiscVal = Math.max(0, itemMrpTotal - lineAmount);

            totalMrp += itemMrpTotal;
            totalDiscountAmt += itemDiscVal;
        });

        const totalDiscountPct = totalMrp > 0 ? ((totalDiscountAmt / totalMrp) * 100) : 0;

        const mrpEl = document.getElementById('footerTotalMrp');
        if (mrpEl) mrpEl.innerText = '₹ ' + totalMrp.toFixed(2);

        const discEl = document.getElementById('footerTotalDiscount');
        if (discEl) discEl.innerText = '₹ ' + totalDiscountAmt.toFixed(2);

        const mrpDiscPctEl = document.getElementById('footerMrpDiscountPercent');
        if (mrpDiscPctEl) mrpDiscPctEl.innerText = totalDiscountPct.toFixed(2) + '%';

        const discPctInput = document.getElementById('billDiscountPercent');
        if (discPctInput) discPctInput.value = totalDiscountPct > 0 ? totalDiscountPct.toFixed(2) : '0';

        // AUTHORITATIVE SINGLE ROUND-OFF / ADJUSTMENT CALCULATION
        const preRoundTotal = parseFloat(total) || 0;
        const roundedNetPayable = count > 0 ? Math.round(preRoundTotal) : 0;
        const roundAdjustment = count > 0 ? (roundedNetPayable - preRoundTotal) : 0;

        let adjDisplayStr = '₹ 0.00';
        if (count > 0 && Math.abs(roundAdjustment) > 0.001) {
            if (roundAdjustment > 0) {
                adjDisplayStr = '+₹ ' + Math.abs(roundAdjustment).toFixed(2);
            } else {
                adjDisplayStr = '-₹ ' + Math.abs(roundAdjustment).toFixed(2);
            }
        }

        const adjEl = document.getElementById('footerAdjustment');
        if (adjEl) adjEl.innerText = adjDisplayStr;

        const netEl = document.getElementById('footerNetPayable');
        if (netEl) netEl.innerText = '₹ ' + roundedNetPayable.toFixed(2);
    }

    // MANUAL BILL DISCOUNT OVERRIDE IS LOCKED/READ-ONLY
    window.onBillDiscountPercentInput = function() {};
    window.onBillDiscountAmountInput = function() {};

    // INLINE VALIDATION HELPER ENGINE
    function showInlineFieldError(inputEl, errorEl, message) {
        if (!inputEl) return;
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.style.display = 'block';
        }
        inputEl.classList.add('border-danger');
        inputEl.style.backgroundColor = '#fef2f2';
        inputEl.setAttribute('aria-invalid', 'true');
    }

    function clearInlineFieldError(inputEl, errorEl) {
        if (!inputEl) return;
        if (errorEl) {
            errorEl.style.display = 'none';
        }
        inputEl.classList.remove('border-danger');
        inputEl.style.backgroundColor = '';
        inputEl.setAttribute('aria-invalid', 'false');
    }

    // Dynamic error clearing on user input
    ['input', 'keyup', 'change'].forEach(evt => {
        document.addEventListener(evt, function(e) {
            const t = e.target;
            if (!t) return;
            if (t.id === 'doctorName' && t.value.trim()) {
                clearInlineFieldError(t, document.getElementById('doctorNameError'));
            } else if ((t.id === 'saleCustomerName' || t.id === 'saleCustomerSearch') && t.value.trim()) {
                clearInlineFieldError(t, document.getElementById('customerNameError'));
            } else if (t.id === 'saleCustomerMobile') {
                const val = t.value.trim();
                const clean = val.replace(/\D/g, '');
                if (val && clean.length === 10 && val === clean) {
                    clearInlineFieldError(t, document.getElementById('customerMobileError'));
                }
            }
        });
    });

    // -------------------------------------------------------------------------
    // 7. SAVE BILL / COMPLETE PAYMENT WORKFLOW WITH LOADER & TOAST
    // -------------------------------------------------------------------------
    window.saveBill = function(status = 'Completed', isPrint = false) {
        const custNameEl = customerNameInput || document.getElementById('saleCustomerName') || document.getElementById('saleCustomerSearch');
        const custNameVal = custNameEl ? custNameEl.value.trim() : '';

        const mobileEl = mobileInput || document.getElementById('saleCustomerMobile');
        const mobileVal = mobileEl ? mobileEl.value.trim() : '';
        const cleanMobile = mobileVal.replace(/\D/g, '');

        const docNameEl = document.getElementById('doctorName');
        const docNameVal = docNameEl ? docNameEl.value.trim() : '';

        // Clear previous inline validation errors
        clearInlineFieldError(custNameEl, document.getElementById('customerNameError'));
        clearInlineFieldError(mobileEl, document.getElementById('customerMobileError'));
        clearInlineFieldError(docNameEl, document.getElementById('doctorNameError'));

        // STRICT MANDATORY FRONTEND FIELD VALIDATION IN EXACT SPECIFIED ORDER
        if (status !== 'Hold') {
            // 1. Customer Name Validation
            if (!custNameVal) {
                showInlineFieldError(custNameEl, document.getElementById('customerNameError'), 'Customer name is required.');
                if (custNameEl) {
                    custNameEl.focus();
                    custNameEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            // 2. Mobile Number Validation (Exactly 10 numeric digits)
            if (!mobileVal || cleanMobile.length !== 10 || mobileVal !== cleanMobile) {
                const msg = !mobileVal ? 'Mobile number is required.' : 'Please enter a valid 10-digit mobile number.';
                showInlineFieldError(mobileEl, document.getElementById('customerMobileError'), msg);
                if (mobileEl) {
                    mobileEl.focus();
                    mobileEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            // 3. Doctor Name Validation
            if (!docNameVal) {
                showInlineFieldError(docNameEl, document.getElementById('doctorNameError'), 'Doctor name is required.');
                if (docNameEl) {
                    docNameEl.focus();
                    docNameEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
        }

        // 4. Cart Items Validation
        if (!cartItems.length) {
            showDavahomeToast('warning', 'Cart Empty', 'Please add at least one medicine to the bill before saving.');
            return;
        }

        const modeVal = paymentModeSelect ? paymentModeSelect.value : 'cash';
        const isMultiple = (modeVal === 'multiple' || modeVal === 'split');
        const splitBreakup = isMultiple ? getMergedSplitRows() : null;

        if (status === 'Completed' && isMultiple) {
            const netPayable = getCurrentNetPayable();
            let totalPaid = 0;
            splitBreakup.forEach(m => { totalPaid += m.amount; });
            if (totalPaid < (netPayable - 0.05)) {
                const due = (netPayable - totalPaid).toFixed(2);
                showDavahomeToast('error', 'Underpayment Error', `Total Paid: ₹ ${totalPaid.toFixed(2)} | Net Payable: ₹ ${netPayable.toFixed(2)} | Balance Due: ₹ ${due}`);
                openSplitPaymentModal();
                return;
            }
        }

        const chkRem = document.getElementById('chkSetReminder');
        const txtRem = document.getElementById('txtReminderDays');

        const isReminderOn = chkRem ? chkRem.checked : false;
        const reminderDaysVal = txtRem ? txtRem.value.trim() : '';

        if (status === 'Completed' && isReminderOn) {
            const parsedDays = parseInt(reminderDaysVal, 10);
            if (!reminderDaysVal || isNaN(parsedDays) || parsedDays < 1 || parsedDays > 365) {
                showDavahomeToast('error', 'Validation Error', 'Please enter reminder days.');
                if (txtRem) {
                    txtRem.classList.add('border-danger');
                    txtRem.focus();
                }
                return;
            } else if (txtRem) {
                txtRem.classList.remove('border-danger');
            }
        }

        const payload = {
            _token: '{{ csrf_token() }}',
            customer_id: selectedCustomerId,
            customer_name: customerNameInput ? customerNameInput.value.trim() : '',
            customer_phone: mobileInput ? mobileInput.value.trim() : '',
            set_reminder: isReminderOn,
            reminder_days: isReminderOn ? (parseInt(reminderDaysVal, 10) || null) : null,
            doctor_name: document.getElementById('doctorName')?.value.trim() || '',
            doctor_reg_no: document.getElementById('doctorRegNo')?.value.trim() || '',
            remarks: '',
            payment_method: isMultiple ? 'split' : modeVal,
            payment_details: splitBreakup,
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

        const targetRoute = status === 'Hold' ? '/sale-invoice/hold' : '/sale-invoice/store';

        let loaderMsg = 'Saving bill...';
        if (status === 'Hold') loaderMsg = 'Holding bill...';
        else if (isPrint) loaderMsg = 'Saving & preparing print...';

        showDavahomeLoader(loaderMsg, 'Please wait');

        // Disable buttons to prevent double-submission
        const btnSave = document.getElementById('btnSaveBill');
        const btnHold = document.getElementById('btnHoldBill');
        const btnPrint = document.getElementById('btnSavePrint');
        const btnPay = document.getElementById('btnCompletePayment');

        if (btnSave) btnSave.disabled = true;
        if (btnHold) btnHold.disabled = true;
        if (btnPrint) btnPrint.disabled = true;
        if (btnPay) btnPay.disabled = true;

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
            hideDavahomeLoader();
            if (data.success) {
                const billNum = data.bill_no || data.bill_number;
                if (status === 'Hold') {
                    showDavahomeToast('info', 'Bill Held', `✓ Bill ${billNum} put on hold.`);
                } else {
                    showDavahomeToast('success', 'Bill Saved Successfully', `✓ Bill ${billNum} saved successfully`);
                    showPostBillWhatsAppModal(data);
                }

                clearCart();

                if (isPrint && data.bill_id) {
                    window.open('/billing/show/' + data.bill_id, '_blank');
                }
            } else {
                showDavahomeToast('error', 'Billing Exception', data.message || 'Unable to save bill.');
            }
        })
        .catch(err => {
            hideDavahomeLoader();
            showDavahomeToast('error', 'Server Error', err.message || 'Server error saving bill.');
        })
        .finally(() => {
            hideDavahomeLoader();
            if (btnSave) btnSave.disabled = false;
            if (btnHold) btnHold.disabled = false;
            if (btnPrint) btnPrint.disabled = false;
            if (btnPay) btnPay.disabled = false;
        });
    };

    // -------------------------------------------------------------------------
    // SALES NAVIGATION & UNSAVED BILL PROTECTION HANDLERS
    // -------------------------------------------------------------------------
    window.handleSalesNavClick = function(e) {
        if (e) e.preventDefault();
        if (typeof cartItems !== 'undefined' && cartItems.length > 0) {
            showUnsavedSaleModal();
        } else {
            window.location.href = "{{ route('billing.history') }}";
        }
    };

    window.showUnsavedSaleModal = function() {
        const modal = document.getElementById('unsavedSaleModal');
        if (modal) modal.style.display = 'flex';
    };

    window.closeUnsavedSaleModal = function() {
        const modal = document.getElementById('unsavedSaleModal');
        if (modal) modal.style.display = 'none';
    };

    window.confirmLeaveUnsavedSale = function() {
        closeUnsavedSaleModal();
        cartItems = [];
        window.location.href = "{{ route('billing.history') }}";
    };

    // FRESH BILL RESET HANDLER ON ?fresh=1 PARAMETER
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('fresh')) {
        cartItems = [];
        if (customerNameInput) customerNameInput.value = '';
        if (mobileInput) mobileInput.value = '';
        if (document.getElementById('doctorName')) document.getElementById('doctorName').value = '';
        if (document.getElementById('doctorRegNo')) document.getElementById('doctorRegNo').value = '';
        if (productInput) productInput.value = '';
        resetProductSelectionState();
        renderCart();
        window.history.replaceState({}, '', '{{ route("sale-invoice.index") }}');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'F10') {
            e.preventDefault();
            saveBill('Completed', false);
        } else if (e.key === 'F12') {
            e.preventDefault();
            saveBill('Completed', true);
        }
    });

});

let currentWaUrl = null;
let currentPrintUrl = null;

function showPostBillWhatsAppModal(data) {
    const phone = data.customer_phone || '';
    const normPhone = normalizeIndianPhone(phone);
    
    document.getElementById('postBillModalInvNo').innerText = data.bill_no || data.bill_number || '';
    document.getElementById('postBillModalAmount').innerText = '₹' + parseFloat(data.net_amount || data.total_amount || 0).toFixed(2);
    
    currentPrintUrl = data.print_url || (`/billing/${data.bill_id}/print`);
    
    const alertEl = document.getElementById('postBillModalAlertMsg');
    const footerEl = document.getElementById('postBillModalFooter');
    
    if (normPhone) {
        alertEl.classList.add('d-none');
        const custName = data.customer_name || 'Valued Customer';
        const invNo = data.bill_no || data.bill_number;
        const amt = parseFloat(data.net_amount || data.total_amount || 0).toFixed(2);
        const text = encodeURIComponent(`Hello ${custName},\nThank you for shopping with DavaHome.\n\nInvoice No: ${invNo}\nAmount: ₹${amt}\n\nPlease find your invoice.\n\nThank you,\nDavaHome – The Generic Pharmacy`);
        currentWaUrl = `https://web.whatsapp.com/send?phone=${normPhone}&text=${text}`;
        
        footerEl.innerHTML = `
            <button type="button" class="btn btn-success fw-bold px-3 btn-sm me-2" onclick="handleWhatsAppModalYes()">
                <i class="bi bi-whatsapp me-1"></i> Yes, Send on WhatsApp
            </button>
            <button type="button" class="btn btn-secondary fw-bold px-3 btn-sm" data-bs-dismiss="modal">
                No, Continue
            </button>
        `;
    } else {
        alertEl.classList.remove('d-none');
        alertEl.innerText = "Customer mobile number not available";
        footerEl.innerHTML = `
            <button type="button" class="btn btn-secondary fw-bold px-4 btn-sm" data-bs-dismiss="modal">
                Continue
            </button>
        `;
    }
    
    const modal = new bootstrap.Modal(document.getElementById('postBillWhatsAppModal'));
    modal.show();
}

function handleWhatsAppModalYes() {
    const modalEl = document.getElementById('postBillWhatsAppModal');
    const modalInstance = bootstrap.Modal.getInstance(modalEl);
    if (modalInstance) modalInstance.hide();
    
    if (currentWaUrl) {
        window.open(currentWaUrl, '_blank');
    }
    if (currentPrintUrl) {
        window.open(currentPrintUrl, '_blank');
    }
    
    alert('WhatsApp chat opened. Attach the invoice PDF and send.');
}

function normalizeIndianPhone(phone) {
    if (!phone) return null;
    let digits = phone.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = digits.substring(1);
    if (digits.length === 10) return '91' + digits;
    if (digits.length === 12 && digits.startsWith('91')) return digits;
    return null;
}
</script>

<!-- POST-BILL WHATSAPP MODAL -->
<div class="modal fade" id="postBillWhatsAppModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-success text-white py-2.5">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-check-circle-fill me-2"></i> Invoice Saved Successfully
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <span class="badge bg-success-subtle text-success fs-2 p-3 rounded-circle border border-success-subtle">
                        <i class="bi bi-whatsapp"></i>
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-2">Would you like to send this invoice to the customer on WhatsApp?</h5>
                <p class="text-muted small mb-3">
                    Invoice: <strong class="font-monospace text-dark" id="postBillModalInvNo"></strong> | 
                    Amount: <strong class="text-success fw-bold" id="postBillModalAmount"></strong>
                </p>
                <div id="postBillModalAlertMsg" class="alert alert-warning py-2 small d-none">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Customer mobile number not available
                </div>
            </div>
            <div class="modal-footer bg-light justify-content-center py-2.5" id="postBillModalFooter">
            </div>
        </div>
    </div>
</div>
@endpush
