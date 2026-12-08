@extends('layouts.app')

@section('title', 'My Orders — DavaHome Storefront')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="bi bi-bag-check text-emerald-600 me-2"></i>My Online Orders</h4>
        <a href="{{ route('storefront.shop') }}" class="btn btn-emerald btn-sm text-white fw-bold" style="background-color: #059669;"><i class="bi bi-plus-circle me-1"></i>New Order</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light extra-small text-uppercase">
                        <tr>
                            <th class="ps-3">Order Number</th>
                            <th>Fulfillment</th>
                            <th>Date</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-dark">{{ $order->order_number }}</td>
                            <td><span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $order->fulfillment_type) }}</span></td>
                            <td class="small text-muted">{{ $order->created_at->format('d M Y h:i A') }}</td>
                            <td class="fw-bold text-emerald-700">₹{{ number_format($order->total_amount, 2) }}</td>
                            <td><span class="badge bg-secondary-subtle text-secondary border">{{ $order->payment_mode }} ({{ $order->payment_status }})</span></td>
                            <td><span class="badge {{ $order->status_badge }} px-2 py-1 border">{{ str_replace('_', ' ', $order->status) }}</span></td>
                            <td class="text-end pe-3">
                                <a href="{{ route('storefront.orders.show', $order->id) }}" class="btn btn-xs btn-sm btn-outline-emerald fw-bold">
                                    <i class="bi bi-eye me-1"></i>View Details
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox display-4 opacity-50 d-block mb-2"></i>
                                <h6>No Online Orders Placed Yet</h6>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
