@extends('layouts.app')

@section('title', 'Invoice ' . $bill->bill_no . ' - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
        ['label' => 'Sales History', 'url' => route('billing.history')],
        ['label' => 'Bill #' . $bill->bill_no]
    ]" />
    
    <!-- TOP INVOICE HEADER BAR & ACTIONS -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white py-2.5 px-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold m-0 text-dark">Invoice: {{ $bill->bill_no }}</h4>
            @if($bill->status === 'Returned')
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-bold">
                    <i class="bi bi-arrow-return-left me-1"></i> RETURNED
                </span>
            @elseif($bill->status === 'Hold' || $bill->status === 'Draft')
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-2.5 py-1 fw-bold">
                    <i class="bi bi-pause-circle-fill me-1"></i> DRAFT / HOLD
                </span>
            @endif
        </div>

        <!-- INVOICE ACTIONS -->
        <div class="d-flex align-items-center gap-2">
            @if($bill->status !== 'Returned')
                <a href="{{ route('sales-return.index', ['bill_no' => $bill->bill_no]) }}" class="btn btn-outline-danger fw-bold btn-sm px-3 shadow-sm" title="Process Sales Return">
                    <i class="bi bi-arrow-return-left me-1"></i> Process Return
                </a>
            @endif
            @if(Auth::user()->isAdmin())
                <a href="{{ route('billing.admin-edit', $bill->id) }}" class="btn btn-warning fw-bold btn-sm px-3 shadow-sm text-dark" title="Authorized Admin Edit">
                    <i class="bi bi-pencil-square me-1"></i> Admin Edit Bill
                </a>
            @endif
            <a href="{{ route('billing.print', $bill->id) }}" class="btn btn-primary fw-bold btn-sm px-3 shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Print Invoice
            </a>
            <button type="button" 
                    class="btn btn-success fw-bold btn-sm px-3 shadow-sm"
                    style="background-color: #25D366; border: none;"
                    onclick="openWhatsAppModal('{{ $bill->customer_phone }}', @js($bill->getWhatsAppTextMessage()))">
                <i class="bi bi-whatsapp me-1"></i> WhatsApp
            </button>
        </div>
    </div>

    <!-- LOCKED BILL DETAILS & ITEMS GRID -->

    <div class="card dh-card shadow-sm mb-4">
        <div class="card-header-clean bg-light py-2 px-3 border-bottom">
            <div class="row align-items-center text-dark">
                <div class="col-md-3">
                    <small class="text-muted uppercase d-block extra-small">Customer / Patient</small>
                    <strong class="fs-6">{{ $bill->customer_name }}</strong>
                    <div class="small text-muted"><i class="bi bi-telephone me-1"></i> {{ $bill->customer_phone }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted uppercase d-block extra-small">Prescribing Doctor</small>
                    <strong class="fs-6">{{ $bill->doctor_name ?? 'Direct / OTC' }}</strong>
                </div>
                <div class="col-md-3">
                    <small class="text-muted uppercase d-block extra-small">Bill Date & Time</small>
                    <strong class="fs-6">{{ indian_date($bill->bill_date, true) }}</strong>
                </div>
                <div class="col-md-3 text-end">
                    <small class="text-muted uppercase d-block extra-small">Payment Mode & Cashier</small>
                    <span class="badge bg-dark text-white me-1">{{ $bill->payment_mode }}</span>
                    <small class="text-muted font-monospace">By {{ $bill->creator->name ?? 'Pharmacist' }}</small>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th style="width: 22%;">Medicine Item</th>
                            <th>Salt Composition</th>
                            <th>Batch No</th>
                            <th>Expiry</th>
                            <th class="text-end">MRP (₹)</th>
                            <th class="text-end">Per Tab Rate (₹)</th>
                            <th class="text-center">Qty (Tabs)</th>
                            <th class="text-center">Disc %</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end" style="width: 12%;">Amount (₹)</th>
                            @if($bill->status === 'Completed')
                                <th class="text-center text-warning" style="width: 12%;"><i class="bi bi-arrow-return-left me-1"></i> Select Return</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bill->items as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <strong class="text-dark">{{ $item->product->name ?? 'Medicine' }}</strong>
                                </td>
                                <td><small class="text-muted">{{ $item->product->composition ?? '-' }}</small></td>
                                <td><span class="font-monospace">{{ $item->batch_no }}</span></td>
                                <td>{{ $item->expiry_date }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($item->mrp, 2) }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $item->quantity }}</td>
                                <td class="text-center">{{ number_format($item->discount_percent ?? 0, 1) }}%</td>
                                <td class="text-center">{{ number_format($item->gst_rate, 1) }}%</td>
                                <td class="text-end font-monospace fw-bold text-dark">₹ {{ number_format($item->total_amount, 2) }}</td>
                                @if($bill->status === 'Completed')
                                    <td class="text-center bg-warning-subtle">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <input class="form-check-input mt-0" type="checkbox" name="returns[{{ $item->id }}][selected]" value="1" id="chk_{{ $item->id }}" title="Check to select this item for return">
                                            <input type="number" name="returns[{{ $item->id }}][qty]" class="form-control form-control-sm text-center font-monospace fw-bold" style="width: 55px;" value="{{ $item->quantity }}" min="1" max="{{ $item->quantity }}">
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUMMARY FOOTER -->
        <div class="card-footer bg-light p-3 border-top">
            <div class="row justify-content-end">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Subtotal Base Amount:</span>
                        <strong class="font-monospace text-dark">₹ {{ number_format($bill->total_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-danger">
                        <span>Total Discount Amount:</span>
                        <strong class="font-monospace">- ₹ {{ number_format($bill->discount_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                        <span>GST Tax (CGST+SGST):</span>
                        <strong class="font-monospace text-dark">₹ {{ number_format($bill->gst_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                        <span>Round Off:</span>
                        <strong class="font-monospace text-dark">₹ {{ number_format($bill->round_off, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                        <span>Payment Mode:</span>
                        <strong class="font-monospace text-dark">{{ $bill->payment_mode }}</strong>
                    </div>
                    @if(!empty($bill->payment_details) && is_array($bill->payment_details))
                        <div class="p-2 bg-light rounded border my-2 font-monospace extra-small">
                            <div class="fw-bold text-success mb-1"><i class="bi bi-wallet2 me-1"></i> Payment Breakdown:</div>
                            @foreach($bill->payment_details as $pDetail)
                                <div class="d-flex justify-content-between text-dark">
                                    <span>{{ $pDetail['mode'] ?? 'Cash' }}:</span>
                                    <strong>₹ {{ number_format($pDetail['amount'] ?? 0, 2) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="d-flex justify-content-between py-2 my-2 bg-success text-white px-3 rounded-3 shadow-sm" style="background-color: #2E7D32 !important;">
                        <h5 class="fw-bold m-0 text-white">Net Paid Amount:</h5>
                        <h4 class="fw-extrabold font-monospace m-0 text-warning">₹ {{ number_format($bill->net_amount, 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        @if($bill->status !== 'Returned')
            <div class="card-footer bg-white p-3 border-top">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i> Need to process a return for this bill? Use the dedicated Sales Return page to select return quantities.
                    </div>
                    <a href="{{ route('sales-return.index', ['bill_no' => $bill->bill_no]) }}" class="btn btn-outline-danger btn-sm fw-bold">
                        <i class="bi bi-arrow-return-left me-1"></i> Open Sales Return Page
                    </a>
                </div>
            </div>
        @endif
    </div>

    <!-- AUDIT TRAIL LOG FOR ADMIN EDITS -->
    @php
        $audits = \App\Models\BillAudit::where('bill_id', $bill->id)->latest()->get();
    @endphp

    @if($audits->count() > 0)
        <div class="card dh-card shadow-sm border-0 mt-4">
            <div class="card-header bg-dark text-white py-2.5 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold m-0 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check text-warning"></i> Admin Edit Audit Trail History
                </h6>
                <span class="badge bg-warning text-dark font-monospace fw-bold">{{ $audits->count() }} Audit Log Entries</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Date & Time</th>
                                <th>Edited By Admin</th>
                                <th>Reason for Edit</th>
                                <th class="text-end pe-3">Audit Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($audits as $audit)
                                <tr>
                                    <td class="ps-3 font-monospace text-dark">{{ date('d-m-Y h:i A', strtotime($audit->created_at)) }}</td>
                                    <td><strong class="text-dark">{{ $audit->user_name }}</strong></td>
                                    <td><span class="badge bg-light text-dark border">{{ $audit->reason }}</span></td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary" onclick="alert('Original Customer: ' + @js($audit->original_data['customer_name'] ?? 'N/A') + '\nOriginal Phone: ' + @js($audit->original_data['customer_phone'] ?? 'N/A'))">
                                            <i class="bi bi-info-circle me-1"></i> View Snapshot
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
