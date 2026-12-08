@extends('layouts.app')

@section('title', 'Purchase Order ' . $order->order_number . ' - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    @if(Auth::user()->isAdmin())
        <x-breadcrumb :items="[
            ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Purchase Requisitions', 'url' => route('outlet-po.admin-index')],
            ['label' => 'Order #' . $order->order_number]
        ]" />
    @else
        <x-breadcrumb :items="[
            ['label' => 'Purchase Orders', 'url' => route('outlet-po.index')],
            ['label' => 'My Orders', 'url' => route('outlet-po.my-orders')],
            ['label' => 'Order #' . $order->order_number]
        ]" />
    @endif

    <!-- TOP HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-primary text-white p-3 rounded-3 shadow-sm">
                <i class="bi bi-cart-check-fill fs-2"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h4 class="fw-bold m-0 text-dark">Purchase Order: {{ $order->order_number }}</h4>
                    @if($order->status === 'DRAFT')
                        <span class="badge bg-secondary px-3 py-1">DRAFT</span>
                    @elseif($order->status === 'SENT')
                        <span class="badge bg-warning text-dark px-3 py-1"><i class="bi bi-clock me-1"></i> SENT TO ADMIN</span>
                    @elseif($order->status === 'APPROVED')
                        <span class="badge bg-info text-dark px-3 py-1"><i class="bi bi-check-circle me-1"></i> APPROVED</span>
                    @elseif($order->status === 'DISPATCHED')
                        <span class="badge bg-primary px-3 py-1"><i class="bi bi-truck me-1"></i> DISPATCHED</span>
                    @elseif($order->status === 'COMPLETED')
                        <span class="badge bg-success px-3 py-1"><i class="bi bi-check-all me-1"></i> COMPLETED</span>
                    @elseif($order->status === 'REJECTED')
                        <span class="badge bg-danger px-3 py-1"><i class="bi bi-x-circle me-1"></i> REJECTED</span>
                    @endif
                </div>
                <p class="text-muted small mb-0">Requisition Document &bull; Created by: <strong>{{ $order->created_by_name }}</strong> on {{ $order->created_at->format('d-m-Y h:i A') }}</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('outlet-po.print', $order->id) }}" class="btn btn-outline-secondary fw-bold shadow-sm" target="_blank">
                <i class="bi bi-printer me-1"></i> Print Order
            </a>
            <a href="{{ route('outlet-po.export', $order->id) }}" class="btn btn-outline-success fw-bold shadow-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- METADATA CARD -->
    <div class="card dh-card shadow-sm mb-3">
        <div class="card-body p-3">
            <div class="row g-3 text-dark">
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Requesting Outlet</small>
                    <strong class="fs-6 text-primary">{{ $order->outlet_name_snapshot }}</strong>
                    <div class="small text-muted font-monospace">Code: {{ $order->outlet_code_snapshot }}</div>
                </div>
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Outlet State & GSTIN</small>
                    <strong class="fs-6">{{ $order->outlet_state_snapshot }}</strong>
                    <div class="small text-muted font-monospace">GSTIN: {{ $order->outlet_gstin_snapshot }}</div>
                </div>
                <div class="col-md-3 border-end">
                    <small class="text-muted uppercase d-block extra-small">Order Summary</small>
                    <strong class="fs-6">{{ $order->total_items }} Items &bull; {{ $order->total_qty }} Units</strong>
                    <div class="small text-success font-monospace fw-bold">Est. Value: ₹ {{ number_format($order->total_discount_amount, 2) }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted uppercase d-block extra-small">Workflow Timestamps</small>
                    <div class="extra-small">Sent: <strong>{{ $order->sent_at ? $order->sent_at->format('d-m-Y h:i A') : 'N/A' }}</strong></div>
                    <div class="extra-small">Approved: <strong>{{ $order->approved_at ? $order->approved_at->format('d-m-Y h:i A') : 'N/A' }}</strong></div>
                    <div class="extra-small">Dispatched: <strong>{{ $order->dispatched_at ? $order->dispatched_at->format('d-m-Y h:i A') : 'N/A' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ITEMS TABLE -->
    <div class="card dh-card shadow-sm overflow-hidden mb-3">
        <div class="card-header bg-dark text-white py-2.5">
            <h6 class="m-0 fw-bold"><i class="bi bi-list-check me-2"></i> REQUISITION PRODUCTS LIST</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 4%;">#</th>
                        <th>PRODUCT CODE</th>
                        <th style="width: 25%;">PRODUCT NAME</th>
                        <th style="width: 22%;">SALT COMPOSITION</th>
                        <th>PACK SIZE</th>
                        <th class="text-center">ORDER QTY</th>
                        <th class="text-center">LIVE WH STOCK</th>
                        <th class="text-end">MRP (₹)</th>
                        <th class="text-end">D.PRICE (₹)</th>
                        <th class="text-end">TOTAL AMOUNT (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $index => $item)
                        @php
                            $packMrp = (float) $item->mrp_snapshot;
                            $packDprice = (float) $item->discount_price_snapshot;
                            $qty = (int) $item->order_qty;
                            $lineTotal = $packDprice * $qty;

                            $liveWhStock = $item->product ? $item->product->batches->sum('stock_qty') : 0;
                        @endphp
                        <tr>
                            <td class="text-center font-monospace">{{ $index + 1 }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $item->product_code }}</span></td>
                            <td>
                                <strong class="text-dark d-block">{{ $item->product_name_snapshot }}</strong>
                            </td>
                            <td><small class="text-muted">{{ $item->salt_composition_snapshot }}</small></td>
                            <td><span class="badge bg-light text-secondary border extra-small">{{ $item->pack_size_snapshot }}</span></td>
                            <td class="text-center font-monospace fw-bold fs-6 text-primary">{{ $qty }}</td>
                            <td class="text-center font-monospace fw-bold text-success">{{ $liveWhStock }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($packMrp, 2) }}</td>
                            <td class="text-end font-monospace font-semibold">₹ {{ number_format($packDprice, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-dark">₹ {{ number_format($lineTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- FOOTER TOTALS -->
        <div class="card-footer bg-light p-3 border-top">
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Total Requisition Items:</span>
                        <strong class="font-monospace">{{ $order->total_items }} Items</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Total Requisition Quantity:</span>
                        <strong class="font-monospace">{{ $order->total_qty }} Units</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Total MRP Value:</span>
                        <strong class="font-monospace">₹ {{ number_format($order->total_mrp_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 my-1 bg-dark text-white px-3 rounded shadow-sm">
                        <span class="uppercase fw-bold text-white">Estimated Net Requisition:</span>
                        <strong class="font-monospace fs-5 text-warning">₹ {{ number_format($order->total_discount_amount, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ADMIN CONTROLS BANNER -->
    @if(Auth::user()->isAdmin())
        <div class="card dh-card shadow-sm p-3 mb-3 bg-light border-primary">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <strong class="text-dark d-block fs-6"><i class="bi bi-shield-check text-primary me-1"></i> Admin Order Management Actions</strong>
                    <span class="text-muted extra-small">Approving or fulfilling this order triggers stock transfer workflows</span>
                </div>
                <div class="d-flex gap-2">
                    @if($order->status === 'SENT')
                        <form method="POST" action="{{ route('outlet-po.approve', $order->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-success fw-bold px-4">
                                <i class="bi bi-check-circle me-1"></i> Approve Order
                            </button>
                        </form>
                        <form method="POST" action="{{ route('outlet-po.reject', $order->id) }}" onsubmit="return confirm('Reject this order?')">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger fw-bold px-3">
                                <i class="bi bi-x-circle me-1"></i> Reject Order
                            </button>
                        </form>
                    @elseif($order->status === 'APPROVED')
                        <form method="POST" action="{{ route('outlet-po.fulfill', $order->id) }}" onsubmit="return confirm('Fulfill order and dispatch stock from Central Warehouse?')">
                            @csrf
                            <button type="submit" class="btn btn-primary fw-bold px-4">
                                <i class="bi bi-box-arrow-right me-1"></i> Fulfill & Dispatch Stock Transfer
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
