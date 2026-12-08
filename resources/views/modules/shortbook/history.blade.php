@extends('layouts.app')

@section('title', 'Shortbook History Audit - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <x-breadcrumb :items="[
        ['label' => 'Shortbook', 'url' => route('shortbook.index')],
        ['label' => 'Shortbook History']
    ]" />
    
    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border border-start border-4 border-secondary" style="border-radius: 16px !important;">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-clock-history text-secondary me-2"></i> SHORTBOOK HISTORY AUDIT LOG
            </h4>
        </div>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('shortbook.history') }}" class="row g-2 align-items-center">
                
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control fw-semibold" placeholder="Search Product Name, Composition..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>

                <div class="col-md-2">
                    <input type="date" name="from_date" class="form-control form-control-sm fw-semibold" value="{{ $fromDate }}">
                </div>

                <div class="col-md-2">
                    <input type="date" name="to_date" class="form-control form-control-sm fw-semibold" value="{{ $toDate }}">
                </div>

                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-secondary fw-bold w-50">Filter</button>
                    <a href="{{ route('shortbook.history') }}" class="btn btn-sm btn-outline-secondary w-50">Reset</a>
                </div>

            </form>
        </div>
    </div>

    <!-- HISTORY TABLE GRID -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-journal-text me-2 text-secondary"></i> Shortbook Cycle Audit Records
            </h6>
            <span class="badge bg-secondary-subtle text-secondary border">Total {{ $historyItems->total() }} Logged Entries</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 50px;">Sr.</th>
                            <th>Product Name</th>
                            <th>Entered Date & Time</th>
                            <th class="text-center">Stock at Entry</th>
                            <th class="text-center">Threshold</th>
                            <th>Fulfilled / Restocked Date</th>
                            <th class="text-center">Stock After Restock</th>
                            <th class="text-center">Restock Qty</th>
                            <th class="text-center">Status</th>
                            <th>Source</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($historyItems as $key => $h)
                            <tr>
                                <td class="text-muted small">{{ $historyItems->firstItem() + $key }}</td>
                                <td><strong class="text-dark fs-6 d-block">{{ $h->product->name ?? 'N/A' }}</strong></td>
                                <td><span class="fw-semibold font-monospace">{{ indian_date($h->entered_at, true) }}</span></td>
                                <td class="text-center font-monospace fw-bold text-danger">{{ $h->stock_at_entry }}</td>
                                <td class="text-center font-monospace fw-bold text-secondary">{{ $h->threshold }}</td>
                                <td>
                                    @if($h->fulfilled_at)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">
                                            <i class="bi bi-check-circle me-1"></i> {{ indian_date($h->fulfilled_at, true) }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-monospace">
                                            <i class="bi bi-clock me-1"></i> Active Shortbook
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center font-monospace fw-bold text-success">
                                    {{ $h->stock_after_fulfillment !== null ? $h->stock_after_fulfillment : '-' }}
                                </td>
                                <td class="text-center font-monospace fw-bold text-primary">
                                    {{ $h->restock_quantity !== null ? '+'.$h->restock_quantity : '-' }}
                                </td>
                                <td class="text-center">
                                    @if($h->fulfilled_at)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">RESTOCKED</span>
                                    @elseif($h->status === 'OUT OF STOCK')
                                        <span class="badge bg-danger">OUT OF STOCK</span>
                                    @else
                                        <span class="badge bg-warning text-dark">LOW STOCK</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $h->source }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">No shortbook history logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($historyItems->hasPages())
            <div class="card-footer bg-white border-top p-2">
                {{ $historyItems->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
