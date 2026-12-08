@extends('layouts.app')

@section('title', 'Your Shopping Cart — DavaHome Storefront')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="bi bi-cart3 text-emerald-600 me-2"></i>Your Shopping Cart</h4>
        <a href="{{ route('storefront.shop') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Continue Shopping</a>
    </div>

    @if(empty($cart['items']))
    <div class="card border-0 shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-cart-x display-3 text-muted opacity-50 mb-3 d-block"></i>
            <h5>Your cart is empty</h5>
            <p class="text-muted small">Explore our digital catalogue and add genuine medicines to your cart.</p>
            <a href="{{ route('storefront.shop') }}" class="btn btn-emerald text-white fw-bold px-4" style="background-color: #059669;">Browse Medicines</a>
        </div>
    </div>
    @else
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Cart Items ({{ $cart['item_count'] }})</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light extra-small text-uppercase">
                                <tr>
                                    <th class="ps-3">Item</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Tax (GST)</th>
                                    <th class="text-end pe-3">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cart['items'] as $item)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $item['name'] }}</div>
                                        <div class="small text-muted">{{ $item['composition'] }}</div>
                                        @if($item['is_rx_required'])
                                            <span class="badge bg-warning-subtle text-warning-emphasis border extra-small mt-1"><i class="bi bi-file-earmark-medical me-1"></i>Rx Required</span>
                                        @endif
                                    </td>
                                    <td>₹{{ number_format($item['unit_price'], 2) }}</td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1">{{ $item['quantity'] }}</span></td>
                                    <td>{{ $item['gst_rate'] }}%</td>
                                    <td class="text-end pe-3 fw-bold text-success">₹{{ number_format($item['total_price'], 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Order Summary</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold">₹{{ number_format($cart['subtotal'], 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Estimated GST</span>
                        <span class="fw-semibold">₹{{ number_format($cart['tax_amount'], 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span class="fw-semibold">₹{{ number_format($cart['delivery_charge'], 2) }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-dark mb-4">
                        <span>Total Payable</span>
                        <span class="text-emerald-700">₹{{ number_format($cart['total_amount'], 2) }}</span>
                    </div>

                    <a href="{{ route('storefront.checkout') }}" class="btn btn-emerald w-100 text-white fw-bold py-2 shadow-sm" style="background-color: #059669;">
                        Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
