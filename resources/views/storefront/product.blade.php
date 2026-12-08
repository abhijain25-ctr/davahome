@extends('layouts.app')

@section('title', $product->name . ' - DavaHome Pharmacy Storefront')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="mb-3">
        <a href="{{ route('storefront.shop') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Shop
        </a>
    </div>

    <div class="card border-0 shadow-sm p-4">
        <div class="row g-4">
            <div class="col-md-5 text-center">
                <div class="p-4 bg-light rounded-3 d-flex align-items-center justify-content-center" style="min-height: 250px;">
                    <i class="bi bi-capsule display-1 text-emerald-600" style="color: #059669;"></i>
                </div>
            </div>
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-light text-dark border font-monospace">{{ $product->product_code }}</span>
                    @if($product->is_prescription_required)
                        <span class="badge bg-danger text-white"><i class="bi bi-file-earmark-medical me-1"></i>Prescription Required (Rx)</span>
                    @else
                        <span class="badge bg-success text-white">OTC / Non-Prescription</span>
                    @endif
                </div>

                <h3 class="fw-bold text-dark mb-2">{{ $product->name }}</h3>
                <p class="text-muted mb-3"><strong>Composition:</strong> {{ $product->composition ?: 'Generic Composition' }}</p>

                <div class="mb-3">
                    <span class="fs-3 fw-bold text-success" style="color: #059669;">₹{{ number_format($product->online_selling_price ?: ($product->batches->first()?->selling_price ?? 50), 2) }}</span>
                    @if($product->batches->first()?->mrp)
                        <span class="text-muted text-decoration-line-through ms-2">MRP ₹{{ number_format($product->batches->first()->mrp, 2) }}</span>
                    @endif
                </div>

                <div class="mb-4">
                    <span class="small text-secondary d-block">Pack Size: {{ $product->pack_size ?: '1x10' }}</span>
                    <span class="small text-secondary d-block">Manufacturer: {{ $product->manufacturer ?: 'Standard Pharma' }}</span>
                </div>

                <form method="POST" action="{{ route('storefront.cart.add') }}" class="row g-2 align-items-center">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="col-auto">
                        <label for="quantity" class="col-form-label fw-bold">Qty:</label>
                    </div>
                    <div class="col-auto">
                        <input type="number" name="quantity" id="quantity" class="form-control" value="1" min="1" max="100" style="width: 80px;">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-success text-white fw-bold px-4" style="background-color: #059669;">
                            <i class="bi bi-cart-plus me-1"></i>Add to Cart
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
