@extends('layouts.app')

@section('title', 'Customer Master & Analytics - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-people-fill text-success me-2"></i> Customer Analytics & Patient Profiles</h4>
            <p class="text-muted small mb-0">Track new vs repeat customer behavior, total lifetime purchases, and complete bill history.</p>
        </div>
        <button type="button" class="btn btn-success fw-bold shadow-sm" style="background-color: #2E7D32;" data-bs-toggle="modal" data-bs-target="#newCustomerModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add Patient Profile
        </button>
    </div>

    <!-- 1. PROMINENT CUSTOMER ANALYTICS COUNT CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card dh-card shadow-sm border-start border-4 border-info cursor-pointer h-100" onclick="setFilterTab('new')">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">NEW CUSTOMERS</span>
                        <h2 class="fw-bold text-info m-0 font-monospace" id="cntNew">{{ $newCount }}</h2>
                        <small class="text-info fw-semibold extra-small"><i class="bi bi-person-plus me-1"></i> First Sale In Period</small>
                    </div>
                    <div class="p-3 bg-info-subtle text-info rounded-circle fs-3">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dh-card shadow-sm border-start border-4 border-warning cursor-pointer h-100" onclick="setFilterTab('repeat')">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">REPEAT CUSTOMERS</span>
                        <h2 class="fw-bold text-warning m-0 font-monospace" id="cntRepeat">{{ $repeatCount }}</h2>
                        <small class="text-warning fw-semibold extra-small"><i class="bi bi-arrow-repeat me-1"></i> > 1 Completed Purchase</small>
                    </div>
                    <div class="p-3 bg-warning-subtle text-warning rounded-circle fs-3">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dh-card shadow-sm border-start border-4 border-success cursor-pointer h-100" onclick="setFilterTab('all')">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">TOTAL CUSTOMERS</span>
                        <h2 class="fw-bold text-success m-0 font-monospace" id="cntTotal">{{ $totalCount }}</h2>
                        <small class="text-success fw-semibold extra-small"><i class="bi bi-people me-1"></i> Unique Billed Patients</small>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-circle fs-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. FILTER TOOLBAR & LIVE SEARCH -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('masters.customers') }}" id="customerFilterForm" class="row g-2 align-items-center">
                <input type="hidden" name="filter_type" id="inputFilterType" value="{{ $filterType }}">
                
                <!-- FILTER TABS -->
                <div class="col-md-3">
                    <div class="btn-group w-100" role="group">
                        <button type="button" class="btn btn-sm btn-outline-secondary {{ $filterType === 'all' ? 'active fw-bold' : '' }}" onclick="setFilterTab('all')">
                            All ({{ $totalCount }})
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info {{ $filterType === 'new' ? 'active fw-bold' : '' }}" onclick="setFilterTab('new')">
                            New ({{ $newCount }})
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning {{ $filterType === 'repeat' ? 'active fw-bold' : '' }}" onclick="setFilterTab('repeat')">
                            Repeat ({{ $repeatCount }})
                        </button>
                    </div>
                </div>

                <!-- GROUP FILTER -->
                <div class="col-md-2">
                    <select name="group_id" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('customerFilterForm').submit()">
                        <option value="">-- All Groups --</option>
                        @foreach($availableGroups as $g)
                            <option value="{{ $g->id }}" {{ ($groupIdFilter == $g->id) ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- TAG FILTER -->
                <div class="col-md-2">
                    <select name="tag_id" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('customerFilterForm').submit()">
                        <option value="">-- All Tags --</option>
                        @foreach($availableTags as $t)
                            <option value="{{ $t->id }}" {{ ($tagIdFilter == $t->id) ? 'selected' : '' }}>[{{ $t->name }}]</option>
                        @endforeach
                    </select>
                </div>

                <!-- DATE FILTER DROPDOWN -->
                <div class="col-md-2">
                    <select name="date_filter" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('customerFilterForm').submit()">
                        <option value="all" {{ $dateFilter === 'all' ? 'selected' : '' }}>All Time</option>
                        <option value="today" {{ $dateFilter === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_month" {{ $dateFilter === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_3_months" {{ $dateFilter === 'last_3_months' ? 'selected' : '' }}>Last 3 Months</option>
                    </select>
                </div>

                <!-- LIVE SEARCH FIELD -->
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" 
                               id="customerLiveSearchInput" 
                               name="search" 
                               class="form-control fw-semibold" 
                               placeholder="Search Name or Mobile..." 
                               value="{{ $search }}" 
                               autocomplete="off">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. CUSTOMERS TABLE GRID -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-table me-2 text-success"></i> Customer Analytics & Segmentation List
            </h6>
            <span class="badge bg-secondary-subtle text-secondary border">Showing {{ count($processedCustomers) }} records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="customersAnalyticsTable" style="font-size: 0.875rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Customer Name</th>
                            <th>Group & Tags</th>
                            <th>Mobile Number</th>
                            <th class="text-center">Total Bills</th>
                            <th class="text-end">Total Purchase (₹)</th>
                            <th class="text-center">First Bill Date</th>
                            <th class="text-center">Last Bill Date</th>
                            <th class="text-end">Last Bill Amount (₹)</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="customerTableBody">
                        @forelse($processedCustomers as $c)
                            <tr class="customer-row cursor-pointer" onclick="openCustomerDetailModal({{ $c->id }})">
                                <td>
                                    <strong class="text-dark fs-6 d-block">{{ $c->name }}</strong>
                                    @if($c->is_new_customer)
                                        <span class="badge bg-info-subtle text-info border border-info-subtle extra-small"><i class="bi bi-sparkles me-1"></i> New Customer</span>
                                    @elseif($c->is_repeat_customer)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle extra-small"><i class="bi bi-arrow-repeat me-1"></i> Repeat Customer</span>
                                    @endif
                                </td>
                                <td>
                                    @if($c->group)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle extra-small d-inline-block mb-1">
                                            <i class="bi bi-folder-fill me-1"></i> {{ $c->group->name }}
                                        </span>
                                    @endif
                                    @foreach($c->tags as $t)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle extra-small d-inline-block me-1">
                                            [{{ $t->name }}]
                                        </span>
                                    @endforeach
                                    @if(!$c->group && count($c->tags) == 0)
                                        <span class="text-muted extra-small">Unsegmented</span>
                                    @endif
                                </td>
                                <td><span class="font-monospace fw-semibold">{{ $c->phone ?? 'N/A' }}</span></td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $c->total_bills_count }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($c->total_purchase_amount, 2) }}</td>
                                <td class="text-center small">{{ $c->first_bill_date }}</td>
                                <td class="text-center small">{{ $c->last_bill_date }}</td>
                                <td class="text-end font-monospace fw-semibold">₹ {{ number_format($c->last_bill_amount, 2) }}</td>
                                <td class="text-center" onclick="event.stopPropagation()">
                                    <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="openCustomerDetailModal({{ $c->id }})">
                                        <i class="bi bi-eye-fill me-1"></i> View Profile
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No customers match the selected filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- 4. READ-ONLY CUSTOMER PROFILE & PURCHASE HISTORY DRAWER MODAL -->
<div class="modal fade" id="customerDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-person-bounding-box fs-4"></i> Customer Profile 360
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                
                <!-- CUSTOMER SUMMARY HEADER -->
                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h4 class="fw-bold text-dark mb-1" id="mCustName">Loading...</h4>
                            <p class="text-muted small mb-1">
                                Mobile: <strong class="text-dark font-monospace" id="mCustPhone">--</strong> &bull;
                                Address: <span id="mCustAddress">--</span>
                            </p>
                            <!-- SEGMENTATION COMPACT BAR -->
                            <div class="d-flex align-items-center flex-wrap gap-2 mt-2" id="mCustSegmentationBar">
                                <!-- Populated dynamically -->
                            </div>
                        </div>
                        <div class="col-md-5 text-end">
                            <div class="lh-1 mb-2">
                                <small class="text-muted extra-small uppercase d-block">TOTAL LIFETIME PURCHASE</small>
                                <span class="fs-4 fw-extrabold text-success font-monospace" id="mCustTotalPurchase">₹ 0.00</span>
                            </div>
                            <!-- SEGMENTATION ACTIONS -->
                            <div class="d-flex justify-content-end gap-1">
                                <div class="dropdown">
                                    <button class="btn btn-xs btn-outline-primary dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-folder-symlink me-1"></i> Edit Group
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="dropdownGroupList">
                                        <li><a class="dropdown-item small" href="#" onclick="assignCustomerGroup(null)">None (Remove Group)</a></li>
                                        @foreach($availableGroups as $g)
                                            <li><a class="dropdown-item small" href="#" onclick="assignCustomerGroup({{ $g->id }})">{{ $g->name }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="dropdown">
                                    <button class="btn btn-xs btn-outline-success dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-tag-fill me-1"></i> Add Tag
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="dropdownTagList">
                                        @foreach($availableTags as $t)
                                            <li><a class="dropdown-item small" href="#" onclick="attachCustomerTag({{ $t->id }})">[{{ $t->name }}]</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATS GRID -->
                <div class="row g-2 mb-4 text-center">
                    <div class="col-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted extra-small d-block">Total Bills</small>
                            <strong class="fs-6 font-monospace" id="mCustTotalBills">0</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted extra-small d-block">First Purchase</small>
                            <strong class="small" id="mCustFirstDate">--</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted extra-small d-block">Last Purchase</small>
                            <strong class="small" id="mCustLastDate">--</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted extra-small d-block">Last Bill Amount</small>
                            <strong class="fs-6 text-success font-monospace" id="mCustLastAmount">₹ 0.00</strong>
                        </div>
                    </div>
                </div>

                <!-- COMPLETE PURCHASE HISTORY -->
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-clock-history me-1 text-success"></i> Completed Invoice History</h6>

                <div class="table-responsive border rounded">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-dark">
                            <tr>
                                <th>Bill No.</th>
                                <th>Bill Date & Time</th>
                                <th class="text-end">Amount (₹)</th>
                                <th>Payment Mode</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="mCustBillsBody">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- NEW CUSTOMER REGISTRATION MODAL -->
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('masters.store-customer') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus text-success me-2"></i> Register Patient Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Patient Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Ramesh Kumar" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Age</label>
                        <input type="number" name="age" class="form-control" placeholder="42">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Default Prescribing Doctor</label>
                    <select name="doctor_id" class="form-select">
                        <option value="">-- Select Doctor --</option>
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->name }} ({{ $doc->hospital_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="H.No. 45, Sector 14, Rohini"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold">Save Patient Profile</button>
            </div>
        </form>
    </div>
</div>

<script>
function setFilterTab(type) {
    document.getElementById('inputFilterType').value = type;
    document.getElementById('customerFilterForm').submit();
}

// LIVE SEARCH FILTERING (WORKS AS YOU TYPE WITHOUT PRESSING ENTER)
document.getElementById('customerLiveSearchInput').addEventListener('keyup', function() {
    const query = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('.customer-row');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(query)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

let currentModalCustomerId = null;

function openCustomerDetailModal(id) {
    currentModalCustomerId = id;
    const modalEl = document.getElementById('customerDetailModal');
    const modal = new bootstrap.Modal(modalEl);

    document.getElementById('mCustName').textContent = 'Loading...';
    document.getElementById('mCustSegmentationBar').innerHTML = '<span class="text-muted extra-small">Loading segmentation...</span>';
    document.getElementById('mCustBillsBody').innerHTML = '<tr><td colspan="6" class="text-center py-3">Loading purchase history...</td></tr>';
    
    modal.show();

    fetch(`/masters/customers/detail/${id}`)
        .then(res => res.json())
        .then(data => {
            const c = data.customer;
            document.getElementById('mCustName').textContent = c.name;
            document.getElementById('mCustPhone').textContent = c.phone || 'N/A';
            document.getElementById('mCustAddress').textContent = c.address || 'N/A';
            document.getElementById('mCustTotalPurchase').textContent = data.total_purchase;
            document.getElementById('mCustTotalBills').textContent = data.total_bills;
            document.getElementById('mCustFirstDate').textContent = data.first_purchase_date;
            document.getElementById('mCustLastDate').textContent = data.last_purchase_date;
            document.getElementById('mCustLastAmount').textContent = data.last_bill_amount;

            // SEGMENTATION CHIPS RENDER
            let segHtml = '';
            if (data.group) {
                segHtml += `<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-6">
                    <i class="bi bi-folder-fill me-1"></i> ${data.group.name}
                </span>`;
            } else {
                segHtml += `<span class="badge bg-secondary-subtle text-secondary border px-2 py-1 extra-small">No Group</span>`;
            }

            if (data.tags && data.tags.length > 0) {
                data.tags.forEach(t => {
                    segHtml += `<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-6 d-inline-flex align-items-center gap-1">
                        [ ${t.name} ]
                        <i class="bi bi-x-circle-fill text-danger ms-1 cursor-pointer" onclick="detachCustomerTag(${t.id})" title="Remove Tag"></i>
                    </span>`;
                });
            }

            document.getElementById('mCustSegmentationBar').innerHTML = segHtml;

            const tbody = document.getElementById('mCustBillsBody');
            tbody.innerHTML = '';

            if (data.bills.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">No completed sales recorded for this customer.</td></tr>';
                return;
            }

            data.bills.forEach(b => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><strong class="font-monospace text-dark">${b.bill_no}</strong></td>
                    <td>${b.bill_date}</td>
                    <td class="text-end font-monospace fw-bold text-success">${b.amount}</td>
                    <td><span class="badge bg-light text-dark border">${b.payment_mode}</span></td>
                    <td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i> Completed</span></td>
                    <td class="text-center">
                        <a href="${b.show_url}" class="btn btn-sm btn-outline-primary me-1" title="View Invoice"><i class="bi bi-eye"></i> View</a>
                        <a href="${b.print_url}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Thermal Invoice"><i class="bi bi-printer"></i> Print</a>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        });
}

function assignCustomerGroup(groupId) {
    if (!currentModalCustomerId) return;
    fetch(`/admin/customer-segmentation/assign-group/${currentModalCustomerId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ group_id: groupId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            openCustomerDetailModal(currentModalCustomerId);
        } else {
            alert(data.message || 'Failed to update customer group.');
        }
    });
}

function attachCustomerTag(tagId) {
    if (!currentModalCustomerId) return;
    fetch(`/admin/customer-segmentation/attach-tag/${currentModalCustomerId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ tag_id: tagId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            openCustomerDetailModal(currentModalCustomerId);
        } else {
            alert(data.message || 'Failed to assign tag.');
        }
    });
}

function detachCustomerTag(tagId) {
    if (!currentModalCustomerId) return;
    fetch(`/admin/customer-segmentation/detach-tag/${currentModalCustomerId}/${tagId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            openCustomerDetailModal(currentModalCustomerId);
        } else {
            alert(data.message || 'Failed to remove tag.');
        }
    });
}
</script>
@endsection
