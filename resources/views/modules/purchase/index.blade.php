@extends('layouts.admin')

@section('title', 'Purchase Orders & Stock Receiving - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold text-dark mb-0.5" style="letter-spacing: -0.3px;">PURCHASE MANAGEMENT & STOCK INWARD</h4>
                    <p class="text-muted extra-small mb-0">
                        Record Incoming Stock Batches, Vendor GST Invoices, & Stock Receiving
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('purchase.create') }}" class="btn btn-sm btn-success fw-bold font-monospace px-3" style="background-color: #16833B !important; border-color: #16833B !important;">
                    <i class="bi bi-cart-plus-fill me-1"></i> + ADD NEW PURCHASE
                </a>
            </div>
        </div>
    </div>

    <!-- PURCHASES LIST TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-receipt me-2 text-primary"></i> Recorded Purchase Orders Register
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Purchase No</th>
                            <th>Supplier Invoice No</th>
                            <th>Invoice Date</th>
                            <th>Wholesale Supplier</th>
                            <th>Items Received</th>
                            <th>Net Amount (₹)</th>
                            <th>Payment</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $po)
                            <tr>
                                <td><strong class="font-monospace text-dark">{{ $po->purchase_no }}</strong></td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $po->invoice_no }}</span></td>
                                <td>{{ indian_date($po->invoice_date) }}</td>
                                <td><strong>{{ $po->supplier->name }}</strong></td>
                                <td>{{ $po->items->count() }} Batches</td>
                                <td><strong class="text-success">{{ inr_format($po->net_amount) }}</strong></td>
                                <td><span class="badge bg-success-subtle text-success border border-success-subtle">{{ $po->payment_status }}</span></td>
                                <td>{{ $po->creator->name ?? 'Admin' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No purchase orders recorded yet. Click 'New Supplier Purchase Invoice' above.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW PURCHASE ENTRY MODAL -->
<div class="modal fade" id="newPurchaseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('purchase.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-cart-plus text-primary me-2"></i> Record Supplier Purchase Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Select Wholesale Supplier</label>
                        <select name="supplier_id" class="form-select" required>
                            <option value="">-- Choose Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }} (GSTIN: {{ $sup->gstin ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Supplier Invoice No</label>
                        <input type="text" name="invoice_no" class="form-control" placeholder="e.g. NDM/INV/9921" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Invoice Date</label>
                        <input type="date" name="invoice_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <!-- ITEM BATCH RECORD ROW -->
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-box-seam me-1"></i> Received Stock Batch Details</h6>
                
                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Select Medicine Product</label>
                            <select name="items[0][product_id]" class="form-select" required>
                                <option value="">-- Choose Product --</option>
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }} (HSN: {{ $prod->hsn_code }}, GST: {{ $prod->gst_rate }}%)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Batch Number</label>
                            <input type="text" name="items[0][batch_no]" class="form-control" placeholder="BATCH-102" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Expiry Date</label>
                            <input type="date" name="items[0][expiry_date]" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Received Qty</label>
                            <input type="number" name="items[0][quantity]" class="form-control" value="100" min="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Free Qty</label>
                            <input type="number" name="items[0][free_qty]" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Purchase Rate (₹)</label>
                            <input type="number" name="items[0][purchase_rate]" class="form-control" step="0.01" value="25.00" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">MRP (₹)</label>
                            <input type="number" name="items[0][mrp]" class="form-control" step="0.01" value="40.00" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Total Invoice Discount (₹)</label>
                    <input type="number" name="discount_amount" class="form-control" step="0.01" value="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">Save Purchase & Update Inventory</button>
            </div>
        </form>
    </div>
</div>
@endsection
