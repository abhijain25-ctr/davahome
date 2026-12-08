<div class="card card-body bg-light border p-2 mt-2 font-monospace extra-small">
    <h6 class="fw-bold text-success mb-2"><i class="bi bi-search me-1"></i> Search Results for "{{ $q }}" (Count: {{ count($results) }})</h6>

    @if(empty($results))
        <div class="alert alert-warning p-2 mb-0">No matching medicines found for "{{ $q }}".</div>
    @else
        <ul class="list-group list-group-flush">
            @foreach($results as $res)
                <li class="list-group-item d-flex justify-content-between align-items-center bg-white p-2 border-bottom">
                    <div>
                        <strong class="text-dark fs-6">{{ $res['name'] }}</strong>
                        <span class="badge bg-secondary ms-1">{{ $res['product_code'] ?? 'N/A' }}</span>
                        <div class="text-muted small">Composition: <strong>{{ $res['composition'] }}</strong> | Pack: {{ $res['pack_size'] }}</div>
                    </div>
                    <span class="badge bg-success">{{ count($res['batches']) }} batches</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
