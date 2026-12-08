@extends('layouts.app')

@section('title', 'Purchase Return - DAVAHOME RX POS')

@section('content')
<div class="container-fluid px-3 py-2">

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-arrow-return-left text-danger me-2"></i> Supplier Purchase Return Module
            </h5>
            <small class="text-muted">Return Damaged/Expired Stock to Distributors & Adjust Payables</small>
        </div>
        <a href="{{ route('purchase.history') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i> Purchase History
        </a>
    </div>

    <!-- RECENT PAID PURCHASES TO RETURN -->
    <div class="card dh-card shadow-sm mb-3">
        <div class="card-header-clean bg-white border-bottom py-2 px-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-card-list me-1"></i> Select Paid Purchase Order to Process Return</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Purchase Order #</th>
                            <th>Date</th>
                            <th>Supplier Inv #</th>
                            <th>Distributor</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Net Amount (₹)</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                            <tr>
                                <td class="font-monospace fw-bold text-dark">{{ $p->purchase_no }}</td>
                                <td class="font-monospace">{{ indian_date($p->invoice_date) }}</td>
                                <td class="font-monospace text-primary fw-bold">{{ $p->invoice_no }}</td>
                                <td><strong class="text-dark">{{ $p->supplier->name ?? 'N/A' }}</strong></td>
                                <td class="text-center"><span class="badge bg-light text-dark border font-monospace">{{ $p->items->count() }} Products</span></td>
                                <td class="text-end font-monospace fw-bold text-success">inr_format({{ $p->net_amount }})</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 fw-bold" data-bs-toggle="modal" data-bs-target="#returnModal{{ $p->id }}">
                                        <i class="bi bi-arrow-return-left me-1"></i> Process Return
                                    </button>
                                </td>
                            </tr>

                            <!-- PURCHASE RETURN MODAL -->
                            <div class="modal fade" id="returnModal{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-arrow-return-left me-2"></i> Purchase Return for Inv #{{ $p->invoice_no }}</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="{{ route('purchase.store-return') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="purchase_id" value="{{ $p->id }}">

                                            <div class="modal-body p-3">
                                                <div class="mb-3">
                                                    <label class="form-label extra-small fw-bold mb-1">Reason for Return *</label>
                                                    <input type="text" class="form-control form-control-sm" name="reason" required placeholder="e.g. Damaged stock / Near Expiry returned to distributor">
                                                </div>

                                                <h6 class="fw-bold fs-6 border-bottom pb-1 mb-2">Select Items & Return Quantities</h6>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm align-middle" style="font-size: 0.8rem;">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>Product</th>
                                                                <th>Batch</th>
                                                                <th class="text-center">Purchased Qty</th>
                                                                <th class="text-end">PTR (₹)</th>
                                                                <th class="text-center" style="width: 120px;">Return Qty *</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($p->items as $itemIndex => $pItem)
                                                                <tr>
                                                                    <td>
                                                                        <strong class="text-dark d-block">{{ $pItem->product->name ?? 'Medicine' }}</strong>
                                                                        <input type="hidden" name="items[{{ $itemIndex }}][purchase_item_id]" value="{{ $pItem->id }}">
                                                                    </td>
                                                                    <td class="font-monospace fw-bold">{{ $pItem->batch_no }}</td>
                                                                    <td class="text-center font-monospace">{{ $pItem->quantity }} Strips</td>
                                                                    <td class="text-end font-monospace">inr_format({{ $pItem->purchase_rate }})</td>
                                                                    <td>
                                                                        <input type="number" class="form-control form-control-sm text-center fw-bold text-danger" name="items[{{ $itemIndex }}][return_qty]" value="0" min="0" max="{{ $pItem->quantity }}">
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light p-2">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-sm btn-danger fw-bold"><i class="bi bi-check-circle me-1"></i> Confirm & Reduce Stock</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No completed paid purchases available for return.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
