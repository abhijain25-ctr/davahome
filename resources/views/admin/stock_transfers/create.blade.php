@extends('layouts.app')

@section('title', 'New Inter-Outlet Stock Transfer')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="mb-3">
        <a href="{{ route('admin.stock-transfers.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Transfers</a>
        <h3 class="fw-bold mb-0 text-dark">Create Inter-Outlet Stock Transfer</h3>
        <p class="text-muted small">Transfer stock between outlets with controlled In-Transit ledger tracking.</p>
    </div>

    <form action="{{ route('admin.stock-transfers.store') }}" method="POST" id="transferForm">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-geo-alt me-1"></i>Source & Destination Outlets</h6>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Source Outlet</label>
                            <select name="source_outlet_id" id="source_outlet_id" class="form-select" required>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->store_name }} ({{ $outlet->store_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Destination Outlet</label>
                            <select name="destination_outlet_id" id="destination_outlet_id" class="form-select" required>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}" {{ $loop->index == 1 ? 'selected' : '' }}>
                                        {{ $outlet->store_name }} ({{ $outlet->store_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Transfer Notes / Reason</label>
                            <textarea name="notes" class="form-area form-control" rows="2" placeholder="Optional notes..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-box me-1"></i>Add Batch to Transfer</h6>
                        <div class="input-group mb-3">
                            <input type="text" id="batchSearchInput" class="form-control" placeholder="Search product or batch number...">
                            <button type="button" id="btnSearchBatch" class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Search</button>
                        </div>
                        <div id="searchResults" class="list-group mb-3 overflow-auto" style="max-height: 200px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Selected Items for Transfer</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="itemsTable">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3">Product Name</th>
                                <th>Batch No</th>
                                <th>Available Stock</th>
                                <th class="text-center">Transfer Quantity</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsTableBody">
                            <tr id="emptyRow">
                                <td colspan="5" class="text-center py-4 text-muted">No items added yet. Search and select batches above.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white p-3 d-flex justify-content-end gap-2">
                <button type="submit" name="save_draft" class="btn btn-outline-secondary fw-bold">
                    <i class="bi bi-file-earmark me-1"></i>Save as Draft
                </button>
                <button type="submit" name="dispatch_now" value="1" class="btn btn-primary fw-bold">
                    <i class="bi bi-truck me-1"></i>Dispatch to In-Transit Immediately
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemIndex = 0;
    const searchInput = document.getElementById('batchSearchInput');
    const searchBtn = document.getElementById('btnSearchBatch');
    const resultsContainer = document.getElementById('searchResults');
    const sourceOutletSelect = document.getElementById('source_outlet_id');
    const tableBody = document.getElementById('itemsTableBody');
    const emptyRow = document.getElementById('emptyRow');

    function searchBatches() {
        const outletId = sourceOutletSelect.value;
        const query = searchInput.value;
        if (!query) return;

        fetch(`/admin/stock-transfers/api/batches?outlet_id=${outletId}&q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                resultsContainer.innerHTML = '';
                if (data.length === 0) {
                    resultsContainer.innerHTML = '<div class="list-group-item text-muted small">No available batches found for selected outlet.</div>';
                    return;
                }
                data.forEach(item => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action small d-flex justify-content-between align-items-center';
                    btn.innerHTML = `<div><strong>${item.product_name}</strong> <span class="badge bg-light text-dark border ms-1">${item.batch_no}</span></div><span class="badge bg-primary">Stock: ${item.available_stock}</span>`;
                    btn.onclick = () => addItemToTable(item);
                    resultsContainer.appendChild(btn);
                });
            });
    }

    searchBtn.onclick = searchBatches;
    searchInput.onkeyup = (e) => { if (e.key === 'Enter') searchBatches(); };

    function addItemToTable(item) {
        if (emptyRow) emptyRow.style.display = 'none';

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="ps-3 fw-bold">
                ${item.product_name}
                <input type="hidden" name="items[${itemIndex}][product_id]" value="${item.product_id}">
                <input type="hidden" name="items[${itemIndex}][batch_id]" value="${item.batch_id}">
            </td>
            <td><span class="badge bg-light text-dark border">${item.batch_no}</span></td>
            <td><span class="fw-bold text-success">${item.available_stock}</span></td>
            <td class="text-center">
                <input type="number" name="items[${itemIndex}][transfer_qty]" value="1" min="1" max="${item.available_stock}" class="form-control form-control-sm text-center mx-auto" style="max-width: 100px;" required>
            </td>
            <td class="text-end pe-3">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove();"><i class="bi bi-trash"></i></button>
            </td>
        `;
        tableBody.appendChild(tr);
        itemIndex++;
        resultsContainer.innerHTML = '';
        searchInput.value = '';
    }
});
</script>
@endsection
