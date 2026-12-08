@extends('layouts.app')

@section('title', 'Tax Invoice #' . $bill->bill_no . ' - DAVAHOME')

@section('content')
<style>
/* ------------------------------------------------------------------------- */
/* DAVAHOME A4 HALF-PAGE TAX INVOICE PRINT ENGINE (EXACT PDF REFERENCE STYLING) */
/* ------------------------------------------------------------------------- */

@media print {
    /* Hide top navbars, headers, footers, and web action buttons */
    .dh-top-header, .dh-horizontal-nav, .dh-pos-title-bar, .dh-pos-toolbar, .dh-single-footer, .no-print {
        display: none !important;
    }
    
    html, body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    .dh-workspace {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }

    @page {
        size: A4 portrait;
        margin: 5mm 8mm;
    }

    .invoice-card-container {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

.invoice-card-container {
    background: #ffffff;
    color: #000000;
    max-width: 840px;
    margin: 0 auto;
    border: 1px solid #1e293b;
    border-radius: 4px;
    padding: 10px 14px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    line-height: 1.2;
    position: relative;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
}

/* TOP HEADER BLOCK */
.inv-header-title {
    font-size: 14px;
    font-weight: 900;
    color: #000000;
    text-transform: uppercase;
    letter-spacing: -0.2px;
    line-height: 1.1;
}

.inv-sub-title {
    font-size: 9.5px;
    font-weight: 700;
    color: #333333;
}

.inv-license-bar {
    font-size: 8.5px;
    color: #111111;
    font-weight: 700;
    margin-top: 3px;
}

.inv-meta-box {
    text-align: left;
    font-size: 11px;
}

.inv-meta-title {
    font-size: 14px;
    font-weight: 900;
    text-transform: uppercase;
}

/* PATIENT & DOCTOR INFO ROW */
.patient-doctor-bar {
    border-top: 1.5px solid #000000;
    border-bottom: 1.5px solid #000000;
    padding: 4px 6px;
    margin: 6px 0 8px 0;
    font-weight: 700;
    font-size: 11px;
    background: #fafafa;
}

/* TABLE STYLING */
.inv-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 8px;
    font-size: 10px;
}

.inv-table th {
    border-bottom: 1.5px solid #000000;
    border-top: 1.5px solid #000000;
    padding: 4px 5px;
    text-align: left;
    font-weight: 900;
    color: #000000;
    font-size: 10.5px;
}

.inv-table td {
    padding: 4px 5px;
    border-bottom: 1px solid #e5e7eb;
    color: #000000;
}

.inv-table tr:last-child td {
    border-bottom: 1.5px solid #000000;
}

/* WATERMARK LAYER */
.inv-watermark-container {
    height: 110px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    user-select: none;
}

.inv-watermark-content {
    opacity: 0.08;
    text-align: center;
}

.inv-watermark-content img {
    height: 48px;
    filter: grayscale(100%);
}

.inv-watermark-text {
    font-weight: 900;
    font-size: 16px;
    color: #16833B;
    letter-spacing: 1px;
}

/* BOTTOM SUMMARY SECTION */
.inv-bottom-section {
    border-top: 1.5px solid #000000;
    padding-top: 6px;
    margin-top: 4px;
}

.inv-sign-box {
    border-right: 1px solid #cccccc;
    padding-right: 12px;
}

.inv-summary-table td {
    padding: 2px 4px;
    font-size: 10.5px;
}

.inv-net-payable-card {
    border: 1.5px solid #000000;
    padding: 6px 10px;
    background: #ffffff;
}

.inv-net-title {
    font-size: 13px;
    font-weight: 900;
}

.inv-net-amount {
    font-size: 16px;
    font-weight: 900;
}

.inv-footer-bar {
    border-top: 1.5px solid #000000;
    padding-top: 4px;
    margin-top: 8px;
    font-size: 10px;
    font-weight: 700;
}
</style>

<div class="container-fluid p-0">

    <!-- TOP PREVIEW TOOLBAR (HIDDEN WHEN PRINTING) -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border no-print" style="max-width: 840px; margin: 0 auto 15px auto;">
        <div>
            <h5 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-printer-fill text-success fs-5"></i> Tax Invoice Print Preview (#{{ $bill->bill_no }})
            </h5>
            <span class="text-muted small">A4 Half-Page Compact Pharmacy Receipt &bull; Date: <strong>{{ indian_date($bill->bill_date, true) }}</strong></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button onclick="window.print()" class="btn btn-success fw-bold px-3 shadow-sm" style="background-color: #16833B !important; border: none;">
                <i class="bi bi-printer-fill me-1"></i> Print Invoice (A4)
            </button>
            <a href="{{ route('billing.show', $bill->id) }}" class="btn btn-outline-secondary font-monospace extra-small">View Bill</a>

            <a href="{{ route('sale-invoice.index') }}" class="btn btn-outline-dark font-monospace extra-small">New Bill</a>
        </div>
    </div>

    <!-- MAIN A4 HALF-PAGE PRINT TAX INVOICE CONTAINER -->
    <div class="invoice-card-container">

        @php
            $outlet = $bill->outlet ?? (\App\Models\Outlet::find($bill->store_id) ?? null);
            $invStoreName = !empty($bill->store_name) ? $bill->store_name : ($outlet->store_name ?? \App\Models\Setting::get('store_name', 'DAVAHOME PHARMACY'));
            
            if ($outlet) {
                $addrParts = array_filter([$outlet->address_line_1, $outlet->address_line_2, $outlet->city, $outlet->state ? ($outlet->state . ($outlet->pincode ? ' - ' . $outlet->pincode : '')) : $outlet->pincode]);
                $invAddress = implode(', ', $addrParts);
            } else {
                $invAddress = \App\Models\Setting::get('address', '');
            }
            
            $invPhone = $outlet->mobile ?? ($outlet->landline ?? \App\Models\Setting::get('phone', ''));
            $invDl20 = $outlet->drug_license_20 ?? \App\Models\Setting::get('drug_license_20', '');
            $invDl21 = $outlet->drug_license_21 ?? \App\Models\Setting::get('drug_license_21', '');
            $invFssai = $outlet->fssai_no ?? \App\Models\Setting::get('fssai', '');
            $invGstin = !empty($bill->gstin) ? $bill->gstin : ($outlet->gstin ?? \App\Models\Setting::get('gstin', ''));
            $invPan = \App\Models\Setting::get('pan', '');
        @endphp

        <!-- 1. TOP HEADER SECTION -->
        <div class="d-flex justify-content-between align-items-start mb-1">
            
            <!-- LEFT: LOGO & STORE BRANDING -->
            <div style="width: 72%;">
                <div class="d-flex align-items-start gap-2">
                    <x-app-logo variant="print" style="max-height: 42px; width: auto;" />
                    <div>
                        <div class="inv-header-title">
                            {{ $invStoreName }}
                        </div>
                        <div class="inv-sub-title">
                            EASY AND AFFORDABLE MEDICINE TO YOUR HOME WWW.DAVAHOMEGENERIC.COM
                        </div>
                        @if(!empty($invAddress))
                            <div style="font-size: 10px; color: #222; margin-top: 1px;">
                                {{ $invAddress }}
                            </div>
                        @endif
                        @if(!empty($invPhone))
                            <div style="font-size: 10px; font-weight: 700; color: #000;">
                                M. {{ $invPhone }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- LICENSES BAR -->
                <div class="inv-license-bar">
                    @if(!empty($invDl20)) LICENSE 20: <strong>{{ $invDl20 }}</strong> &bull; @endif
                    @if(!empty($invDl21)) LICENSE 21: <strong>{{ $invDl21 }}</strong> &bull; @endif
                    @if(!empty($invFssai)) FSSAI: <strong>{{ $invFssai }}</strong> &bull; @endif
                    @if(!empty($invGstin)) GSTIN: <strong>{{ $invGstin }}</strong> @endif
                    @if(!empty($invPan)) &bull; PAN: <strong>{{ $invPan }}</strong> @endif
                </div>
            </div>

            <!-- RIGHT: INVOICE META & QR CODE -->
            <div class="d-flex align-items-start gap-2 text-end" style="width: 27%;">
                <div class="inv-meta-box flex-grow-1 text-end">
                    <div class="inv-meta-title">Invoice</div>
                    <div>Bill No: <strong>{{ $bill->bill_no }}</strong></div>
                    <div>Payment: <strong>{{ $bill->payment_mode ?? 'Cash' }}</strong></div>
                    <div>{{ date('d-m-y h:i A', strtotime($bill->bill_date)) }}</div>
                </div>
                <div class="text-center" style="width: 65px;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data={{ urlencode(route('billing.show', $bill->id)) }}" alt="QR Code" style="width: 58px; height: 58px; border: 1px solid #ccc; padding: 2px;">
                    <div style="font-size: 8px; font-weight: 700; line-height: 1;">Scan to Reorder</div>
                </div>
            </div>
        </div>

        <!-- 2. PATIENT & DOCTOR DETAILS ROW -->
        <div class="patient-doctor-bar d-flex justify-content-between align-items-center">
            <div>
                PATIENT NAME &nbsp;<span style="font-weight: 900; font-size: 12px; text-transform: uppercase;">{{ $bill->customer_name }}</span> &nbsp;&nbsp; <span style="font-weight: 900;">{{ $bill->customer_phone }}</span>
            </div>
            @if(!empty($bill->doctor_name))
                <div>
                    DOCTOR &nbsp;<span style="font-weight: 900; font-size: 11px;">{{ $bill->doctor_name }}</span>
                    @if(!empty($bill->doctor->registration_no))
                        &nbsp;&nbsp; REG NO &nbsp;<span style="font-weight: 900;">{{ $bill->doctor->registration_no }}</span>
                    @endif
                </div>
            @endif
        </div>

        <!-- 3. MEDICINE ITEMS TABLE -->
        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">Sr.</th>
                    <th style="width: 26%;">Medicines</th>
                    <th style="width: 10%;">Manuf.</th>
                    <th style="width: 10%;">Packing</th>
                    <th style="width: 10%;">Batch</th>
                    <th style="width: 7%; text-align: center;">Exp</th>
                    <th style="width: 8%; text-align: right;">MRP</th>
                    <th style="width: 8%; text-align: right;">(Prev.MRP)</th>
                    <th style="width: 5%; text-align: center;">QTY.</th>
                    <th style="width: 8%; text-align: right;">D.Price</th>
                    <th style="width: 5%; text-align: center;">GST</th>
                    <th style="width: 9%; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $calculatedTotalMrp = 0;
                    $calculatedTotalSavings = 0;
                    $totalQtySum = 0;
                    $calculatedGstSum = 0;
                @endphp
                @foreach($bill->items as $index => $item)
                    @php
                        $packMrp = (float) $item->mrp;
                        $packPrice = (float) ($item->unit_price ?? $item->d_price ?? $item->mrp);
                        $qty = (int) $item->quantity;
                        $lineAmount = (float) ($item->total_amount ?? ($packPrice * $qty));
                        $lineMrpTotal = $packMrp * $qty;
                        $lineSavings = max(0, $lineMrpTotal - $lineAmount);

                        $calculatedTotalMrp += $lineMrpTotal;
                        $calculatedTotalSavings += $lineSavings;
                        $totalQtySum += $qty;

                        $gstPct = (float) ($item->gst_rate ?? 0);
                        $lineGstVal = (float) ($item->gst_amount ?? ($lineAmount - ($lineAmount / (1 + ($gstPct / 100)))));
                        $calculatedGstSum += $lineGstVal;

                        $manufName = strtoupper(substr($item->product->company->name ?? $item->product->manufacturer ?? 'GENERIC', 0, 6));
                        $packingStr = $item->product->pack_size ?? '10 tablet';
                        $expStr = $item->expiry_date ? date('m/y', strtotime($item->expiry_date)) : 'N/A';
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: 700;">{{ $index + 1 }}</td>
                        <td>
                            <strong style="font-weight: 900; color: #000;">{{ strtoupper($item->product->name ?? 'Medicine') }}</strong>
                        </td>
                        <td>{{ $manufName }}</td>
                        <td>{{ $packingStr }}</td>
                        <td style="font-family: monospace; font-weight: 700;">{{ $item->batch_no }}</td>
                        <td style="text-align: center; font-family: monospace;">{{ $expStr }}</td>
                        <td style="text-align: right; font-family: monospace;">{{ number_format($packMrp, 2) }}</td>
                        <td style="text-align: right; font-family: monospace; color: #555;">({{ number_format($packMrp, 2) }})</td>
                        <td style="text-align: center; font-weight: 900;">{{ $qty }}</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($packPrice, 2) }}</td>
                        <td style="text-align: center;">{{ number_format($gstPct, 0) }}%</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 900;">{{ number_format($lineAmount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- 4. WATERMARK AREA -->
        <div class="inv-watermark-container">
            <div class="inv-watermark-content">
                <x-app-logo variant="print" style="max-height: 44px; opacity: 0.12; filter: grayscale(100%);" />
                <div class="inv-watermark-text">DAVAHOME</div>
                <div style="font-size: 10px; font-weight: 700; color: #16833B; text-transform: uppercase;">THE GENERIC PHARMACY</div>
                <div style="font-size: 8px; color: #555;">Easy and Affordable Medicine to Your Home</div>
            </div>
        </div>

        <!-- 5. BOTTOM SUMMARY AREA -->
        @php
            $cgstVal = $calculatedGstSum / 2;
            $sgstVal = $calculatedGstSum / 2;
            $totalItemsCount = count($bill->items);
            $finalNetPayable = (float) $bill->net_amount;
            $roundOffVal = (float) ($bill->round_off ?? 0);
            $billedBy = $bill->creator->name ?? 'Owner';
        @endphp

        <div class="inv-bottom-section">
            <div class="d-flex justify-content-between align-items-end">
                
                <!-- COLUMN 1: TERMS & CONDITIONS & SIGN -->
                <div class="inv-sign-box" style="width: 32%;">
                    <div style="font-weight: 900; font-size: 11px; margin-bottom: 25px;">Terms & Conditions</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span style="font-weight: 900; font-size: 13px;">Sign</span>
                        <div style="border-bottom: 1px solid #000; width: 100px;"></div>
                    </div>
                </div>

                <!-- COLUMN 2: GST BREAKDOWN -->
                <div style="width: 22%; border-right: 1px solid #ccc; padding-right: 10px; padding-left: 10px;">
                    <table class="inv-summary-table w-100">
                        <tr>
                            <td>CGST</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($cgstVal, 2) }}</td>
                        </tr>
                        <tr>
                            <td>SGST</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($sgstVal, 2) }}</td>
                        </tr>
                        <tr style="border-top: 1px solid #000;">
                            <td style="font-weight: 900;">Total GST</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 900;">{{ number_format($calculatedGstSum, 2) }}</td>
                        </tr>
                    </table>
                </div>

                <!-- COLUMN 3: ITEMS, MRP & ROUND OFF -->
                <div style="width: 22%; border-right: 1px solid #ccc; padding-right: 10px; padding-left: 10px;">
                    <table class="inv-summary-table w-100">
                        <tr>
                            <td>Total Item(s)</td>
                            <td style="text-align: right; font-weight: 900;">{{ $totalItemsCount }}</td>
                        </tr>
                        <tr>
                            <td>Total MRP</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 900;">{{ number_format($calculatedTotalMrp, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Round off.</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ number_format($roundOffVal, 2) }}</td>
                        </tr>
                    </table>
                </div>

                <!-- COLUMN 4: NET PAYABLE CARD (PROMINENT BOLD) -->
                <div style="width: 24%;">
                    <div class="inv-net-payable-card">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="inv-net-title">Net Payable</span>
                            <span class="inv-net-amount">Rs. {{ number_format($finalNetPayable, 2) }}</span>
                        </div>
                        <div style="font-size: 10px; font-weight: 700; margin-top: 4px; border-top: 1px solid #eee; padding-top: 3px;">
                            Total Saving: <strong>Rs. {{ number_format($calculatedTotalSavings, 2) }}</strong>
                        </div>
                        <div style="font-size: 10px; margin-top: 2px;">
                            Billed By: <strong>{{ $billedBy }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. FOOTER BAR -->
        <div class="inv-footer-bar d-flex justify-content-between align-items-center">
            <div>
                www.davahomegeneric.com
            </div>
            <div style="font-size: 9px; color: #555;">
                Thank you for trusting DAVAHOME &bull; The Generic Pharmacy
            </div>
        </div>
    </div>
</div>
@endsection
