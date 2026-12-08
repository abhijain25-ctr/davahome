@extends('layouts.app')

@section('title', 'Customer Follow-Up Reminders - DAVAHOME')

@push('styles')
<style>
.reminder-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}

.reminder-tab-btn {
    font-weight: 700;
    font-size: 0.8rem;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
}

.reminder-tab-btn:hover, .reminder-tab-btn.active {
    color: #ffffff !important;
    background: #16833B !important;
    border-color: #16833B !important;
}

.reminder-tab-btn.tab-overdue:hover, .reminder-tab-btn.tab-overdue.active {
    background: #dc2626 !important;
    border-color: #dc2626 !important;
}
</style>
@endpush

@section('content')
<div class="container-fluid p-4" style="max-width: 1320px; margin: 0 auto;">

    <!-- HEADER BANNER & BREADCRUMB -->
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-4 rounded-3 shadow-sm border">
        <div>
            <div class="small text-muted mb-1 font-monospace extra-small">
                <span>Reports & Logs</span> &bull; 
                <strong class="text-success">Customer Reminders</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 border" style="background: #FFFBEB; color: #D97706;">
                    <i class="bi bi-bell-fill fs-2"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark">CUSTOMER FOLLOW-UP REMINDERS</h3>
                    <p class="text-muted small mb-0">Refill tracking, due alerts and customer WhatsApp re-engagement</p>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('billing.index') }}" class="btn btn-success fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-cart-plus me-1"></i> Go to Sale Billing
            </a>
        </div>
    </div>

    <!-- TABS & SEARCH BAR -->
    <div class="card reminder-card p-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <!-- TAB BUTTONS -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('reminders.index', ['tab' => 'due', 'search' => $search]) }}" class="reminder-tab-btn tab-overdue {{ $tab === 'due' ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> DUE & OVERDUE
                    <span class="badge bg-white text-danger ms-1">{{ $dueTotalCount }}</span>
                </a>
                <a href="{{ route('reminders.index', ['tab' => 'today', 'search' => $search]) }}" class="reminder-tab-btn {{ $tab === 'today' ? 'active' : '' }}">
                    <i class="bi bi-calendar-check me-1"></i> DUE TODAY
                    <span class="badge bg-white text-dark ms-1">{{ $todayCount }}</span>
                </a>
                <a href="{{ route('reminders.index', ['tab' => 'overdue', 'search' => $search]) }}" class="reminder-tab-btn tab-overdue {{ $tab === 'overdue' ? 'active' : '' }}">
                    <i class="bi bi-alarm-fill me-1"></i> OVERDUE
                    <span class="badge bg-white text-danger ms-1">{{ $overdueCount }}</span>
                </a>
                <a href="{{ route('reminders.index', ['tab' => 'upcoming', 'search' => $search]) }}" class="reminder-tab-btn {{ $tab === 'upcoming' ? 'active' : '' }}">
                    <i class="bi bi-calendar-plus me-1"></i> UPCOMING
                    <span class="badge bg-white text-dark ms-1">{{ $upcomingCount }}</span>
                </a>
                <a href="{{ route('reminders.index', ['tab' => 'completed', 'search' => $search]) }}" class="reminder-tab-btn {{ $tab === 'completed' ? 'active' : '' }}">
                    <i class="bi bi-check-circle-fill me-1"></i> COMPLETED
                    <span class="badge bg-white text-dark ms-1">{{ $completedCount }}</span>
                </a>
                <a href="{{ route('reminders.index', ['tab' => 'all', 'search' => $search]) }}" class="reminder-tab-btn {{ $tab === 'all' ? 'active' : '' }}">
                    ALL REMINDERS ({{ $allCount }})
                </a>
            </div>

            <!-- SEARCH FORM -->
            <form method="GET" action="{{ route('reminders.index') }}" class="d-flex align-items-center gap-2" style="min-width: 300px;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control font-monospace" placeholder="Search customer or mobile..." value="{{ $search }}">
                    @if(!empty($search))
                        <a href="{{ route('reminders.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary" title="Clear Search"><i class="bi bi-x-lg"></i></a>
                    @endif
                    <button type="submit" class="btn btn-success fw-bold" style="background-color: #16833B;">Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- REMINDERS DATA TABLE -->
    <div class="card reminder-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 extra-small">
                <thead class="bg-light text-dark font-monospace text-uppercase" style="border-bottom: 2px solid #cbd5e1;">
                    <tr>
                        <th class="text-center" style="width: 40px;">#</th>
                        <th>Customer / Patient</th>
                        <th style="width: 140px;">Mobile Number</th>
                        <th style="width: 160px;">Last Bill Ref.</th>
                        <th class="text-center" style="width: 110px;">Reminder Days</th>
                        <th style="width: 120px;">Due Date</th>
                        <th style="width: 160px;">Due Status</th>
                        <th class="text-center" style="width: 280px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reminders as $index => $rem)
                        <tr id="reminderRow-{{ $rem->id }}">
                            <td class="text-center font-monospace text-muted">{{ $reminders->firstItem() + $index }}</td>
                            <td>
                                <strong class="text-dark d-block fs-6">{{ $rem->customer_name }}</strong>
                                @if($rem->customer_id)
                                    <span class="badge bg-secondary-subtle text-secondary border font-monospace extra-small">ID: #{{ $rem->customer_id }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace fw-bold text-dark"><i class="bi bi-telephone text-success me-1"></i> {{ $rem->customer_mobile }}</span>
                            </td>
                            <td>
                                @if($rem->bill)
                                    <a href="{{ route('billing.show', $rem->bill_id) }}" target="_blank" class="fw-bold text-success font-monospace text-decoration-none" title="View Original Completed Invoice">
                                        <i class="bi bi-file-earmark-text me-1"></i> {{ $rem->bill->bill_no }}
                                    </a>
                                    <small class="text-muted d-block extra-small">{{ indian_date($rem->bill->bill_date, false) }}</small>
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td class="text-center font-monospace fw-bold">
                                <span class="badge bg-light text-dark border px-2 py-1 fs-7">{{ $rem->reminder_days }} Days</span>
                            </td>
                            <td>
                                <strong class="font-monospace text-dark">{{ indian_date($rem->reminder_date, false) }}</strong>
                            </td>
                            <td>
                                @php
                                    $dueText = $rem->getDueStatusText();
                                    $isOverdue = $rem->isOverdue();
                                @endphp

                                @if($rem->status === 'completed')
                                    <span class="badge bg-success-subtle text-success border border-success px-2.5 py-1 font-monospace fw-bold">
                                        <i class="bi bi-check-circle-fill me-1"></i> COMPLETED
                                    </span>
                                @elseif($isOverdue)
                                    <span class="badge bg-danger text-white px-2.5 py-1 font-monospace fw-bold shadow-xs">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $dueText }}
                                    </span>
                                @elseif($dueText === 'DUE TODAY')
                                    <span class="badge bg-warning text-dark px-2.5 py-1 font-monospace fw-bold shadow-xs">
                                        <i class="bi bi-bell-fill me-1"></i> DUE TODAY
                                    </span>
                                @else
                                    <span class="badge bg-info-subtle text-info border border-info px-2.5 py-1 font-monospace fw-bold">
                                        <i class="bi bi-clock me-1"></i> {{ $dueText }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex align-items-center justify-content-center gap-1.5">
                                    <!-- 1. VIEW BILL BUTTON (READ ONLY) -->
                                    @if($rem->bill_id)
                                        <a href="{{ route('billing.show', $rem->bill_id) }}" target="_blank" class="btn btn-outline-dark btn-sm font-monospace extra-small fw-bold px-2 py-1" title="View original completed bill">
                                            <i class="bi bi-eye me-1"></i> VIEW BILL
                                        </a>
                                    @endif

                                    <!-- 2. OPEN WHATSAPP BUTTON -->
                                    <a href="{{ $rem->getWhatsAppUrl() }}" target="_blank" class="btn btn-success btn-sm font-monospace extra-small fw-bold px-2.5 py-1 text-white shadow-xs" style="background-color: #25D366 !important; border-color: #25D366 !important;" title="Open WhatsApp with pre-filled follow-up message">
                                        <i class="bi bi-whatsapp me-1"></i> WHATSAPP
                                    </a>

                                    <!-- 3. MARK DONE BUTTON -->
                                    @if($rem->status !== 'completed')
                                        <button type="button" class="btn btn-outline-success btn-sm font-monospace extra-small fw-bold px-2 py-1" onclick="markReminderDone({{ $rem->id }})" id="btnDone-{{ $rem->id }}">
                                            <i class="bi bi-check2-circle me-1"></i> MARK DONE
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h5 class="fw-bold text-dark mb-1">No customer reminders found</h5>
                                <p class="small mb-0">No follow-up reminders match the selected filter tab or search terms.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reminders->hasPages())
            <div class="card-footer bg-white p-3 border-top">
                {{ $reminders->appends(['tab' => $tab, 'search' => $search])->links() }}
            </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
function markReminderDone(reminderId) {
    if (!confirm('Mark this customer follow-up reminder as completed?')) return;

    const btn = document.getElementById('btnDone-' + reminderId);
    if (btn) btn.disabled = true;

    fetch('/reminders/' + reminderId + '/complete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showDavahomeToast('success', 'Reminder Completed', data.message);
            const row = document.getElementById('reminderRow-' + reminderId);
            if (row) {
                row.style.opacity = '0.5';
                setTimeout(() => {
                    location.reload();
                }, 800);
            }
        } else {
            showDavahomeToast('error', 'Error', data.message || 'Unable to complete reminder.');
            if (btn) btn.disabled = false;
        }
    })
    .catch(err => {
        showDavahomeToast('error', 'Network Error', 'Could not reach server.');
        if (btn) btn.disabled = false;
    });
}
</script>
@endpush
@endsection
