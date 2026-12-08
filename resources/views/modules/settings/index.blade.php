@extends('layouts.app')

@section('title', 'Store Settings & System Info - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-secondary text-white p-3 rounded-3 shadow-sm">
                <i class="bi bi-gear-fill fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 text-dark">Store Settings & System Information</h4>
                <p class="text-muted small mb-0">Configure store profile, official brand logo, Drug License details, and view technical system status.</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        
        <!-- LEFT 7 COLS: STORE DETAILS & LOGO UPLOAD -->
        <div class="col-md-7">
            <div class="card dh-card shadow-sm mb-4">
                <div class="card-header-clean bg-light">
                    <h6 class="fw-bold m-0 text-dark">
                        <i class="bi bi-shop me-2 text-success"></i> Store Profile & Branding
                    </h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Store / Branch Name</label>
                            <input type="text" name="store_name" class="form-control" value="{{ \App\Models\Setting::get('store_name', 'DAVAHOME Udaipur') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Drug License Number (DL No)</label>
                            <input type="text" name="drug_license" class="form-control" value="{{ \App\Models\Setting::get('drug_license', 'DL-2026-98124') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">GSTIN Number</label>
                            <input type="text" name="gstin" class="form-control" value="{{ \App\Models\Setting::get('gstin', '07AAAAA0000A1Z5') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Store Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="{{ \App\Models\Setting::get('phone', '+91 294 2410000') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-success"><i class="bi bi-whatsapp me-1"></i> WhatsApp Billing Sender Contact Number</label>
                            <input type="text" name="whatsapp_sender_number" class="form-control font-monospace fw-bold" value="{{ \App\Models\Setting::get('whatsapp_sender_number', '9876543210') }}" placeholder="e.g. 9876543210">
                            <small class="text-muted extra-small d-block mt-1">Official WhatsApp contact phone number included on itemized digital tax invoices.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-primary"><i class="bi bi-clock-history me-1"></i> Auto-Logout Session Inactivity Timeout (Minutes)</label>
                            <input type="number" name="session_timeout_minutes" class="form-control font-monospace fw-bold" value="{{ \App\Models\Setting::get('session_timeout_minutes', '15') }}" min="1" max="120" placeholder="15">
                            <small class="text-muted extra-small d-block mt-1">Default = 15 minutes. Automatically logs staff out after continuous idle inactivity.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Store Address</label>
                            <textarea name="address" class="form-control" rows="2">{{ \App\Models\Setting::get('address', '123 Health Avenue, Medical Zone, Udaipur, Rajasthan') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Upload DAVAHOME Logo (PNG / Transparent)</label>
                            <input type="file" name="store_logo" class="form-control" accept="image/*">
                        </div>

                        <button type="submit" class="btn btn-success fw-bold" style="background-color: #2E7D32;">
                            <i class="bi bi-check-circle me-1"></i> Save Store Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT 5 COLS: SYSTEM INFORMATION & CONNECTION STATUS -->
        <div class="col-md-5">
            <div class="card dh-card shadow-sm">
                <div class="card-header-clean bg-dark text-white">
                    <h6 class="fw-bold m-0 text-white">
                        <i class="bi bi-cpu me-2 text-warning"></i> System Information & Technical Status
                    </h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush small">
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Connection Status:</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">
                                <i class="bi bi-circle-fill fs-6 me-1"></i> ONLINE / CONNECTED
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Database Engine:</span>
                            <span class="font-monospace fw-bold text-dark">Localhost SQLite / MySQL</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Active Staff Session:</span>
                            <span class="badge bg-light text-dark border">
                                <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->role_badge }})
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Software Core:</span>
                            <span class="font-monospace text-dark">Laravel 12 / Bootstrap 5 / Vite</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Software Version:</span>
                            <span class="badge bg-primary">DAVAHOME Version 1.0 (India Edition)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FULL PHARMACIST POS FEATURE CONTROLS & PERMISSION MATRIX CARD -->
        <div class="col-12">
            <div class="card dh-card shadow-sm border-success">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold m-0 text-white fs-6">
                        <i class="bi bi-sliders me-2 text-warning"></i> Pharmacist POS Features & Operational Controls (Admin Master Switch Matrix)
                    </h6>
                    <span class="badge bg-success text-white">Full Admin Authorization Control</span>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('settings.update') }}" method="POST">
                        @csrf
                        <div class="row g-4">
                            
                            <!-- CATEGORY 1: BILLING & PAYMENT PERMISSIONS -->
                            <div class="col-md-4">
                                <div class="bg-white p-3 rounded-3 border h-100 shadow-sm">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                        <i class="bi bi-shield-lock-fill text-danger me-2"></i> Billing & Discount Controls
                                    </h6>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_discount_edit" id="sw_disc" value="1" {{ ($posControls['allow_pharmacist_discount_edit'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_disc">Allow Pharmacist Discount Editing</label>
                                        <div class="extra-small text-muted">Allow staff to modify item Disc % or Overall Bill Discount in POS drawer.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_custom_price" id="sw_price" value="1" {{ ($posControls['allow_pharmacist_custom_price'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_price">Allow Selling Rate Modification</label>
                                        <div class="extra-small text-muted">Allow staff to override unit selling rate manually during billing.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_delete_item" id="sw_del" value="1" {{ ($posControls['allow_pharmacist_delete_item'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_del">Allow Item Removal from Cart</label>
                                        <div class="extra-small text-muted">Allow staff to remove items added to the active POS table.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_credit_sale" id="sw_credit" value="1" {{ ($posControls['allow_pharmacist_credit_sale'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_credit">Enable Store Credit / Udhaar Mode</label>
                                        <div class="extra-small text-muted">Allow staff to process invoices under Store Credit / Udhaar payment mode.</div>
                                    </div>

                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_hold_bill" id="sw_hold" value="1" {{ ($posControls['allow_pharmacist_hold_bill'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_hold">Enable Counter Draft / Hold Bills</label>
                                        <div class="extra-small text-muted">Allow physical counter billing staff to save draft hold bills.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- CATEGORY 2: CUSTOMER & DOCTOR AUTOCOMPLETE CONTROLS -->
                            <div class="col-md-4">
                                <div class="bg-white p-3 rounded-3 border h-100 shadow-sm">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                        <i class="bi bi-person-lines-fill text-primary me-2"></i> Patient & Doctor Workflow
                                    </h6>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="require_customer_phone" id="sw_cphone" value="1" {{ ($posControls['require_customer_phone'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_cphone">Mandatory Patient Mobile Number</label>
                                        <div class="extra-small text-muted">Require patient phone number before completing counter sale.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="require_doctor_name" id="sw_docreq" value="1" {{ ($posControls['require_doctor_name'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_docreq">Mandatory Doctor Selection</label>
                                        <div class="extra-small text-muted">Require prescribing doctor selection for Rx items.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="enable_smart_doctor_default" id="sw_docdef" value="1" {{ ($posControls['enable_smart_doctor_default'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_docdef">Smart Last-Bill Doctor Default</label>
                                        <div class="extra-small text-muted">Automatically populate patient's most recent completed bill doctor.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_whatsapp_send" id="sw_wa" value="1" {{ ($posControls['allow_pharmacist_whatsapp_send'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_wa">Enable WhatsApp Invoice Dispatch</label>
                                        <div class="extra-small text-muted">Allow staff to send itemized digital tax invoices on WhatsApp.</div>
                                    </div>

                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="allow_pharmacist_bill_reprint" id="sw_print" value="1" {{ ($posControls['allow_pharmacist_bill_reprint'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_print">Enable Bill Reprinting</label>
                                        <div class="extra-small text-muted">Allow staff to reprint finalized tax invoices from sales history.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- CATEGORY 3: BATCH & INVENTORY SAFETY RULES -->
                            <div class="col-md-4">
                                <div class="bg-white p-3 rounded-3 border h-100 shadow-sm">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                        <i class="bi bi-box-seam-fill text-success me-2"></i> Inventory & Stock Safety Controls
                                    </h6>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="fefo_strict_enforcement" id="sw_fefo" value="1" {{ ($posControls['fefo_strict_enforcement'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_fefo">Strict FEFO Batch Ranking</label>
                                        <div class="extra-small text-muted">Automatically sort batches by nearest expiry date first.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_negative_stock_sale" id="sw_negstock" value="1" {{ ($posControls['allow_negative_stock_sale'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_negstock">Allow Zero / Negative Stock Billing</label>
                                        <div class="extra-small text-muted">Allow billing medicines even if batch stock quantity is 0.</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="allow_expired_batch_sale" id="sw_expired" value="1" {{ ($posControls['allow_expired_batch_sale'] ?? '0') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_expired">Allow Expired Batch Billing</label>
                                        <div class="extra-small text-muted">Permit billing expired medicine batches (Strictly Not Recommended).</div>
                                    </div>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="show_schedule_h_warning" id="sw_schh" value="1" {{ ($posControls['show_schedule_h_warning'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_schh">Print Schedule H / H1 Warning Notice</label>
                                        <div class="extra-small text-muted">Print mandatory statutory Rx warning notice on tax invoices.</div>
                                    </div>

                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="show_store_qr_code" id="sw_qr" value="1" {{ ($posControls['show_store_qr_code'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark small" for="sw_qr">Print Store Payment UPI QR Code</label>
                                        <div class="extra-small text-muted">Print store UPI payment QR code on A4 half-page tax invoices.</div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-success btn-lg fw-bold px-5 shadow-sm" style="background-color: #2E7D32;">
                                <i class="bi bi-shield-check me-2"></i> Save All Pharmacist POS Controls
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
