@extends('layouts.app')

@section('title', 'Admin Edit Bill - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Sales History', 'url' => route('billing.history')],
        ['label' => 'Edit Bill #' . $bill->bill_no]
    ]" />

    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3.5 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="text-white p-3 rounded-3 shadow-sm d-flex align-items-center justify-content-center bg-danger" style="width: 48px; height: 48px;">
                <i class="bi bi-shield-lock-fill fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">Admin Authorized Invoice Edit</h4>
                <p class="text-muted small mb-0">Invoice: <strong class="font-monospace text-dark">{{ $bill->bill_no }}</strong> | Bill Date: {{ date('d-m-Y h:i A', strtotime($bill->bill_date)) }}</p>
            </div>
        </div>
    </div>

    <!-- AUDIT SECURITY NOTICE -->
    <div class="alert alert-warning border-warning d-flex align-items-center gap-3 p-3 shadow-sm mb-4">
        <i class="bi bi-shield-exclamation text-warning fs-2"></i>
        <div>
            <strong class="d-block text-dark mb-0.5">ADMIN SECURITY AUDIT NOTICE</strong>
            <span class="small text-secondary">
                Any modifications to customer, doctor, or billing details will be recorded in the audit log with your timestamp and reason.
            </span>
        </div>
    </div>

    <!-- EDIT FORM CARD -->
    <div class="card dh-card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-bold m-0 text-dark">Authorized Modifications for Bill {{ $bill->bill_no }}</h6>
        </div>
        <div class="card-body p-4 bg-light-subtle">
            <form action="{{ route('billing.admin-update', $bill->id) }}" method="POST">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-bold text-dark mb-1">CUSTOMER / PATIENT NAME *</label>
                        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $bill->customer_name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-bold text-dark mb-1">CUSTOMER MOBILE NUMBER *</label>
                        <input type="text" name="customer_phone" class="form-control font-monospace" value="{{ old('customer_phone', $bill->customer_phone) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-bold text-dark mb-1">PRESCRIBING DOCTOR *</label>
                        <input type="text" name="doctor_name" class="form-control" value="{{ old('doctor_name', $bill->doctor_name) }}" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label extra-small fw-bold text-danger mb-1">MANDATORY ADMIN EDIT REASON *</label>
                    <textarea name="edit_reason" class="form-control" rows="3" placeholder="Please specify the reason for modifying this invoice (e.g. Corrected patient name spelling / Updated customer mobile number)..." required></textarea>
                    <div class="form-text extra-small text-muted">This reason will be attached to the audit trail permanently.</div>
                </div>

                <!-- READ-ONLY ITEMS PREVIEW -->
                <div class="card border mb-4">
                    <div class="card-header bg-light py-2">
                        <span class="fw-bold extra-small text-dark">INVOICE ITEMS</span>
                    </div>

                    <div class="card-body p-0">
                        <table class="table table-sm align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-3">Medicine / Product</th>
                                    <th>Batch</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">MRP</th>
                                    <th class="text-end pe-3">Total (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bill->items as $item)
                                    <tr>
                                        <td class="ps-3"><strong>{{ $item->product ? $item->product->name : 'Medicine Item' }}</strong></td>
                                        <td><span class="font-monospace text-secondary">{{ $item->batch_no }}</span></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border font-monospace">{{ $item->quantity }}</span></td>
                                        <td class="text-end">₹ {{ number_format($item->mrp, 2) }}</td>
                                        <td class="text-end pe-3"><strong class="font-monospace text-success">₹ {{ number_format($item->total_amount, 2) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-2">
                    <a href="{{ route('billing.show', $bill->id) }}" class="btn btn-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-danger fw-bold px-4 py-2 shadow-sm" style="background-color: #D32F2F;">
                        <i class="bi bi-shield-check me-1"></i> Save Changes & Write Audit Log
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
