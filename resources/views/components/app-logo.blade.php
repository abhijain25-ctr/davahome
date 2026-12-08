@props([
    'variant' => 'default',
    'class' => '',
    'imgClass' => '',
    'height' => null,
    'width' => null,
])

@php
    // Fetch official cropped transparent PNG logo
    $logoFile = \App\Models\Setting::get('store_logo', 'assets/images/davahome_logo.png');
    
    if (file_exists(public_path($logoFile))) {
        $logoUrl = asset($logoFile);
    } elseif (file_exists(public_path('assets/images/davahome_logo.png'))) {
        $logoUrl = asset('assets/images/davahome_logo.png');
    } elseif (file_exists(public_path('uploads/davahome_logo.png'))) {
        $logoUrl = asset('uploads/davahome_logo.png');
    } else {
        $logoUrl = asset('assets/images/davahome_logo.jpg');
    }

    // Specific dimensions per user instructions:
    // Header: ~42-48px height
    // Login page: ~220-260px width
    $styleString = match($variant) {
        'login' => 'width: 240px; height: auto; max-height: 115px;',
        'header' => 'height: 44px; width: auto;',
        'dashboard' => 'height: 50px; width: auto;',
        'print' => 'height: 65px; width: auto;',
        'invoice' => 'height: 65px; width: auto;',
        'reports' => 'height: 55px; width: auto;',
        'pdf' => 'height: 55px; width: auto;',
        default => 'height: 48px; width: auto;'
    };

    if ($height) {
        $styleString = "height: {$height}; width: auto;";
    }
    if ($width) {
        $styleString = "width: {$width}; height: auto;";
    }
@endphp

<div class="dh-official-logo-wrapper d-inline-flex align-items-center {{ $class }}">
    <img src="{{ $logoUrl }}" 
         alt="DAVAHOME - THE GENERIC PHARMACY" 
         class="dh-official-logo-img {{ $imgClass }}" 
         style="{{ $styleString }} object-fit: contain; background: transparent; border: none; outline: none;">
</div>
