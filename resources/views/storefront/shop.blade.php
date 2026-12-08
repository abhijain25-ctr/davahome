@extends('layouts.app')

@section('title', 'DavaHome Digital Pharmacy Storefront')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Storefront Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 bg-emerald-700 text-white p-4 rounded-3 shadow-sm" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-shop me-2"></i>DavaHome Online Pharmacy</h2>
            <p class="mb-0 text-emerald-100">Genuine Medicines, Express Home Delivery & Store Pickup</p>
        </div>
        <div>
            <a href="{{ route('storefront.cart') }}" class="btn btn-light fw-bold text-emerald-800 shadow-sm">
                <i class="bi bi-cart-fill text-emerald-600 me-1"></i>View Cart
            </a>
            <a href="{{ route('storefront.orders') }}" class="btn btn-outline-light ms-2 fw-semibold">
                <i class="bi bi-bag-check me-1"></i>My Orders
            </a>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('storefront.shop') }}" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search medicine name, salt composition..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select" onchange="this.form.submit()">
                        <option value="">All Products</option>
                        <option value="otc" {{ request('category') === 'otc' ? 'selected' : '' }}>OTC / Healthcare</option>
                        <option value="rx" {{ request('category') === 'rx' ? 'selected' : '' }}>Prescription Required (Rx)</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-emerald text-white fw-bold w-100" style="background-color: #059669;"><i class="bi bi-filter me-1"></i>Filter</button>
                    <a href="{{ route('storefront.shop') }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="row g-3">
        @forelse($products as $p)
        <div class="col-xl-3 col-lg-4 col-md-6">
            <div class="card h-100 border-0 shadow-sm hover-shadow transition">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-light text-dark border font-monospace" style="font-size:0.75rem;">{{ $p->product_code }}</span>
                            @if($p->is_prescription_required)
                                <span class="badge bg-rose-100 text-rose-800 border border-rose-300" style="font-size:0.75rem;"><i class="bi bi-file-earmark-medical me-1"></i>Rx Required</span>
                            @else
                                <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300" style="font-size:0.75rem;">OTC</span>
                            @endif
                        </div>
                        <h6 class="fw-bold text-dark mb-1">{{ $p->name }}</h6>
                        <p class="small text-muted mb-2" style="font-size:0.8rem;">{{ Str::limit($p->composition ?: 'Generic Composition', 45) }}</p>
                        <div class="extra-small text-secondary mb-3">Pack: {{ $p->pack_size ?: '1x10' }}</div>
                    </div>

                    <div>
                        <div class="d-flex align-items-baseline gap-2 mb-3">
                            <span class="fs-5 fw-bold text-emerald-700">₹{{ number_format($p->online_selling_price ?: ($p->batches->first()?->selling_price ?? 50), 2) }}</span>
                            @if($p->batches->first()?->mrp)
                                <span class="small text-muted text-decoration-line-through">₹{{ number_format($p->batches->first()->mrp, 2) }}</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('storefront.cart.add') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-emerald btn-sm w-100 text-white fw-bold" style="background-color: #059669;">
                                <i class="bi bi-cart-plus me-1"></i>Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-capsule display-4 text-muted opacity-50 d-block mb-3"></i>
            <h5>No products found</h5>
            <p class="small">Try searching with a different product name or composition.</p>
        </div>
        @endforelse
    </div>

    @if($products->hasPages())
    <div class="mt-4">
        {{ $products->links() }}
    </div>
    @endif
</div>
@endsection
