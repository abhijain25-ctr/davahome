@props(['items' => []])

<nav aria-label="Breadcrumb" class="mb-1 dh-breadcrumb-nav">
    <div class="small text-muted font-monospace extra-small align-items-center">
        @foreach($items as $item)
            @if(!$loop->last)
                @if(!empty($item['url']))
                    <a href="{{ $item['url'] }}" class="dh-breadcrumb-link">{{ $item['label'] }}</a> <span class="mx-1 text-muted">&gt;</span>
                @else
                    <span class="text-muted">{{ $item['label'] }}</span> <span class="mx-1 text-muted">&gt;</span>
                @endif
            @else
                <strong style="color: #16833B !important;" aria-current="page">{{ $item['label'] }}</strong>
            @endif
        @endforeach
    </div>
</nav>

@once
@push('styles')
<style>
.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
    cursor: pointer;
}
.dh-breadcrumb-link:hover {
    color: #16833B !important;
    text-decoration: underline;
}
.dh-breadcrumb-link:focus-visible {
    outline: 2px solid #16833B !important;
    outline-offset: 2px;
    border-radius: 2px;
}
@media print {
    .dh-breadcrumb-nav {
        display: none !important;
    }
}
</style>
@endpush
@endonce
