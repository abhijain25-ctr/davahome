@extends('layouts.admin')

@section('title', 'New Supplier Purchase Entry - DAVAHOME Admin')

@section('content')
<style>
.pur-workspace-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.pur-table th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 8px 5px !important;
    vertical-align: middle;
}

.pur-table td {
    padding: 5px 5px !important;
    vertical-align: middle;
    font-size: 0.80rem;
}

.pur-input-sm {
    font-family: monospace;
    font-size: 0.82rem;
    padding: 3px 5px;
    height: 28px;
}

.search-results-dropdown {
    position: absolute;
    top: calc(100% + 2px);
    left: 0;
    width: 100%;
    max-height: 280px;
    overflow-y: auto;
    z-index: 99999;
}
.search-results-dropdown .dropdown-item-hover:hover {
    background-color: #f1f5f9;
    cursor: pointer;
}
.search-results-dropdown .autocomplete-item-active {
    background-color: #F0FDF4 !important;
    border-left: 4px solid #16833B !important;
    color: #16833B !important;
}
.search-results-dropdown .autocomplete-item-active strong {
    color: #16833B !important;
}

@media print {
    .pur-fixed-footer {
        display: none !important;
    }
    .pur-print-summary {
        display: block !important;
    }
}
</style>

<div class="container-fluid p-0" style="padding-bottom: 110px !important;">

    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-cart-plus-fill text-success me-2"></i> NEW SUPPLIER PURCHASE ENTRY
                </h4>
                <p class="text-muted small mb-0">Admin Procurement & Inward Stock Receiving Terminal</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchase.history') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                <i class="bi bi-clock-history me-1"></i> Purchase History
            </a>
            <a href="{{ route('purchase.index') }}" class="btn btn-outline-dark btn-sm fw-bold px-3">
                <i class="bi bi-x-circle me-1"></i> Cancel
            </a>
        </div>
    </div>

    <!-- MAIN PURCHASE ENTRY FORM -->
    <form action="{{ route('purchase.store') }}" method="POST" id="purchaseEntryForm" onsubmit="return validatePurchaseForm(event)">
        @csrf
        <input type="hidden" name="status" id="purchaseStatusInput" value="POSTED">

        <!-- 1. SUPPLIER & INVOICE DETAILS CARD -->
        <div class="pur-workspace-card p-3 mb-3">
            <div class="row g-2 align-items-end">
                
                <!-- INTERNAL PURCHASE ORDER NO -->
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Internal Purchase No.</label>
                    <input type="text" class="form-control form-control-sm font-monospace fw-bold bg-light" name="purchase_no" value="{{ $currentPurchaseNo }}" readonly>
                </div>

                <!-- DISTRIBUTOR / SUPPLIER LIVE AUTOCOMPLETE SEARCH -->
                <div class="col-md-4 position-relative">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label extra-small fw-bold text-muted uppercase mb-0"><i class="bi bi-building me-1 text-primary"></i> Distributor / Supplier Name *</label>
                        <button type="button" class="btn btn-link p-0 text-success text-decoration-none extra-small fw-bold" onclick="openNewSupplierModal()">
                            + Add New Distributor
                        </button>
                    </div>
                    <input type="hidden" name="supplier_id" id="supplier_id" required>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-primary"><i class="bi bi-search"></i></span>
                        <input type="text" id="distributorSearchInput" class="form-control form-control-sm fw-bold" placeholder="Type distributor name, GSTIN or phone..." autocomplete="off" required>
                    </div>
                    <div id="distributor_suggestions_box" class="search-results-dropdown d-none shadow-lg border border-primary rounded-3 bg-white"></div>
                </div>

                <!-- SUPPLIER GSTIN -->
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Supplier GSTIN *</label>
                    <input type="text" id="supplierGstinInput" class="form-control form-control-sm font-monospace fw-bold" placeholder="e.g. 08AAAAA0000A1Z5" required>
                </div>

                <!-- SUPPLIER INVOICE NO -->
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Supplier Invoice No. *</label>
                    <input type="text" class="form-control form-control-sm font-monospace fw-bold" name="invoice_no" placeholder="e.g. ABC/INV/2026/145" required autocomplete="off">
                </div>

                <!-- SUPPLIER INVOICE DATE -->
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Supplier Invoice Date *</label>
                    <input type="date" class="form-control form-control-sm fw-bold" name="invoice_date" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <!-- SECONDARY ROW: LOCATION & PAYMENT MODE -->
            <div class="row g-2 align-items-center mt-2 pt-2 border-top">
                <div class="col-md-3">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Receiving Location</label>
                    <select class="form-select form-select-sm fw-bold" name="receiving_location">
                        <option value="Central Warehouse">Central Warehouse (Primary)</option>
                        <option value="DAVAHOME Udaipur Outlet">DAVAHOME Udaipur Outlet</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label extra-small fw-bold text-muted uppercase mb-1">Payment Mode / Credit Terms</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-wallet2"></i></span>
                        <input type="text" id="dispHeaderPayMode" class="form-control form-control-sm fw-bold bg-light" value="Credit (Outstanding Supplier Payable)" readonly>
                    </div>
                </div>
                <div class="col-md-5 text-end">
                    <span class="text-muted extra-small">Supply Type: <strong id="supplyTypeBadge" class="text-primary font-monospace">Intra-State (CGST + SGST)</strong></span>
                </div>
            </div>
        </div>

        <!-- 2. PRODUCT LIVE SEARCH BAR -->
        <div class="pur-workspace-card p-2 mb-3">
            <div class="input-group input-group-sm position-relative">
                <span class="input-group-text bg-success text-white fw-bold"><i class="bi bi-search me-1"></i> SEARCH PRODUCT MASTER</span>
                <input type="text" id="purMedSearchInput" class="form-control form-control-sm fw-bold" placeholder="Type Medicine / Product Name, Salt, Code..." autocomplete="off">
                <div id="pur_med_suggestions_box" class="search-results-dropdown d-none shadow-lg border border-success rounded-3 bg-white"></div>
            </div>
        </div>

        <!-- 3. PURCHASE ITEM TABLE (EXACT 12 COLUMNS) -->
        <div class="pur-workspace-card overflow-hidden mb-3">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle pur-table mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 4%;">SR. NO.</th>
                            <th style="width: 25%;">ITEM NAME</th>
                            <th style="width: 11%;">BATCH</th>
                            <th style="width: 8%; text-align: center;">EXPIRY</th>
                            <th class="text-end" style="width: 7%;">MRP</th>
                            <th class="text-end" style="width: 7%;">PTR</th>
                            <th class="text-end" style="width: 7%;">D. PRICE</th>
                            <th class="text-center" style="width: 6%;">QUANTITY</th>
                            <th class="text-center" style="width: 5%;">FREE</th>
                            <th class="text-end" style="width: 8%;">TAXABLE</th>
                            <th class="text-center" style="width: 5%;">GST %</th>
                            <th class="text-end" style="width: 8%;">AMOUNT</th>
                            <th class="text-center" style="width: 4%;">DEL</th>
                        </tr>
                    </thead>
                    <tbody id="purchaseGridTbody">
                        <tr id="emptyPurchaseRow">
                            <td colspan="13" class="text-center py-4 text-muted">
                                <i class="bi bi-box-seam fs-3 d-block mb-1"></i>
                                No items added to purchase entry yet. Search and select products above.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- HIDDEN PRINT SUMMARY (Visible only during printing) -->
        <div class="pur-print-summary d-none bg-white p-3 border mt-4">
            <h5 class="fw-bold mb-2">Purchase Financial Summary</h5>
            <div class="row g-2 font-monospace fs-7">
                <div class="col-3">Total Pre-Tax: <strong id="printTotalPreTax">₹ 0.00</strong></div>
                <div class="col-3">Discount: <strong id="printTotalDiscount">₹ 0.00</strong></div>
                <div class="col-3">Taxable Value: <strong id="printTaxableValue">₹ 0.00</strong></div>
                <div class="col-3">Total GST: <strong id="printTotalGst">₹ 0.00</strong></div>
                <div class="col-12 mt-2 pt-2 border-top fs-6 fw-bold">Net Purchase Value: <span id="printNetPurchaseValue">₹ 0.00</span></div>
            </div>
        </div>

        <!-- STICKY DARK-NAVY FIXED BOTTOM FOOTER -->
        <div class="pur-fixed-footer fixed-bottom shadow-lg py-2 px-3 text-white" style="background-color: #0f172a; border-top: 1px solid #334155; z-index: 1020;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                
                <!-- LEFT: SUMMARY METRICS -->
                <div class="d-flex align-items-center gap-3 font-monospace">
                    <div>
                        <span class="extra-small d-block uppercase" style="color: #94a3b8; font-size: 0.68rem;">TOTAL ITEMS</span>
                        <strong class="fs-6 text-white" id="statTotalItems">0</strong>
                    </div>
                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>
                    <div>
                        <span class="extra-small d-block uppercase" style="color: #94a3b8; font-size: 0.68rem;">TOTAL QTY</span>
                        <strong class="fs-6 text-info" id="statTotalQty">0 Strips</strong>
                    </div>
                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>
                    <div>
                        <span class="extra-small d-block uppercase" style="color: #94a3b8; font-size: 0.68rem;">TOTAL FREE</span>
                        <strong class="fs-6 text-success" id="statTotalFree">0 Free</strong>
                    </div>
                </div>

                <!-- MIDDLE: FINANCIAL BREAKDOWN & PAYMENT -->
                <div class="d-flex align-items-center gap-3 font-monospace">
                    <!-- PAYMENT MODE -->
                    <div style="min-width: 175px;">
                        <span class="extra-small d-block uppercase mb-0.5" style="color: #94a3b8; font-size: 0.68rem;">PAYMENT MODE</span>
                        <select class="form-select form-select-sm fw-bold font-monospace shadow-none text-white" name="payment_mode" id="payment_mode" style="background-color: #1e293b; border-color: #334155; font-size: 0.78rem;" onchange="syncHeaderPayMode(this.value)" required>
                            <option value="Credit" selected>Credit (Outstanding)</option>
                            <option value="Cash">Cash (Immediate)</option>
                            <option value="Cheque">Cheque</option>
                            <option value="RTGS">RTGS</option>
                            <option value="NEFT">NEFT</option>
                            <option value="UPI">UPI / QR Code</option>
                        </select>
                    </div>

                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>

                    <!-- TOTAL PRE-TAX -->
                    <div>
                        <span class="extra-small d-block uppercase" style="color: #94a3b8; font-size: 0.68rem;">TOTAL PRE-TAX</span>
                        <strong class="fs-6 text-white" id="dispTotalPreTax">₹ 0.00</strong>
                    </div>

                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>

                    <!-- PRE-TAX DISCOUNT INPUTS -->
                    <div>
                        <span class="extra-small d-block uppercase mb-0.5" style="color: #94a3b8; font-size: 0.68rem;">DISCOUNT</span>
                        <div class="d-flex align-items-center gap-1">
                            <div class="input-group input-group-sm" style="width: 68px;">
                                <input type="number" step="0.01" min="0" max="100" id="purchaseDiscountPercent" name="discount_percent" class="form-control font-monospace px-1 text-center text-white shadow-none" placeholder="0%" style="font-size: 0.75rem; background-color: #1e293b; border-color: #334155;" oninput="onDiscountPercentInput(this.value)">
                                <span class="input-group-text p-1 text-muted extra-small" style="background-color: #1e293b; border-color: #334155;">%</span>
                            </div>
                            <div class="input-group input-group-sm" style="width: 88px;">
                                <span class="input-group-text p-1 text-danger extra-small" style="background-color: #1e293b; border-color: #334155;">₹</span>
                                <input type="number" step="0.01" min="0" id="purchaseDiscountAmount" name="discount_amount" class="form-control font-monospace px-1 text-end text-danger fw-bold shadow-none" placeholder="0.00" style="font-size: 0.75rem; background-color: #1e293b; border-color: #334155;" oninput="onDiscountAmountInput(this.value)">
                            </div>
                        </div>
                    </div>

                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>

                    <!-- TAXABLE VALUE -->
                    <div>
                        <span class="extra-small d-block uppercase" style="color: #94a3b8; font-size: 0.68rem;">TAXABLE</span>
                        <strong class="fs-6 text-white" id="dispTaxableValue">₹ 0.00</strong>
                    </div>

                    <div class="border-end h-75 my-auto" style="border-color: #334155 !important; min-height: 24px;"></div>

                    <!-- TOTAL GST WITH DROPDOWN BREAKDOWN -->
                    <div class="position-relative dropdown">
                        <span class="extra-small d-block uppercase cursor-pointer" style="color: #94a3b8; font-size: 0.68rem;" data-bs-toggle="dropdown" aria-expanded="false" title="Click to view CGST/SGST/IGST breakdown">
                            TOTAL GST <i class="bi bi-info-circle text-info ms-0.5"></i>
                        </span>
                        <strong class="fs-6 text-info cursor-pointer" id="dispTotalGst" data-bs-toggle="dropdown" aria-expanded="false">₹ 0.00</strong>
                        
                        <ul class="dropdown-menu dropdown-menu-dark p-2 shadow-lg font-monospace extra-small" style="min-width: 200px; background-color: #0f172a; border: 1px solid #334155;">
                            <li class="d-flex justify-content-between py-1 border-bottom border-secondary text-white" id="cgstRow">
                                <span class="text-muted">CGST:</span>
                                <strong id="dispCgst">₹ 0.00</strong>
                            </li>
                            <li class="d-flex justify-content-between py-1 border-bottom border-secondary text-white" id="sgstRow">
                                <span class="text-muted">SGST:</span>
                                <strong id="dispSgst">₹ 0.00</strong>
                            </li>
                            <li class="d-flex justify-content-between py-1 text-white d-none" id="igstRow">
                                <span class="text-muted">IGST (Inter-State):</span>
                                <strong id="dispIgst">₹ 0.00</strong>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- RIGHT: NET PURCHASE TOTAL & ACTION BUTTONS -->
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end font-monospace">
                        <span class="text-warning extra-small d-block uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">NET PURCHASE</span>
                        <strong class="fs-3 text-warning lh-1 fw-extrabold" id="dispNetPurchaseValue">₹ 0.00</strong>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="btnSaveDraft" onclick="document.getElementById('purchaseStatusInput').value='DRAFT'" class="btn btn-warning fw-bold text-dark px-3 py-2 text-nowrap shadow-sm">
                            <i class="bi bi-save me-1"></i> SAVE DRAFT
                        </button>
                        <button type="submit" id="btnPostPurchase" onclick="document.getElementById('purchaseStatusInput').value='POSTED'" class="btn btn-success fw-bold px-4 py-2 text-nowrap shadow-sm" style="background-color: #16833B !important; border-color: #16833B !important;">
                            <i class="bi bi-check-circle-fill me-1"></i> POST & RECEIVE STOCK
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

@push('modals')
<!-- ADD NEW DISTRIBUTOR / SUPPLIER MODAL -->
<div class="modal fade" id="newSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-building-add me-2"></i> ADD NEW DISTRIBUTOR / SUPPLIER</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ajaxSupplierForm" onsubmit="ajaxSaveDistributor(event)">
                @csrf
                <div class="modal-body p-3">
                    <div id="modalDuplicateAlert" class="d-none"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">Supplier / Distributor Name *</label>
                            <input type="text" id="modal_sup_name" class="form-control form-control-sm fw-bold" required placeholder="e.g. ABC Healthcare Distributors">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">GSTIN *</label>
                            <input type="text" id="modal_sup_gstin" class="form-control form-control-sm font-monospace fw-bold text-uppercase" required placeholder="e.g. 08AAAAA0000A1Z5" maxlength="15" oninput="this.value = this.value.toUpperCase()">
                            <div id="modalGstinError" class="text-danger extra-small fw-bold mt-1 d-none">Invalid GSTIN format. Must be 15 alphanumeric characters.</div>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">Drug Licence No.</label>
                            <input type="text" id="modal_sup_dl" class="form-control form-control-sm font-monospace" placeholder="e.g. 20B/21B-98745">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">State *</label>
                            <input type="text" id="modal_sup_state" class="form-control form-control-sm fw-bold" value="Rajasthan" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">City</label>
                            <input type="text" id="modal_sup_city" class="form-control form-control-sm" placeholder="e.g. Udaipur">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold mb-1 text-dark">Address</label>
                        <input type="text" id="modal_sup_address" class="form-control form-control-sm" placeholder="Distributor office address...">
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">Mobile / Phone</label>
                            <input type="text" id="modal_sup_phone" class="form-control form-control-sm font-monospace" placeholder="10-digit mobile number">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">Email</label>
                            <input type="email" id="modal_sup_email" class="form-control form-control-sm" placeholder="supplier@domain.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-bold mb-1 text-dark">Payment Terms</label>
                            <input type="text" id="modal_sup_terms" class="form-control form-control-sm" placeholder="e.g. Net 30 Days">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2.5">
                    <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4" style="background-color: #16833B !important;">
                        <i class="bi bi-check-circle-fill me-1"></i> SAVE DISTRIBUTOR
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ADD NEW MEDICINE / PRODUCT MASTER MODAL -->
<div class="modal fade" id="newProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-plus-circle-fill text-success me-2"></i> + ADD NEW MEDICINE TO PRODUCT MASTER</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ajaxProductForm" onsubmit="ajaxSaveProductMaster(event)">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div id="modalProductError" class="alert alert-danger p-2 extra-small d-none"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-dark mb-1">PRODUCT / BRAND NAME *</label>
                            <input type="text" id="modal_prod_name" class="form-control form-control-sm fw-bold" required placeholder="e.g. Atosky 10 Tablet">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark mb-1">PACK SIZE *</label>
                            <input type="text" id="modal_prod_pack" class="form-control form-control-sm font-monospace" required placeholder="10 Tablet / 100 ml" value="10 Tablet">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1">GENERIC / SALT COMPOSITION</label>
                            <input type="text" id="modal_prod_comp" class="form-control form-control-sm" placeholder="e.g. Atorvastatin 10mg">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1">HSN CODE</label>
                            <input type="text" id="modal_prod_hsn" class="form-control form-control-sm font-monospace" placeholder="3004" value="3004">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1">GST RATE % *</label>
                            <select id="modal_prod_gst" class="form-select form-select-sm font-monospace fw-bold" required>
                                <option value="12">12% Standard</option>
                                <option value="18">18%</option>
                                <option value="5">5%</option>
                                <option value="0">0% Exempted</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1">MANUFACTURER / COMPANY</label>
                            <input type="text" id="modal_prod_company" class="form-control form-control-sm" placeholder="e.g. Cipla / Mankind">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2.5">
                    <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4" style="background-color: #16833B !important;">
                        <i class="bi bi-check-circle-fill me-1"></i> SAVE & ADD TO ENTRY
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
let purItems = [];

// DISTRIBUTOR LIVE AUTOCOMPLETE SEARCH ENGINE
const distInput = document.getElementById('distributorSearchInput');
const distSuggestions = document.getElementById('distributor_suggestions_box');
const supplierIdHidden = document.getElementById('supplier_id');
const gstinInput = document.getElementById('supplierGstinInput');
let selectedSupplierState = 'Rajasthan';

if (distInput && distSuggestions) {
    let distTimer = null;

    function fetchDistributors(query) {
        fetch(`{{ route('purchase.api.distributors') }}?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                distSuggestions.innerHTML = '';
                
                if (!data || data.length === 0) {
                    distSuggestions.innerHTML = `
                        <div class="p-3 text-center">
                            <p class="text-muted extra-small mb-2 fw-semibold">No matching distributor found.</p>
                            <button type="button" class="btn btn-sm btn-success fw-bold font-monospace px-3" onclick="openNewSupplierModal('${query.replace(/'/g, "\\'")}')">
                                <i class="bi bi-plus-circle me-1"></i> + ADD NEW DISTRIBUTOR
                            </button>
                        </div>
                    `;
                } else {
                    data.forEach(sup => {
                        const div = document.createElement('div');
                        div.className = 'p-2 border-bottom dropdown-item-hover d-flex justify-content-between align-items-center';
                        div.innerHTML = `
                            <div>
                                <strong class="text-dark d-block fs-7">${sup.name}</strong>
                                <small class="text-muted extra-small font-monospace">GSTIN: ${sup.gstin || sup.gst_number || 'URP'} &bull; ${sup.city || sup.state || ''}</small>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace extra-small">${sup.state || 'Rajasthan'}</span>
                        `;
                        div.onclick = function() {
                            selectDistributor(sup);
                        };
                        distSuggestions.appendChild(div);
                    });

                    // Add bottom option to create new distributor
                    const bottomAdd = document.createElement('div');
                    bottomAdd.className = 'p-2 bg-light text-center border-top';
                    bottomAdd.innerHTML = `
                        <button type="button" class="btn btn-xs btn-outline-success fw-bold font-monospace" onclick="openNewSupplierModal('${query.replace(/'/g, "\\'")}')">
                            + ADD NEW DISTRIBUTOR
                        </button>
                    `;
                    distSuggestions.appendChild(bottomAdd);
                }
                distSuggestions.classList.remove('d-none');
            });
    }

    distInput.addEventListener('focus', function() {
        fetchDistributors(this.value.trim());
    });

    distInput.addEventListener('input', function() {
        clearTimeout(distTimer);
        const query = this.value.trim();
        supplierIdHidden.value = '';
        gstinInput.value = '';
        
        distTimer = setTimeout(() => {
            fetchDistributors(query);
        }, 150);
    });

    distInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    });

    document.addEventListener('click', function(e) {
        if (!distInput.contains(e.target) && !distSuggestions.contains(e.target)) {
            distSuggestions.classList.add('d-none');
        }
    });
}

function selectDistributor(sup) {
    supplierIdHidden.value = sup.id;
    distInput.value = sup.name;
    const gstin = sup.gstin || sup.gst_number || 'URP';
    gstinInput.value = gstin;
    selectedSupplierState = sup.state || 'Rajasthan';

    const stateLower = selectedSupplierState.toLowerCase();
    if (stateLower.includes('rajasthan') || gstin.startsWith('08')) {
        document.getElementById('supplyTypeBadge').textContent = 'Intra-State (CGST + SGST)';
        document.getElementById('cgstRow').classList.remove('d-none');
        document.getElementById('sgstRow').classList.remove('d-none');
        document.getElementById('igstRow').classList.add('d-none');
    } else {
        document.getElementById('supplyTypeBadge').textContent = 'Inter-State (IGST)';
        document.getElementById('cgstRow').classList.add('d-none');
        document.getElementById('sgstRow').classList.add('d-none');
        document.getElementById('igstRow').classList.remove('d-none');
    }
    
    if (distSuggestions) distSuggestions.classList.add('d-none');
    recalculatePurchaseTotals();
}

function openNewSupplierModal(initialName = '') {
    if (distSuggestions) distSuggestions.classList.add('d-none');
    if (initialName) {
        document.getElementById('modal_sup_name').value = initialName;
    }
    var modal = new bootstrap.Modal(document.getElementById('newSupplierModal'));
    modal.show();
}

// MEDICINE LIVE SEARCH API & ACCESSIBLE KEYBOARD DROPDOWN UI
const searchInput = document.getElementById('purMedSearchInput');
const suggestionsBox = document.getElementById('pur_med_suggestions_box');
let purMedActiveIndex = -1;
let currentSearchRequestId = 0;

if (searchInput && suggestionsBox) {
    let timer = null;

    searchInput.setAttribute('role', 'combobox');
    searchInput.setAttribute('aria-expanded', 'false');
    searchInput.setAttribute('aria-autocomplete', 'list');
    searchInput.setAttribute('aria-controls', 'pur_med_suggestions_box');
    suggestionsBox.setAttribute('role', 'listbox');

    function fetchProductSuggestions(query) {
        const requestId = ++currentSearchRequestId;
        fetch(`{{ route('purchase.api.products') }}?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                if (requestId === currentSearchRequestId) {
                    renderProductSuggestions(data, query);
                }
            })
            .catch(err => console.error('Product search error:', err));
    }

    searchInput.addEventListener('focus', function() {
        const query = this.value.trim();
        fetchProductSuggestions(query);
    });

    searchInput.addEventListener('input', function() {
        clearTimeout(timer);
        const query = this.value.trim();

        timer = setTimeout(() => {
            fetchProductSuggestions(query);
        }, 150);
    });

    // KEYBOARD NAVIGATION HANDLER (ArrowUp, ArrowDown, Enter, Esc, Home, End, Tab)
    searchInput.addEventListener('keydown', function(e) {
        const isOpen = !suggestionsBox.classList.contains('d-none');
        const items = suggestionsBox.querySelectorAll('.autocomplete-item');

        if (e.key === 'Enter') {
            // CRITICAL: Prevent form submission when Enter is pressed inside search input!
            e.preventDefault();
            e.stopPropagation();

            if (isOpen && items.length > 0) {
                if (purMedActiveIndex >= 0 && purMedActiveIndex < items.length) {
                    items[purMedActiveIndex].click();
                } else {
                    items[0].click(); // Default to first item if none highlighted
                }
            }
            return false;
        }

        if (!isOpen) {
            if (e.key === 'ArrowDown' || e.key === 'Down') {
                e.preventDefault();
                fetchProductSuggestions(this.value.trim());
            }
            return;
        }

        if (!items || items.length === 0) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                e.preventDefault();
                closePurMedDropdown();
            }
            return;
        }

        if (e.key === 'ArrowDown' || e.key === 'Down') {
            e.preventDefault();
            e.stopPropagation();
            if (purMedActiveIndex < items.length - 1) {
                purMedActiveIndex++;
            } else if (purMedActiveIndex === -1 && items.length > 0) {
                purMedActiveIndex = 0;
            }
            updatePurMedActiveItem(items);
        } else if (e.key === 'ArrowUp' || e.key === 'Up') {
            e.preventDefault();
            e.stopPropagation();
            if (purMedActiveIndex > 0) {
                purMedActiveIndex--;
            } else if (purMedActiveIndex === 0) {
                purMedActiveIndex = 0; // Remain on first item
            }
            updatePurMedActiveItem(items);
        } else if (e.key === 'Home') {
            if (purMedActiveIndex >= 0) {
                e.preventDefault();
                purMedActiveIndex = 0;
                updatePurMedActiveItem(items);
            }
        } else if (e.key === 'End') {
            if (purMedActiveIndex >= 0) {
                e.preventDefault();
                purMedActiveIndex = items.length - 1;
                updatePurMedActiveItem(items);
            }
        } else if (e.key === 'Escape' || e.key === 'Esc') {
            e.preventDefault();
            closePurMedDropdown();
        } else if (e.key === 'Tab') {
            closePurMedDropdown();
        }
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
            closePurMedDropdown();
        }
    });
}

function closePurMedDropdown() {
    if (suggestionsBox) {
        suggestionsBox.classList.add('d-none');
    }
    purMedActiveIndex = -1;
    if (searchInput) {
        searchInput.setAttribute('aria-expanded', 'false');
        searchInput.removeAttribute('aria-activedescendant');
    }
}

function updatePurMedActiveItem(items) {
    if (!items || items.length === 0) return;

    items.forEach((el, idx) => {
        if (idx === purMedActiveIndex) {
            el.classList.add('autocomplete-item-active');
            el.setAttribute('aria-selected', 'true');
            if (searchInput) {
                searchInput.setAttribute('aria-activedescendant', el.id);
            }
            // Auto scroll active item into view inside dropdown container
            el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } else {
            el.classList.remove('autocomplete-item-active');
            el.removeAttribute('aria-selected');
        }
    });
}

function renderProductSuggestions(data, query) {
    suggestionsBox.innerHTML = '';
    purMedActiveIndex = -1;
    let itemCounter = 0;

    if (!data || data.length === 0) {
        const emptyDiv = document.createElement('div');
        emptyDiv.className = 'p-3 text-center';
        emptyDiv.innerHTML = `
            <p class="text-muted extra-small mb-2 fw-semibold">No matching product found in Product Master.</p>
            <button type="button" id="pur_med_opt_0" role="option" class="btn btn-sm btn-success fw-bold font-monospace px-3 autocomplete-item" data-index="0" onclick="openNewProductModal('${query.replace(/'/g, "\\'")}')">
                <i class="bi bi-plus-circle me-1"></i> + ADD NEW MEDICINE
            </button>
        `;
        emptyDiv.querySelector('button').onclick = function(e) {
            e.stopPropagation();
            openNewProductModal(query);
        };
        emptyDiv.querySelector('button').onmouseenter = function() {
            purMedActiveIndex = 0;
            const items = suggestionsBox.querySelectorAll('.autocomplete-item');
            updatePurMedActiveItem(items);
        };
        suggestionsBox.appendChild(emptyDiv);
    } else {
        data.forEach(item => {
            const idx = itemCounter++;
            const div = document.createElement('div');
            div.id = `pur_med_opt_${idx}`;
            div.setAttribute('role', 'option');
            div.setAttribute('data-index', idx);
            div.className = 'p-2 border-bottom dropdown-item-hover autocomplete-item d-flex justify-content-between align-items-center';
            div.innerHTML = `
                <div>
                    <strong class="text-dark d-block fs-7">${item.brand_name}</strong>
                    <small class="text-muted extra-small font-monospace">${item.composition || 'Generic'} &bull; Pack: ${item.pack_size || '10 Tab'} &bull; ${item.product_code || ''}</small>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace extra-small">${item.company_name || 'Pharma'}</span>
            `;

            div.onclick = function() {
                addProductToPurchaseGrid(item);
                closePurMedDropdown();
                searchInput.value = '';
                searchInput.focus();
            };

            div.onmouseenter = function() {
                purMedActiveIndex = idx;
                const items = suggestionsBox.querySelectorAll('.autocomplete-item');
                updatePurMedActiveItem(items);
            };

            suggestionsBox.appendChild(div);
        });

        // Add bottom option to create new medicine (keyboard navigable as last item)
        const bottomAddIndex = itemCounter++;
        const bottomAdd = document.createElement('div');
        bottomAdd.id = `pur_med_opt_${bottomAddIndex}`;
        bottomAdd.setAttribute('role', 'option');
        bottomAdd.setAttribute('data-index', bottomAddIndex);
        bottomAdd.className = 'p-2 bg-light text-center border-top autocomplete-item';
        bottomAdd.innerHTML = `
            <button type="button" class="btn btn-xs btn-outline-success fw-bold font-monospace">
                + ADD NEW MEDICINE TO MASTER
            </button>
        `;
        bottomAdd.onclick = function() {
            openNewProductModal(query);
        };
        bottomAdd.onmouseenter = function() {
            purMedActiveIndex = bottomAddIndex;
            const items = suggestionsBox.querySelectorAll('.autocomplete-item');
            updatePurMedActiveItem(items);
        };
        suggestionsBox.appendChild(bottomAdd);
    }

    suggestionsBox.classList.remove('d-none');
    if (searchInput) {
        searchInput.setAttribute('aria-expanded', 'true');
    }
}

function openNewProductModal(initialName = '') {
    if (suggestionsBox) suggestionsBox.classList.add('d-none');
    if (initialName) {
        document.getElementById('modal_prod_name').value = initialName;
    }
    var modal = new bootstrap.Modal(document.getElementById('newProductModal'));
    modal.show();
}

function addProductToPurchaseGrid(item) {
    const defaultBatchNo = 'MT-' + Math.floor(100000 + Math.random() * 900000);
    const expDate = new Date();
    expDate.setFullYear(expDate.getFullYear() + 2);

    purItems.push({
        product_id: item.product_id,
        product_code: item.product_code || ("PRD-" + item.product_id),
        item_name: item.brand_name,
        salt: item.composition || '',
        batch_no: defaultBatchNo,
        expiry_date: expDate.toISOString().substr(0, 7), // YYYY-MM
        pack_size: item.pack_size || '10 Tablet',
        mrp: 50.00,
        ptr: 35.00,
        d_price: 35.00,
        quantity: 100,
        free_qty: 10,
        gst_rate: item.gst || 12.00,
    });

    renderPurchaseGrid();
    searchInput.focus();
}

function renderPurchaseGrid() {
    const tbody = document.getElementById('purchaseGridTbody');
    if (!tbody) return;

    if (purItems.length === 0) {
        tbody.innerHTML = `
            <tr id="emptyPurchaseRow">
                <td colspan="13" class="text-center py-4 text-muted">
                    <i class="bi bi-box-seam fs-3 d-block mb-1"></i>
                    No items added to purchase entry yet. Search and select products above.
                </td>
            </tr>
        `;
        recalculatePurchaseTotals();
        return;
    }

    tbody.innerHTML = '';
    const preTaxBase = computePreTaxBaseAmount();
    const discAmtInput = parseFloat(document.getElementById('purchaseDiscountAmount').value) || 0;
    const discountDeducted = Math.min(preTaxBase, discAmtInput);
    const taxableValue = Math.max(0, preTaxBase - discountDeducted);

    purItems.forEach((item, idx) => {
        const dPrice = item.d_price || item.ptr || (item.mrp * 0.7);
        const linePre = dPrice * item.quantity;
        const lineRatio = preTaxBase > 0 ? (linePre / preTaxBase) : 0;
        const lineTaxable = taxableValue * lineRatio;
        const lineGst = (lineTaxable * item.gst_rate) / 100;
        const lineAmount = lineTaxable + lineGst;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="text-center font-monospace fw-bold text-dark">${idx + 1}</td>
            <td>
                <strong class="text-dark d-block fs-7">${item.item_name}</strong>
                <small class="text-muted font-monospace extra-small">${item.salt ? item.salt + ' &bull; ' : ''}${item.product_code}</small>
            </td>
            <td>
                <input type="text" class="form-control pur-input-sm fw-bold" name="items[${idx}][batch_no]" value="${item.batch_no}" onchange="updatePurItem(${idx}, 'batch_no', this.value)" required>
            </td>
            <td class="text-center">
                <input type="month" class="form-control pur-input-sm text-center" name="items[${idx}][expiry_date]" value="${item.expiry_date}" onchange="updatePurItem(${idx}, 'expiry_date', this.value)" required>
            </td>
            <td>
                <input type="number" step="0.01" class="form-control pur-input-sm text-end" name="items[${idx}][mrp]" value="${item.mrp.toFixed(2)}" oninput="updatePurItem(${idx}, 'mrp', this.value)" required>
            </td>
            <td>
                <input type="number" step="0.01" class="form-control pur-input-sm text-end fw-bold text-success" name="items[${idx}][purchase_rate]" value="${item.ptr.toFixed(2)}" oninput="updatePurItem(${idx}, 'ptr', this.value)" required>
            </td>
            <td>
                <input type="number" step="0.01" class="form-control pur-input-sm text-end font-monospace" value="${dPrice.toFixed(2)}" oninput="updatePurItem(${idx}, 'd_price', this.value)">
            </td>
            <td class="text-center">
                <input type="number" class="form-control pur-input-sm text-center fw-bold" name="items[${idx}][quantity]" value="${item.quantity}" min="1" oninput="updatePurItem(${idx}, 'quantity', this.value)" required>
            </td>
            <td class="text-center">
                <input type="number" class="form-control pur-input-sm text-center" name="items[${idx}][free_qty]" value="${item.free_qty}" min="0" oninput="updatePurItem(${idx}, 'free_qty', this.value)">
            </td>
            <td class="text-end font-monospace text-muted">₹ ${lineTaxable.toFixed(2)}</td>
            <td class="text-center font-monospace">${item.gst_rate}%</td>
            <td class="text-end font-monospace fw-bold text-dark">₹ ${lineAmount.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removePurItem(${idx})"><i class="bi bi-trash"></i></button>
            </td>
            <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
        `;
        tbody.appendChild(tr);
    });

    recalculatePurchaseTotals();
}

function updatePurItem(idx, key, val) {
    if (purItems[idx]) {
        purItems[idx][key] = (key === 'batch_no' || key === 'expiry_date') ? val : (parseFloat(val) || 0);
        if (key === 'd_price') {
            purItems[idx]['ptr'] = parseFloat(val) || 0;
        }
        renderPurchaseGrid();
    }
}

function removePurItem(idx) {
    purItems.splice(idx, 1);
    renderPurchaseGrid();
    searchInput.focus();
}

// TWO-WAY LINKED PRE-TAX DISCOUNT SYNC ENGINE
function onDiscountPercentInput(val) {
    const pct = parseFloat(val) || 0;
    const preTax = computePreTaxBaseAmount();

    if (preTax > 0) {
        const amt = (preTax * pct) / 100;
        document.getElementById('purchaseDiscountAmount').value = amt > 0 ? amt.toFixed(2) : '';
    } else {
        document.getElementById('purchaseDiscountAmount').value = '';
    }
    renderPurchaseGrid();
}

function onDiscountAmountInput(val) {
    const amt = parseFloat(val) || 0;
    const preTax = computePreTaxBaseAmount();

    if (preTax > 0) {
        const pct = (amt / preTax) * 100;
        document.getElementById('purchaseDiscountPercent').value = pct > 0 ? pct.toFixed(2) : '';
    } else {
        document.getElementById('purchaseDiscountPercent').value = '';
    }
    renderPurchaseGrid();
}

function computePreTaxBaseAmount() {
    let preTax = 0;
    purItems.forEach(item => {
        const rate = item.d_price || item.ptr || 0;
        preTax += (rate * item.quantity);
    });
    return preTax;
}

function recalculatePurchaseTotals() {
    let preTaxBase = computePreTaxBaseAmount();
    let totalQty = 0;
    let totalFree = 0;

    purItems.forEach(item => {
        totalQty += item.quantity;
        totalFree += item.free_qty;
    });

    const discAmtInput = parseFloat(document.getElementById('purchaseDiscountAmount').value) || 0;
    const discountDeducted = Math.min(preTaxBase, discAmtInput);
    const taxableValue = Math.max(0, preTaxBase - discountDeducted);

    let totalGst = 0;
    purItems.forEach(item => {
        const rate = item.d_price || item.ptr || 0;
        const linePre = rate * item.quantity;
        const lineRatio = preTaxBase > 0 ? (linePre / preTaxBase) : 0;
        const lineTaxable = taxableValue * lineRatio;
        const lineGst = (lineTaxable * item.gst_rate) / 100;
        totalGst += lineGst;
    });

    const halfGst = totalGst / 2;
    const netPurchaseValue = Math.round(taxableValue + totalGst);

    document.getElementById('dispTotalPreTax').textContent = '₹ ' + preTaxBase.toFixed(2);
    if (document.getElementById('dispTotalDiscount')) {
        document.getElementById('dispTotalDiscount').textContent = '- ₹ ' + discountDeducted.toFixed(2);
    }
    document.getElementById('dispTaxableValue').textContent = '₹ ' + taxableValue.toFixed(2);
    document.getElementById('dispCgst').textContent = '₹ ' + halfGst.toFixed(2);
    document.getElementById('dispSgst').textContent = '₹ ' + halfGst.toFixed(2);
    document.getElementById('dispIgst').textContent = '₹ ' + totalGst.toFixed(2);
    if (document.getElementById('dispTotalGst')) {
        document.getElementById('dispTotalGst').textContent = '₹ ' + totalGst.toFixed(2);
    }
    document.getElementById('dispNetPurchaseValue').textContent = '₹ ' + netPurchaseValue.toFixed(2);

    // Print summary sync
    if (document.getElementById('printTotalPreTax')) document.getElementById('printTotalPreTax').textContent = '₹ ' + preTaxBase.toFixed(2);
    if (document.getElementById('printTotalDiscount')) document.getElementById('printTotalDiscount').textContent = '₹ ' + discountDeducted.toFixed(2);
    if (document.getElementById('printTaxableValue')) document.getElementById('printTaxableValue').textContent = '₹ ' + taxableValue.toFixed(2);
    if (document.getElementById('printTotalGst')) document.getElementById('printTotalGst').textContent = '₹ ' + totalGst.toFixed(2);
    if (document.getElementById('printNetPurchaseValue')) document.getElementById('printNetPurchaseValue').textContent = '₹ ' + netPurchaseValue.toFixed(2);

    document.getElementById('statTotalItems').textContent = purItems.length;
    document.getElementById('statTotalQty').textContent = totalQty + ' Strips';
    document.getElementById('statTotalFree').textContent = totalFree + ' Free';
}

function syncHeaderPayMode(val) {
    const disp = document.getElementById('dispHeaderPayMode');
    if (disp) {
        const labels = {
            'Credit': 'Credit (Outstanding Supplier Payable)',
            'Cash': 'Cash (Immediate Expense)',
            'Cheque': 'Cheque',
            'RTGS': 'RTGS',
            'NEFT': 'NEFT',
            'UPI': 'UPI / QR Code'
        };
        disp.value = labels[val] || val;
    }
}

function validatePurchaseForm(e) {
    if (!supplierIdHidden.value) {
        alert('Please select or add a distributor / supplier first.');
        if (e && e.preventDefault) e.preventDefault();
        return false;
    }
    if (purItems.length === 0) {
        alert('Please add at least one product to the purchase entry before saving.');
        if (e && e.preventDefault) e.preventDefault();
        return false;
    }

    // Contextual loading & double-click prevention
    const status = document.getElementById('purchaseStatusInput').value;
    const btnPost = document.getElementById('btnPostPurchase');
    const btnDraft = document.getElementById('btnSaveDraft');

    if (btnPost && btnDraft) {
        btnPost.disabled = true;
        btnDraft.disabled = true;

        if (status === 'DRAFT') {
            btnDraft.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Saving Draft...`;
        } else {
            btnPost.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Posting Purchase...`;
        }
    }

    return true;
}

// AJAX SAVE NEW MEDICINE TO PRODUCT MASTER
function ajaxSaveProductMaster(e) {
    e.preventDefault();
    const errDiv = document.getElementById('modalProductError');
    errDiv.classList.add('d-none');

    const name = document.getElementById('modal_prod_name').value.trim();
    const comp = document.getElementById('modal_prod_comp').value.trim();
    const pack = document.getElementById('modal_prod_pack').value.trim();
    const hsn = document.getElementById('modal_prod_hsn').value.trim();
    const gst = document.getElementById('modal_prod_gst').value;
    const company = document.getElementById('modal_prod_company').value.trim();

    const payload = {
        _token: '{{ csrf_token() }}',
        name: name,
        composition: comp,
        pack_size: pack,
        hsn_code: hsn,
        gst_rate: gst,
        company_name: company
    };

    fetch("{{ route('purchase.api.products.store') }}", {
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
        if (!data.success) {
            errDiv.textContent = data.message || 'Error saving product.';
            errDiv.classList.remove('d-none');
            return;
        }

        // Auto-select newly created product into Purchase Grid
        addProductToPurchaseGrid(data.product);

        // Hide Modal
        const modalEl = document.getElementById('newProductModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modalInstance.hide();

        document.getElementById('ajaxProductForm').reset();
        searchInput.focus();
    })
    .catch(err => {
        errDiv.textContent = 'Server error: ' + err.message;
        errDiv.classList.remove('d-none');
    });
}

// AJAX SAVE DISTRIBUTOR / SUPPLIER WITH DUPLICATE CHECK & AUTO-SELECT
function ajaxSaveDistributor(e) {
    e.preventDefault();
    
    const errDiv = document.getElementById('modalGstinError');
    const dupDiv = document.getElementById('modalDuplicateAlert');
    errDiv.classList.add('d-none');
    dupDiv.classList.add('d-none');

    const name = document.getElementById('modal_sup_name').value.trim();
    const gstin = document.getElementById('modal_sup_gstin').value.trim().toUpperCase();
    const state = document.getElementById('modal_sup_state').value.trim() || 'Rajasthan';
    const dl = document.getElementById('modal_sup_dl').value.trim();
    const city = document.getElementById('modal_sup_city').value.trim();
    const address = document.getElementById('modal_sup_address').value.trim();
    const phone = document.getElementById('modal_sup_phone').value.trim();
    const email = document.getElementById('modal_sup_email').value.trim();
    const terms = document.getElementById('modal_sup_terms').value.trim();

    if (!name) {
        errDiv.textContent = 'Supplier / Distributor Name is required.';
        errDiv.classList.remove('d-none');
        return false;
    }

    if (!gstin || gstin.length !== 15) {
        errDiv.textContent = 'Invalid GSTIN format. Must be 15 alphanumeric characters (e.g. 08AAAAA0000A1Z5).';
        errDiv.classList.remove('d-none');
        return false;
    }

    const payload = {
        _token: '{{ csrf_token() }}',
        name: name,
        gstin: gstin,
        state: state,
        dl_number: dl,
        city: city,
        address: address,
        phone: phone,
        email: email,
        payment_terms: terms
    };

    fetch("{{ route('purchase.api.distributors.store') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload)
    })
    .then(async r => {
        const contentType = r.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return r.json();
        } else {
            const text = await r.text();
            throw new Error(`Server returned HTML response (${r.status} ${r.statusText}). Session may have expired or server error occurred.`);
        }
    })
    .then(data => {
        if (data.duplicate) {
            const s = data.supplier;
            dupDiv.innerHTML = `
                <div class="alert alert-warning p-2 mb-2 extra-small d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bi bi-exclamation-circle-fill text-warning me-1"></i>
                        Supplier '<strong>${s.name}</strong>' already exists with GSTIN <strong>${s.gstin}</strong>.
                    </div>
                    <button type="button" class="btn btn-xs btn-primary fw-bold text-nowrap ms-2" onclick="useExistingSupplier(${s.id}, '${s.name.replace(/'/g, "\\'")}', '${s.gstin}', '${s.state || 'Rajasthan'}')">
                        [ USE EXISTING ]
                    </button>
                </div>
            `;
            dupDiv.classList.remove('d-none');
            return;
        }

        if (!data.success) {
            errDiv.textContent = data.message || 'Error saving supplier.';
            errDiv.classList.remove('d-none');
            return;
        }

        // Select newly registered distributor directly
        selectDistributor(data.supplier);

        const modalEl = document.getElementById('newSupplierModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modalInstance.hide();

        document.getElementById('ajaxSupplierForm').reset();
        document.getElementById('modal_sup_state').value = 'Rajasthan';
    })
    .catch(err => {
        errDiv.textContent = err.message;
        errDiv.classList.remove('d-none');
    });
}

function useExistingSupplier(id, name, gstin, state) {
    selectDistributor({
        id: id,
        name: name,
        gstin: gstin,
        state: state || 'Rajasthan'
    });

    const modalEl = document.getElementById('newSupplierModal');
    const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    modalInstance.hide();
}
</script>
@endpush
@endsection
