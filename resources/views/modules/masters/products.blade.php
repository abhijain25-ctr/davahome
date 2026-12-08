@extends('layouts.app')

@section('title', 'Product Master Catalog - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white p-3 rounded-3 shadow-sm" style="background-color: #2E7D32 !important;">
                <i class="bi bi-capsule fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 text-dark">Product Master Catalog</h4>
                <p class="text-muted small mb-0">Indian HSN Code (3004), Salt Compositions, GST Rates, & Drug Classification (OTC / H / H1 / X / Other).</p>
            </div>
        </div>
        <button type="button" class="btn btn-success fw-bold shadow-sm" style="background-color: #2E7D32;" data-bs-toggle="modal" data-bs-target="#newProductModal">
            <i class="bi bi-plus-lg me-1"></i> Add New Medicine Product
        </button>
    </div>

    <!-- PRODUCTS TABLE -->
    <div class="card dh-card">
        <div class="card-header-clean bg-light">
            <div class="d-flex align-items-center justify-content-between w-100">
                <h6 class="fw-bold m-0 text-dark">
                    <i class="bi bi-list-stars me-2 text-success"></i> Registered Medicine Master Database
                </h6>
                <form action="{{ route('masters.products') }}" method="GET" class="d-flex gap-2" style="width: 320px;">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search product or salt composition..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Product Name & Composition</th>
                            <th>Company</th>
                            <th>HSN Code</th>
                            <th>Drug Class</th>
                            <th>Pack / Unit</th>
                            <th>GST %</th>
                            <th>Total Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $p)
                            @php
                                $dClass = strtoupper($p->drug_class ?? $p->schedule ?? 'OTC');
                            @endphp
                            <tr>
                                <td>
                                    <strong class="text-dark fs-6">{{ $p->name }}</strong>
                                    <small class="text-muted d-block">{{ $p->composition ?? 'Generic Salt' }}</small>
                                </td>
                                <td><strong>{{ $p->company->name ?? 'Pharma' }}</strong></td>
                                <td><span class="font-monospace text-dark">{{ $p->hsn_code }}</span></td>
                                <td>
                                    @if($dClass === 'H1')
                                        <span class="badge" style="color: #DC2626; background: #FEF2F2; border: 1px solid #FCA5A5; font-weight: 700;">🔴 H1 (Rx Required)</span>
                                    @elseif($dClass === 'H')
                                        <span class="badge" style="color: #D97706; background: #FFFBEB; border: 1px solid #FCD34D; font-weight: 700;">H (Prescription)</span>
                                    @elseif($dClass === 'X')
                                        <span class="badge" style="color: #7C2D12; background: #FFEDD5; border: 1px solid #FDBA74; font-weight: 700;">X (Narcotics)</span>
                                    @elseif($dClass === 'OTHER')
                                        <span class="badge bg-secondary text-white">Other</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">OTC</span>
                                    @endif
                                </td>
                                <td>{{ $p->unit }} of {{ $p->pack_size }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $p->gst_rate }}% GST</span></td>
                                <td>
                                    <strong class="{{ $p->totalStock() <= $p->min_stock_level ? 'text-danger' : 'text-success' }} fs-6">
                                        {{ $p->totalStock() }}
                                    </strong>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 py-0.5" data-bs-toggle="modal" data-bs-target="#editProductModal{{ $p->id }}">
                                        <i class="bi bi-pencil-square me-1"></i> Edit
                                    </button>

                                    <!-- EDIT PRODUCT MODAL -->
                                    <div class="modal fade" id="editProductModal{{ $p->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <form action="{{ route('masters.update-product', $p->id) }}" method="POST" class="modal-content">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> Edit Product Master — {{ $p->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold small">Medicine Product Name</label>
                                                            <input type="text" name="name" class="form-control" value="{{ $p->name }}" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold small">Salt Composition</label>
                                                            <input type="text" name="composition" class="form-control" value="{{ $p->composition }}">
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold small">Manufacturer Company</label>
                                                            <select name="company_id" class="form-select" required>
                                                                @foreach($companies as $comp)
                                                                    <option value="{{ $comp->id }}" {{ $p->company_id == $comp->id ? 'selected' : '' }}>{{ $comp->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold small">Indian HSN Code</label>
                                                            <input type="text" name="hsn_code" class="form-control" value="{{ $p->hsn_code }}" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold small">DRUG CLASS *</label>
                                                            <select name="drug_class" class="form-select border-primary fw-bold" required>
                                                                <option value="OTC" {{ $dClass === 'OTC' ? 'selected' : '' }}>OTC</option>
                                                                <option value="H" {{ $dClass === 'H' ? 'selected' : '' }}>H</option>
                                                                <option value="H1" {{ $dClass === 'H1' ? 'selected' : '' }}>H1</option>
                                                                <option value="X" {{ $dClass === 'X' ? 'selected' : '' }}>X</option>
                                                                <option value="Other" {{ $dClass === 'OTHER' ? 'selected' : '' }}>Other</option>
                                                            </select>
                                                            <div class="form-text text-muted" style="font-size: 11px;">Select the applicable drug classification for this product.</div>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-semibold small">Packaging Type</label>
                                                            <select name="unit" class="form-select" required>
                                                                <option value="Strip" {{ $p->unit == 'Strip' ? 'selected' : '' }}>Strip</option>
                                                                <option value="Bottle" {{ $p->unit == 'Bottle' ? 'selected' : '' }}>Bottle</option>
                                                                <option value="Box" {{ $p->unit == 'Box' ? 'selected' : '' }}>Box</option>
                                                                <option value="Tube" {{ $p->unit == 'Tube' ? 'selected' : '' }}>Tube</option>
                                                                <option value="Vial" {{ $p->unit == 'Vial' ? 'selected' : '' }}>Vial</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-semibold small">Pack Size</label>
                                                            <input type="text" name="pack_size" class="form-control" value="{{ $p->pack_size }}" required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-semibold small">Default Selling Unit</label>
                                                            <select name="selling_unit" class="form-select" required>
                                                                <option value="Strip" {{ ($p->selling_unit ?? 'Strip') == 'Strip' ? 'selected' : '' }}>Strip (Full Pack)</option>
                                                                <option value="Tablet" {{ ($p->selling_unit ?? '') == 'Tablet' ? 'selected' : '' }}>Tablet (Single)</option>
                                                                <option value="Capsule" {{ ($p->selling_unit ?? '') == 'Capsule' ? 'selected' : '' }}>Capsule (Single)</option>
                                                                <option value="Bottle" {{ ($p->selling_unit ?? '') == 'Bottle' ? 'selected' : '' }}>Bottle</option>
                                                                <option value="Tube" {{ ($p->selling_unit ?? '') == 'Tube' ? 'selected' : '' }}>Tube</option>
                                                                <option value="Vial" {{ ($p->selling_unit ?? '') == 'Vial' ? 'selected' : '' }}>Vial</option>
                                                                <option value="Sachet" {{ ($p->selling_unit ?? '') == 'Sachet' ? 'selected' : '' }}>Sachet</option>
                                                                <option value="Piece" {{ ($p->selling_unit ?? '') == 'Piece' ? 'selected' : '' }}>Piece</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-semibold small">Units Per Pack</label>
                                                            <input type="number" name="units_per_pack" class="form-control" value="{{ $p->units_per_pack ?? 10 }}" min="1" required>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold small">Indian GST Rate (%)</label>
                                                            <select name="gst_rate" class="form-select" required>
                                                                <option value="12.00" {{ $p->gst_rate == 12 ? 'selected' : '' }}>12% GST (Standard Pharma)</option>
                                                                <option value="5.00" {{ $p->gst_rate == 5 ? 'selected' : '' }}>5% GST (Essential Life-Saving)</option>
                                                                <option value="18.00" {{ $p->gst_rate == 18 ? 'selected' : '' }}>18% GST (Cosmetics / Food Supp)</option>
                                                                <option value="0.00" {{ $p->gst_rate == 0 ? 'selected' : '' }}>0% Exempted</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold small">Min Reorder Stock</label>
                                                            <input type="number" name="min_stock_level" class="form-control" value="{{ $p->min_stock_level }}" min="0" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary fw-bold">Update Product Master</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No products found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                {{ $products->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>

<!-- NEW PRODUCT MODAL -->
<div class="modal fade" id="newProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('masters.store-product') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-capsule text-success me-2"></i> Register New Medicine Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Medicine Product Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Augmentin 625 Duo Tablet" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Salt Composition</label>
                        <input type="text" name="composition" class="form-control" placeholder="e.g. Amoxicillin 500mg + Clavulanic Acid 125mg">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Manufacturer Company</label>
                        <select name="company_id" class="form-select" required>
                            <option value="">-- Choose Company --</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Indian HSN Code</label>
                        <input type="text" name="hsn_code" class="form-control" value="30049060" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">DRUG CLASS *</label>
                        <select name="drug_class" class="form-select border-success fw-bold" required>
                            <option value="OTC" selected>OTC</option>
                            <option value="H">H</option>
                            <option value="H1">H1</option>
                            <option value="X">X</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="form-text text-muted" style="font-size: 11px;">Select the applicable drug classification for this product.</div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Packaging Type</label>
                        <select name="unit" class="form-select" required>
                            <option value="Strip">Strip</option>
                            <option value="Bottle">Bottle</option>
                            <option value="Box">Box</option>
                            <option value="Tube">Tube</option>
                            <option value="Vial">Vial</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Pack Size</label>
                        <input type="text" name="pack_size" class="form-control" value="1x10" placeholder="e.g. 1x10, 1x15, 100ml" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Default Selling Unit</label>
                        <select name="selling_unit" class="form-select" required>
                            <option value="Strip" selected>Strip (Full Pack)</option>
                            <option value="Tablet">Tablet (Single)</option>
                            <option value="Capsule">Capsule (Single)</option>
                            <option value="Bottle">Bottle</option>
                            <option value="Tube">Tube</option>
                            <option value="Vial">Vial</option>
                            <option value="Sachet">Sachet</option>
                            <option value="Piece">Piece</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Units Per Pack</label>
                        <input type="number" name="units_per_pack" class="form-control" value="10" min="1" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Indian GST Rate (%)</label>
                        <select name="gst_rate" class="form-select" required>
                            <option value="12.00">12% GST (Standard Pharma)</option>
                            <option value="5.00">5% GST (Essential Life-Saving)</option>
                            <option value="18.00">18% GST (Cosmetics / Food Supp)</option>
                            <option value="0.00">0% Exempted</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Min Reorder Stock</label>
                        <input type="number" name="min_stock_level" class="form-control" value="15" min="0" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold" style="background-color: #2E7D32;">Save Product Master</button>
            </div>
        </form>
    </div>
</div>
@endsection
