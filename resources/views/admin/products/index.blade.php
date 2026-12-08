@extends('layouts.admin')

@section('title', 'Product Master - DAVAHOME Admin')

@section('content')
<div class="container-fluid p-0">

    <!-- PAGE HEADER -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold text-dark mb-0.5" style="letter-spacing: -0.3px;">PRODUCT MASTER</h4>
                    <p class="text-muted extra-small mb-0">
                        Central Medicine Catalog, Salt Compositions, HSN Codes, & GST Tax Profiles
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-success fw-bold font-monospace px-3" style="background-color: #16833B !important; border-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#createProductModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> + ADD PRODUCT
                </button>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show extra-small py-2 px-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show extra-small py-2 px-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- FILTERS & SEARCH -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-end extra-small">
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted mb-1">SEARCH PRODUCT NAME / SALT / CODE / HSN</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="Paracetamol / PRD-00001..." value="{{ $search }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted mb-1">MANUFACTURER / COMPANY</label>
                <select name="company_id" class="form-select form-select-sm">
                    <option value="All">All Manufacturers</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" {{ $companyFilter == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted mb-1">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="All" {{ $statusFilter == 'All' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ $statusFilter == 'active' ? 'selected' : '' }}>ACTIVE</option>
                    <option value="inactive" {{ $statusFilter == 'inactive' ? 'selected' : '' }}>INACTIVE</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark fw-bold flex-grow-1 py-1.5">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-danger fw-bold py-1.5">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- PRODUCT MASTER TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>PRODUCT CODE</th>
                        <th>PRODUCT NAME</th>
                        <th>GENERIC / SALT COMPOSITION</th>
                        <th>PACK SIZE</th>
                        <th>MANUFACTURER</th>
                        <th>HSN</th>
                        <th>GST %</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $p)
                        <tr>
                            <td>
                                <span class="font-monospace fw-bold text-dark">{{ $p->product_code }}</span>
                            </td>
                            <td>
                                <strong class="text-dark d-block fs-7">{{ $p->name }}</strong>
                            </td>
                            <td>
                                <span class="text-muted italic">{{ $p->composition ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="font-monospace fw-semibold">{{ $p->pack_size ?: '10 Tab' }}</span>
                            </td>
                            <td>
                                <span class="text-dark fw-semibold">{{ $p->company ? $p->company->name : '-' }}</span>
                            </td>
                            <td>
                                <span class="font-monospace text-muted">{{ $p->hsn_code ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark border font-monospace fw-bold">{{ $p->gst_rate }}%</span>
                            </td>
                            <td>
                                @if(strtolower($p->status) === 'active')
                                    <span class="badge-active py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> ACTIVE</span>
                                @else
                                    <span class="badge-inactive py-0.5 px-2"><i class="bi bi-circle-fill fs-8 me-1"></i> INACTIVE</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-xs btn-light border text-dark dropdown-toggle py-1 px-2 font-monospace" type="button" data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm extra-small">
                                        <li>
                                            <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2" type="button" onclick="openEditProductModal({{ $p->id }})">
                                                <i class="bi bi-pencil text-warning"></i> Edit Product Master
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            @if(strtolower($p->status) === 'active')
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-danger fw-bold" type="button" onclick="openToggleProductStatusModal({{ $p->id }}, '{{ addslashes($p->name) }}', 'inactive')">
                                                    <i class="bi bi-slash-circle"></i> Deactivate
                                                </button>
                                            @else
                                                <button class="dropdown-item py-1 px-2.5 rounded-2 d-flex align-items-center gap-2 text-success fw-bold" type="button" onclick="openToggleProductStatusModal({{ $p->id }}, '{{ addslashes($p->name) }}', 'active')">
                                                    <i class="bi bi-check-circle"></i> Activate
                                                </button>
                                            @endif
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-capsule fs-2 text-secondary d-block mb-2"></i>
                                No products found in Product Master matching your search query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-light border-top">
            {{ $products->links() }}
        </div>
    </div>

</div>

<!-- CREATE NEW PRODUCT MODAL -->
<div class="modal fade" id="createProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill me-2 text-success"></i> Add Product to Master Catalog</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.products.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3 extra-small">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PRODUCT CODE</label>
                            <input type="text" name="product_code" class="form-control form-control-sm font-monospace" placeholder="Auto-generated (PRD-0001)">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">PRODUCT NAME *</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Dolo 650mg Tablet" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">GENERIC / SALT COMPOSITION</label>
                            <input type="text" name="composition" class="form-control form-control-sm" placeholder="e.g. Paracetamol 650mg">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">MANUFACTURER / COMPANY</label>
                            <select name="company_id" class="form-select form-select-sm">
                                <option value="">Select Company...</option>
                                @foreach($companies as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PACK SIZE</label>
                            <input type="text" name="pack_size" class="form-control form-control-sm font-monospace" placeholder="15 Tab / 100 ml">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">HSN CODE</label>
                            <input type="text" name="hsn_code" class="form-control form-control-sm font-monospace" placeholder="3004">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">GST RATE % *</label>
                            <select name="gst_rate" class="form-select form-select-sm font-monospace" required>
                                <option value="12">12%</option>
                                <option value="18">18%</option>
                                <option value="5">5%</option>
                                <option value="0">0%</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="active">ACTIVE</option>
                                <option value="inactive">INACTIVE</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Save Product Master</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT PRODUCT MODAL -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-warning"></i> Edit Product Master Record</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editProductForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3 extra-small">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PRODUCT CODE *</label>
                            <input type="text" name="product_code" id="edit_product_code" class="form-control form-control-sm font-monospace" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-muted mb-1">PRODUCT NAME *</label>
                            <input type="text" name="name" id="edit_name" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">GENERIC / SALT COMPOSITION</label>
                            <input type="text" name="composition" id="edit_composition" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted mb-1">MANUFACTURER / COMPANY</label>
                            <select name="company_id" id="edit_company_id" class="form-select form-select-sm">
                                <option value="">Select Company...</option>
                                @foreach($companies as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">PACK SIZE</label>
                            <input type="text" name="pack_size" id="edit_pack_size" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted mb-1">HSN CODE</label>
                            <input type="text" name="hsn_code" id="edit_hsn_code" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">GST RATE % *</label>
                            <select name="gst_rate" id="edit_gst_rate" class="form-select form-select-sm font-monospace" required>
                                <option value="12">12%</option>
                                <option value="18">18%</option>
                                <option value="5">5%</option>
                                <option value="0">0%</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted mb-1">STATUS *</label>
                            <select name="status" id="edit_status" class="form-select form-select-sm" required>
                                <option value="active">ACTIVE</option>
                                <option value="inactive">INACTIVE</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4" style="background-color: #16833B !important;">Update Product Master</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TOGGLE STATUS MODAL -->
<div class="modal fade" id="toggleProductStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2.5">
                <h6 class="modal-title fw-bold" id="productStatusModalTitle">Change Product Status</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="toggleProductStatusForm" method="POST">
                @csrf
                <input type="hidden" name="status" id="productStatusModalValue">
                <div class="modal-body p-3 extra-small">
                    <p class="text-dark fs-7 mb-2 fw-bold" id="productStatusModalPrompt"></p>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">CANCEL</button>
                    <button type="submit" class="btn btn-sm fw-bold px-4" id="productStatusModalSubmitBtn">CONFIRM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditProductModal(id) {
    fetch('/admin/products/' + id + '/json')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const p = data.product;
                document.getElementById('editProductForm').action = '/admin/products/' + p.id;
                document.getElementById('edit_product_code').value = p.product_code || '';
                document.getElementById('edit_name').value = p.name || '';
                document.getElementById('edit_composition').value = p.composition || '';
                document.getElementById('edit_company_id').value = p.company_id || '';
                document.getElementById('edit_pack_size').value = p.pack_size || '';
                document.getElementById('edit_hsn_code').value = p.hsn_code || '';
                document.getElementById('edit_gst_rate').value = p.gst_rate || '12';
                document.getElementById('edit_status').value = p.status || 'active';

                var modal = new bootstrap.Modal(document.getElementById('editProductModal'));
                modal.show();
            }
        });
}

function openToggleProductStatusModal(id, name, targetStatus) {
    const form = document.getElementById('toggleProductStatusForm');
    form.action = '/admin/products/' + id + '/toggle-status';
    document.getElementById('productStatusModalValue').value = targetStatus;

    const title = document.getElementById('productStatusModalTitle');
    const prompt = document.getElementById('productStatusModalPrompt');
    const btn = document.getElementById('productStatusModalSubmitBtn');

    if (targetStatus === 'inactive') {
        title.innerHTML = '<i class="bi bi-slash-circle me-2 text-danger"></i> Deactivate Product';
        prompt.innerText = 'Deactivate Product Master record for ' + name + '? (Historical transactions will be preserved)';
        btn.className = 'btn btn-danger btn-sm fw-bold px-4';
        btn.innerText = 'DEACTIVATE';
    } else {
        title.innerHTML = '<i class="bi bi-check-circle me-2 text-success"></i> Activate Product';
        prompt.innerText = 'Activate Product Master record for ' + name + '?';
        btn.className = 'btn btn-success btn-sm fw-bold px-4';
        btn.innerText = 'ACTIVATE';
    }

    var modal = new bootstrap.Modal(document.getElementById('toggleProductStatusModal'));
    modal.show();
}
</script>
@endsection
