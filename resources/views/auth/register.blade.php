@extends('layouts.auth')

@section('title', 'Register New Pharmacy Account - DAVAHOME RX POS')

@section('content')
<div class="davahome-fullscreen-root">
    
    <!-- TOP CENTERED LOGO -->
    <div class="davahome-top-logo-wrap">
        <x-app-logo variant="login" style="max-width: 280px; width: 280px; height: auto;" />
    </div>

    <!-- REGISTER CARD -->
    <div class="davahome-card" style="max-width: 440px;">
        <h5 class="text-center fw-bold text-success mb-3"><i class="bi bi-person-plus-fill me-1"></i> Register New Pharmacy Account</h5>
        <p class="text-center text-muted small mb-3">Create your new account to initialize a 50-medicine test catalog automatically.</p>
        
        <!-- ERRORS / MESSAGES -->
        @if ($errors->any())
            <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; padding: 10px 12px; border-radius: 8px; font-size: 0.825rem; font-weight: 600; margin-bottom: 16px;">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- REGISTER FORM -->
        <form action="{{ route('register.perform') }}" method="POST" autocomplete="off" id="dhRegisterForm">
            @csrf

            <!-- FULL NAME / PHARMACY NAME -->
            <div class="davahome-field-group mb-2">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-building"></i></span>
                    <input type="text" name="name" class="davahome-input-text" placeholder="Pharmacy / Owner Name" value="{{ old('name') }}" required autofocus>
                </div>
            </div>

            <!-- USERNAME -->
            <div class="davahome-field-group mb-2">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-person-badge"></i></span>
                    <input type="text" name="username" class="davahome-input-text" placeholder="Username (e.g. newpharmacy)" value="{{ old('username') }}" required>
                </div>
            </div>

            <!-- EMAIL -->
            <div class="davahome-field-group mb-2">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="davahome-input-text" placeholder="Email Address" value="{{ old('email') }}" required>
                </div>
            </div>

            <!-- PASSWORD -->
            <div class="davahome-field-group mb-2">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password" class="davahome-input-text" placeholder="Password (min 6 chars)" required>
                </div>
            </div>

            <!-- CONFIRM PASSWORD -->
            <div class="davahome-field-group mb-3">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-shield-check"></i></span>
                    <input type="password" name="password_confirmation" class="davahome-input-text" placeholder="Confirm Password" required>
                </div>
            </div>

            <!-- SUBMIT BUTTON -->
            <button type="submit" class="davahome-submit-btn mb-2" id="submitRegisterBtn">
                <i class="bi bi-check-circle-fill me-1"></i> REGISTER & INITIALIZE CATALOG
            </button>
        </form>

        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="text-decoration-none small text-success fw-bold">
                <i class="bi bi-arrow-left me-1"></i> Back to Login
            </a>
        </div>
    </div>
</div>
@endsection
