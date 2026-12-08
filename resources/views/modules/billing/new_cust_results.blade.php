<div class="card card-body bg-light border p-2 mt-2 font-monospace extra-small">
    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-person-search me-1"></i> Customer Search Results for "{{ $q }}" (Count: {{ count($results) }})</h6>

    @if(empty($results))
        <div class="alert alert-warning p-2 mb-0">No matching customers found for "{{ $q }}".</div>
    @else
        <ul class="list-group list-group-flush">
            @foreach($results as $res)
                <li class="list-group-item d-flex justify-content-between align-items-center bg-white p-2 border-bottom">
                    <div>
                        <strong class="text-dark fs-6">{{ $res['name'] }}</strong>
                        <span class="text-success ms-2 font-monospace"><i class="bi bi-telephone-fill me-1"></i>{{ $res['mobile'] }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
