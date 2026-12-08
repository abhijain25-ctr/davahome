@extends('layouts.app')

@section('title', 'Order Details — ' . $order->order_number)

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Order Details — <span class="font-monospace text-emerald-700">{{ $order->order_number }}</span></h4>
            <span class="badge {{ $order->status_badge }} border px-3 py-1 fs-6">{{ str_replace('_', ' ', $order->status) }}</span>
        </div>
        <a href="{{ route('storefront.orders') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to My Orders</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Ordered Items</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light extra-small text-uppercase">
                                <tr>
                                    <th class="ps-3">Item</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th class="text-end pe-3">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $item->product->name ?? 'Product' }}</div>
                                        <div class="small text-muted">{{ $item->product->composition ?? '' }}</div>
                                    </td>
                                    <td>₹{{ number_format($item->unit_price, 2) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-end pe-3 fw-bold">₹{{ number_format($item->total_price, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Delivery Address</h6>
                </div>
                <div class="card-body">
                    <div class="fw-bold text-dark">{{ $order->delivery_address_snapshot['recipient_name'] ?? 'Customer' }}</div>
                    <div class="small text-muted mb-2"><i class="bi bi-telephone me-1"></i>{{ $order->delivery_address_snapshot['phone'] ?? '' }}</div>
                    <div class="small text-secondary">{{ $order->delivery_address_snapshot['address_line'] ?? '' }}, {{ $order->delivery_address_snapshot['city'] ?? '' }} - {{ $order->delivery_address_snapshot['pincode'] ?? '' }}</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Payment Summary</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>₹{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">GST Tax</span>
                        <span>₹{{ number_format($order->tax_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span>₹{{ number_format($order->delivery_charge, 2) }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-emerald-700">
                        <span>Total</span>
                        <span>₹{{ number_format($order->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
