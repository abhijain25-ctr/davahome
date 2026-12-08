@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 text-primary font-weight-bold"><i class="fas fa-comments mr-2"></i>Communication Center & Messaging Logs</h4>
            <small class="text-muted">WhatsApp & SMS transactional/promotional message outbox, delivery status, and audit history</small>
        </div>
        <div>
            <a href="{{ route('admin.communication.templates') }}" class="btn btn-outline-primary">
                <i class="fas fa-file-code mr-1"></i> Message Templates
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light">
            <form method="GET" action="{{ route('admin.communication.index') }}" class="form-inline">
                <label class="mr-2 font-weight-bold">Filter:</label>
                <select name="channel" class="form-control form-control-sm mr-2">
                    <option value="">-- Channel (All) --</option>
                    <option value="WHATSAPP" @if(request('channel') === 'WHATSAPP') selected @endif>WhatsApp</option>
                    <option value="SMS" @if(request('channel') === 'SMS') selected @endif>SMS</option>
                </select>

                <select name="category" class="form-control form-control-sm mr-2">
                    <option value="">-- Category (All) --</option>
                    <option value="TRANSACTIONAL" @if(request('category') === 'TRANSACTIONAL') selected @endif>Transactional</option>
                    <option value="PROMOTIONAL" @if(request('category') === 'PROMOTIONAL') selected @endif>Promotional</option>
                </select>

                <select name="status" class="form-control form-control-sm mr-2">
                    <option value="">-- Status (All) --</option>
                    <option value="SENT" @if(request('status') === 'SENT') selected @endif>Sent</option>
                    <option value="DELIVERED" @if(request('status') === 'DELIVERED') selected @endif>Delivered</option>
                    <option value="FAILED" @if(request('status') === 'FAILED') selected @endif>Failed</option>
                    <option value="CANCELLED" @if(request('status') === 'CANCELLED') selected @endif>Cancelled (Opt-out)</option>
                </select>

                <button type="submit" class="btn btn-sm btn-primary mr-1"><i class="fas fa-filter mr-1"></i> Apply Filter</button>
                <a href="{{ route('admin.communication.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </form>
        </div>
    </div>

    <!-- Communication Log Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-light font-weight-bold text-dark">
            <i class="fas fa-paper-plane text-info mr-1"></i> Message Outbox & Delivery History
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>Message ID / Ref</th>
                            <th>Channel & Category</th>
                            <th>Recipient (Masked)</th>
                            <th>Template / Type</th>
                            <th>Rendered Message Body</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Timestamp</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $log->idempotency_key }}</div>
                                    <small class="text-muted">Provider: {{ $log->provider_name }} ({{ $log->provider_message_id ?: 'N/A' }})</small>
                                </td>
                                <td>
                                    @if($log->channel === 'WHATSAPP')
                                        <span class="badge badge-success"><i class="fab fa-whatsapp mr-1"></i> WhatsApp</span>
                                    @else
                                        <span class="badge badge-info"><i class="fas fa-sms mr-1"></i> SMS</span>
                                    @endif
                                    <small class="d-block text-muted">{{ $log->category }}</small>
                                </td>
                                <td>
                                    <div class="font-weight-bold">{{ $log->customer ? $log->customer->name : 'Walkin / Direct' }}</div>
                                    <small class="text-muted">{{ $log->destination_phone_masked }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-light border">{{ $log->message_type }}</span>
                                    @if($log->template_code)
                                        <small class="d-block text-muted">{{ $log->template_code }}</small>
                                    @endif
                                </td>
                                <td style="max-width: 300px;">
                                    <small class="text-dark">{{ Str::limit($log->message_body, 120) }}</small>
                                </td>
                                <td class="text-center">
                                    @if($log->status === 'SENT' || $log->status === 'DELIVERED')
                                        <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> {{ $log->status }}</span>
                                    @elseif($log->status === 'FAILED')
                                        <span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i> FAILED</span>
                                    @elseif($log->status === 'CANCELLED')
                                        <span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i> CANCELLED</span>
                                    @else
                                        <span class="badge badge-warning">{{ $log->status }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <small class="text-muted">{{ $log->created_at->format('d M Y, h:i A') }}</small>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('admin.communication.resend', $log->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Resend message">
                                            <i class="fas fa-redo"></i> Resend
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="fas fa-comments-dollar fa-2x mb-2 d-block"></i> No communication records match your selection.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
