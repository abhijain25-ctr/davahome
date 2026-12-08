@extends('layouts.app')

@section('title', 'Sales Management & History Register - DAVAHOME')

@section('content')
<style>
.dh-compact-back-btn {
    background-color: #ffffff !important;
    border: 1.5px solid #16833B !important;
    color: #101828 !important;
    height: 38px;
    padding: 0 16px;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 0.4px;
    border-radius: 6px;
    transition: all 0.15s ease-in-out;
}
.dh-compact-back-btn:hover {
    background-color: #f0fdf4 !important;
    border-color: #16833B !important;
    color: #16833B !important;
    box-shadow: 0 2px 6px rgba(22, 131, 59, 0.15) !important;
}
.dh-compact-back-btn:active {
    transform: translateY(1px);
}
.dh-compact-back-btn:focus-visible {
    outline: 2px solid #16833B !important;
    outline-offset: 2px;
}
</style>

<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
        ['label' => 'Sales History', 'url' => route('billing.history')],
        ['label' => 'Sales']
    ]" />

    <!-- 1. TOP PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white rounded-3 shadow-sm border" style="padding: 16px 28px;">
        <div class="d-flex align-items-center gap-3">
            <div class="text-white rounded-3 shadow-sm d-flex align-items-center justify-content-center" style="background-color: #16833B; width: 48px; height: 48px; flex-shrink: 0;">
                <i class="bi bi-receipt-cutoff fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">Sales</h4>
                <p class="text-muted small mb-0">POS Billing & Sales Management</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('sale-invoice.index', ['fresh' => 1]) }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2 text-white" style="background-color: #16833B !important; border-color: #16833B !important; padding: 10px 22px; font-size: 0.875rem; border-radius: 6px; letter-spacing: 0.3px;">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span class="text-uppercase fw-bold">NEW SALE BILL</span>
            </a>
        </div>
    </div>

    <!-- 2. FILTER & SEARCH BAR -->
    <div class="card dh-card mb-4 shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-2.5">
            <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                <h6 class="fw-bold m-0 text-dark d-flex align-items-center gap-1.5">
                    <i class="bi bi-funnel-fill text-success"></i> Search & Multi-Criteria Sales Filter
                </h6>

                <!-- QUICK DATE FILTERS -->
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('billing.history', ['filter' => 'today']) }}" class="btn {{ request('filter') === 'today' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Today</a>
                    <a href="{{ route('billing.history', ['filter' => 'yesterday']) }}" class="btn {{ request('filter') === 'yesterday' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Yesterday</a>
                    <a href="{{ route('billing.history', ['filter' => 'this_week']) }}" class="btn {{ request('filter') === 'this_week' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">This Week</a>
                    <a href="{{ route('billing.history', ['filter' => 'this_month']) }}" class="btn {{ request('filter') === 'this_month' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">This Month</a>
                    @if(request()->anyFilled(['search', 'bill_no', 'customer_search', 'payment_mode', 'status', 'start_date', 'end_date', 'filter']))
                        <a href="{{ route('billing.history') }}" class="btn btn-outline-danger fw-bold"><i class="bi bi-x-circle me-1"></i> Reset</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-body p-3 bg-light-subtle">
            <form action="{{ route('billing.history') }}" method="GET" class="row g-2 align-items-end">
                @if(Auth::user()->isAdmin())
                    <div class="col-md-2">
                        <label class="form-label extra-small fw-bold text-success mb-1">STORE / OUTLET</label>
                        <select name="store" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                            <option value="ALL STORES" {{ request('store') == 'ALL STORES' || !request('store') ? 'selected' : '' }}>ALL STORES</option>
                            @if(isset($storesList))
                                @foreach($storesList as $st)
                                    <option value="{{ $st }}" {{ request('store') == $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                @endif

                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted mb-1">BILL NO.</label>
                    <input type="text" name="bill_no" class="form-control form-control-sm font-monospace" placeholder="INV-2026-000001" value="{{ request('bill_no') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted mb-1">CUSTOMER / MOBILE</label>
                    <input type="text" name="customer_search" class="form-control form-control-sm" placeholder="Name or Mobile..." value="{{ request('customer_search') }}">
                </div>
                
                @if(Auth::user()->isAdmin())
                    <div class="col-md-2">
                        <label class="form-label extra-small fw-bold text-muted mb-1">GSTIN</label>
                        <input type="text" name="gstin" class="form-control form-control-sm font-monospace text-uppercase" placeholder="GSTIN..." value="{{ request('gstin') }}">
                    </div>
                @endif

                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted mb-1">PAYMENT MODE</label>
                    <select name="payment_mode" class="form-select form-select-sm">
                        <option value="All">All Modes</option>
                        <option value="Cash" {{ request('payment_mode') === 'Cash' ? 'selected' : '' }}>Cash</option>
                        <option value="Card" {{ request('payment_mode') === 'Card' ? 'selected' : '' }}>Card</option>
                        <option value="UPI" {{ request('payment_mode') === 'UPI' ? 'selected' : '' }}>UPI</option>
                        <option value="Credit" {{ request('payment_mode') === 'Credit' ? 'selected' : '' }}>Credit</option>
                        <option value="Multiple" {{ request('payment_mode') === 'Multiple' ? 'selected' : '' }}>Multiple</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-muted mb-1">STATUS</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="All">All Statuses</option>
                        <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
                        <option value="Returned" {{ request('status') === 'Returned' ? 'selected' : '' }}>Returned</option>
                        <option value="Hold" {{ request('status') === 'Hold' ? 'selected' : '' }}>Hold</option>
                        <option value="Saved" {{ request('status') === 'Saved' ? 'selected' : '' }}>Saved</option>
                    </select>
                </div>

                @if(Auth::user()->isAdmin() && isset($cashiersList))
                    <div class="col-md-2">
                        <label class="form-label extra-small fw-bold text-muted mb-1">CASHIER</label>
                        <select name="created_by" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Cashiers</option>
                            @foreach($cashiersList as $cs)
                                <option value="{{ $cs->id }}" {{ request('created_by') == $cs->id ? 'selected' : '' }}>{{ $cs->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-md-3">
                    <label class="form-label extra-small fw-bold text-muted mb-1">DATE RANGE</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                        <span class="input-group-text">to</span>
                        <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                        <button type="submit" class="btn btn-success fw-bold px-3" style="background-color: #16833B;"><i class="bi bi-search me-1"></i> Filter</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. SALES HISTORY TABLE -->
    <div class="card dh-card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-2.5 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">Recorded Invoices & Counter Bills (Real-time Database Records)</h6>
            <span class="badge bg-light text-dark border font-monospace">Total: {{ $sales->total() }} Records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-3">Bill No.</th>
                            @if(Auth::user()->isAdmin())
                                <th>Store / Location</th>
                            @endif
                            <th>Entry Date</th>
                            <th>Bill Date</th>
                            <th>Customer / Patient</th>
                            <th>Mobile</th>
                            <th>Doctor</th>
                            <th class="text-center">Payment Mode</th>
                            <th class="text-end">Bill Amount</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $s)
                            <tr>
                                <td class="ps-3"><strong class="font-monospace text-dark">{{ $s->bill_no }}</strong></td>
                                @if(Auth::user()->isAdmin())
                                    <td><span class="badge bg-light text-dark border extra-small font-monospace">{{ $s->store_name ?: 'DAVAHOME Udaipur' }}</span></td>
                                @endif
                                <td><span class="text-secondary extra-small">{{ date('d-m-Y h:i A', strtotime($s->created_at ?? $s->bill_date)) }}</span></td>
                                <td><strong>{{ date('d-m-Y', strtotime($s->bill_date)) }}</strong></td>
                                <td>
                                    <strong>{{ $s->customer_name }}</strong>
                                    @if($s->customer)
                                        <i class="bi bi-patch-check-fill text-success ms-1 small" title="Verified Saved Customer Master"></i>
                                    @endif
                                </td>
                                <td><span class="font-monospace text-dark">{{ $s->customer_phone ?: 'N/A' }}</span></td>
                                <td><span class="small text-secondary">{{ $s->doctor_name ?: ($s->doctor ? $s->doctor->name : 'Self / Direct') }}</span></td>
                                <td class="text-center"><span class="badge bg-light text-dark border font-monospace">{{ $s->payment_mode }}</span></td>
                                <td class="text-end"><strong class="text-success fs-6 font-monospace">₹ {{ number_format($s->net_amount, 2) }}</strong></td>
                                <td class="text-center">
                                    @if($s->status === 'Completed')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">COMPLETED</span>
                                    @elseif($s->status === 'Returned')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold">RETURNED</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle fw-bold">{{ strtoupper($s->status) }}</span>
                                    @endif

                                    @if($s->deliveryOrder)
                                        <div class="mt-1">
                                            <span class="badge {{ $s->deliveryOrder->status_badge }} border extra-small" title="Delivery Order #{{ $s->deliveryOrder->order_number }}">
                                                <i class="bi bi-truck me-1"></i>{{ str_replace('_', ' ', $s->deliveryOrder->status) }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap pe-3">
                                    <a href="{{ route('billing.show', $s->id) }}" class="btn btn-xs btn-sm btn-outline-primary me-1" title="View Detailed Bill">
                                        <i class="bi bi-eye-fill me-1"></i> View
                                    </a>
                                    <a href="{{ route('billing.print', $s->id) }}" class="btn btn-xs btn-sm btn-outline-success me-1" title="Print Invoice">
                                        <i class="bi bi-printer-fill me-1"></i> Print
                                    </a>
                                    @if($s->deliveryOrder)
                                        <a href="{{ route('deliveries.index', ['search' => $s->bill_no]) }}" class="btn btn-xs btn-sm btn-outline-info me-1" title="Track Home Delivery">
                                            <i class="bi bi-truck me-1"></i> Delivery
                                        </a>
                                    @elseif($s->status !== 'Returned')
                                        <button type="button" class="btn btn-xs btn-sm btn-outline-info me-1" onclick="openCreateDeliveryModal('{{ $s->id }}', '{{ $s->bill_no }}', '{{ addslashes($s->customer_name) }}', '{{ $s->customer_phone }}')" title="Create Home Delivery">
                                            <i class="bi bi-truck me-1"></i> Delivery
                                        </button>
                                    @endif
                                    @php
                                        $normPhone = \App\Models\Bill::normalizeWhatsAppPhone($s->customer_phone);
                                    @endphp
                                    @if($normPhone)
                                        <button type="button" 
                                                class="btn btn-xs btn-sm btn-outline-success me-1" 
                                                onclick="triggerWhatsAppShare('{{ $s->id }}')"
                                                title="Send Invoice on WhatsApp">
                                            <i class="bi bi-whatsapp me-1"></i> WhatsApp
                                        </button>
                                    @else
                                        <button type="button" 
                                                class="btn btn-xs btn-sm btn-outline-secondary me-1 opacity-75" 
                                                onclick="alert('Customer mobile number not available')"
                                                title="Customer mobile number not available">
                                            <i class="bi bi-whatsapp me-1"></i> WhatsApp
                                        </button>
                                    @endif
                                    @if($s->status !== 'Returned')
                                        <a href="{{ route('sales-return.index', ['bill_no' => $s->bill_no]) }}" class="btn btn-xs btn-sm btn-outline-danger" title="Process Sales Return">
                                            <i class="bi bi-arrow-return-left me-1"></i> Return
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ Auth::user()->isAdmin() ? 11 : 10 }}" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                    <strong>No Sales Records Found</strong>
                                    <p class="small text-muted mb-0">Try clearing filters or search criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($sales->hasPages())
            <div class="card-footer bg-white p-2.5">
                {{ $sales->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>

<!-- SALES RETURN MODAL -->
<div class="modal fade" id="salesReturnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-return-left me-2"></i> Process Sales Return</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('billing.sales-return') }}" method="POST">
                @csrf
                <input type="hidden" name="bill_id" id="returnBillId">
                <div class="modal-body p-3 bg-light">
                    <div class="alert alert-warning p-2 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Processing a sales return will restore inventory batch stock and mark invoice status as <strong>Returned</strong>.
                    </div>
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold text-muted mb-1">INVOICE NUMBER</label>
                        <input type="text" id="returnBillNo" class="form-control form-control-sm font-monospace fw-bold" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold text-muted mb-1">CUSTOMER NAME</label>
                        <input type="text" id="returnCustomerName" class="form-control form-control-sm fw-bold" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label extra-small fw-bold text-muted mb-1">REFUND AMOUNT (₹)</label>
                        <input type="text" id="returnAmount" class="form-control form-control-sm font-monospace fs-6 fw-bold text-danger" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="form-label extra-small fw-bold text-dark mb-1">RETURN REASON *</label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Patient medicine changed / Expired return / Wrong item" required>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-bold px-3">Confirm Sales Return</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Home Delivery Modal -->
<div class="modal fade" id="createDeliveryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('deliveries.store') }}">
            @csrf
            <input type="hidden" name="bill_id" id="deliveryBillId">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="deliveryModalTitle"><i class="bi bi-truck me-2"></i>Create Home Delivery</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Recipient Full Name</label>
                        <input type="text" name="recipient_name" id="deliveryRecipientName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Contact Mobile Number</label>
                        <input type="text" name="phone" id="deliveryPhone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Delivery Address Line</label>
                        <textarea name="address_line" class="form-control" rows="2" required placeholder="House/Flat No., Building Name, Street..."></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Area / Locality</label>
                            <input type="text" name="area_locality" class="form-control form-control-sm" placeholder="Sector 14">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" class="form-control form-control-sm" value="Udaipur" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pincode</label>
                            <input type="text" name="pincode" class="form-control form-control-sm" value="313001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Landmark</label>
                            <input type="text" name="landmark" class="form-control form-control-sm" placeholder="Near Temple">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Special Delivery Instructions</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional notes for delivery rider...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-send me-1"></i>Create Delivery Order</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateDeliveryModal(billId, billNo, customerName, phone) {
    document.getElementById('deliveryBillId').value = billId;
    document.getElementById('deliveryRecipientName').value = customerName;
    document.getElementById('deliveryPhone').value = phone;
    document.getElementById('deliveryModalTitle').innerHTML = '<i class="bi bi-truck me-2"></i>Create Home Delivery for #' + billNo;
    
    var modal = new bootstrap.Modal(document.getElementById('createDeliveryModal'));
    modal.show();
}

function triggerSalesReturnModal(id, billNo, customer, amount) {
    document.getElementById('returnBillId').value = id;
    document.getElementById('returnBillNo').value = billNo;
    document.getElementById('returnCustomerName').value = customer;
    document.getElementById('returnAmount').value = '₹ ' + amount;
    
    var modal = new bootstrap.Modal(document.getElementById('salesReturnModal'));
    modal.show();
}

function triggerWhatsAppShare(billId) {
    fetch(`/billing/${billId}/whatsapp-share`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Unable to share invoice on WhatsApp.');
                return;
            }
            if (!data.has_valid_mobile || !data.whatsapp_url) {
                alert('Customer mobile number not available');
                return;
            }
            window.open(data.whatsapp_url, '_blank');
            if (data.print_url) {
                window.open(data.print_url, '_blank');
            }
            alert('WhatsApp chat opened. Attach the invoice PDF and send.');
        })
        .catch(err => {
            alert('Error connecting to server for WhatsApp share.');
        });
}
</script>
@endsection
