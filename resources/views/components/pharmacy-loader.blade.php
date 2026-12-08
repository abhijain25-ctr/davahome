@props([
    'text' => 'Loading pharmacy data...',
    'fullPage' => false,
    'id' => null,
])

<div @if($id) id="{{ $id }}" @endif class="dh-loader-wrapper {{ $fullPage ? 'full-page' : 'inline' }}" style="{{ $fullPage ? 'display: none;' : '' }}">
    <div class="dh-capsule-track">
        <!-- Capsule 1: Green & Yellow Split Pill -->
        <div class="dh-capsule dh-capsule-1">
            <span class="cap-left cap-green"></span>
            <span class="cap-right cap-yellow"></span>
        </div>
        <!-- Capsule 2: White & Green Split Pill -->
        <div class="dh-capsule dh-capsule-2">
            <span class="cap-left cap-white"></span>
            <span class="cap-right cap-green"></span>
        </div>
        <!-- Capsule 3: Yellow & Dark Green Split Pill -->
        <div class="dh-capsule dh-capsule-3">
            <span class="cap-left cap-yellow"></span>
            <span class="cap-right cap-dark-green"></span>
        </div>
    </div>
    <div class="dh-loader-label">
        <span class="dh-loader-text">{{ $text }}</span>
        <span class="d-inline-flex gap-1 ms-1 align-items-center">
            <span class="dh-pulse-dot"></span>
            <span class="dh-pulse-dot"></span>
            <span class="dh-pulse-dot"></span>
        </span>
    </div>
</div>
