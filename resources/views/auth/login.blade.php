@extends('layouts.auth')

@section('title', 'DAVAHOME RX POS - Desktop Pharmacy Login')

@section('content')
<div class="davahome-fullscreen-root">
    
    <!-- TOP CENTERED LOGO -->
    <div class="davahome-top-logo-wrap">
        <x-app-logo variant="login" style="max-width: 280px; width: 280px; height: auto;" />
    </div>

    <!-- LOGIN CARD DIRECTLY UNDER LOGO -->
    <div class="davahome-card">
        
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

        @if (session('info'))
            <div style="background: #EFF6FF; border: 1px solid #BFDBFE; color: #2563EB; padding: 10px 12px; border-radius: 8px; font-size: 0.825rem; font-weight: 600; margin-bottom: 16px;">
                <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
            </div>
        @endif

        @if (session('error'))
            <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; padding: 10px 12px; border-radius: 8px; font-size: 0.825rem; font-weight: 600; margin-bottom: 16px;">
                <i class="bi bi-shield-x me-2"></i> {{ session('error') }}
            </div>
        @endif

        <!-- LOGIN FORM -->
        <form action="{{ route('login.perform') }}" method="POST" autocomplete="off" id="dhLoginForm" onsubmit="handleLoginSubmit(event)">
            @csrf

            <!-- USERNAME / EMAIL -->
            <div class="davahome-field-group">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-person-fill"></i></span>
                    <input type="text" 
                           name="login" 
                           id="loginInput" 
                           class="davahome-input-text" 
                           placeholder="Username"
                           value="{{ old('login', '') }}" 
                           required 
                           autofocus
                           tabindex="1">
                </div>
            </div>

            <!-- PASSWORD -->
            <div class="davahome-field-group">
                <div class="davahome-input-box">
                    <span class="davahome-input-icon"><i class="bi bi-lock-fill"></i></span>
                    <div class="davahome-password-wrapper">
                        <input type="password" 
                               name="password" 
                               id="loginPassword" 
                               class="davahome-input-text" 
                               placeholder="Password" 
                               value=""
                               required
                               tabindex="2">
                        <button type="button" 
                                class="davahome-eye-toggle"
                                id="togglePasswordBtn"
                                onclick="togglePasswordVisibility(event)"
                                tabindex="3"
                                aria-label="Show password"
                                aria-pressed="false"
                                title="Show/Hide Password">
                            <i class="bi bi-eye-fill" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- LOGIN BUTTON -->
            <button type="submit" class="davahome-submit-btn" id="submitLoginBtn" tabindex="4">
                <span id="submitBtnText">LOGIN</span>
            </button>
        </form>
    </div>

</div>

<script>
    function togglePasswordVisibility(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const passwordInput = document.getElementById('loginPassword') || document.getElementById('passwordInput');
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (!passwordInput) return false;
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-label', 'Hide password');
                toggleBtn.setAttribute('aria-pressed', 'true');
            }
            if (toggleIcon) {
                toggleIcon.className = 'bi bi-eye-slash-fill';
            }
        } else {
            passwordInput.type = 'password';
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-label', 'Show password');
                toggleBtn.setAttribute('aria-pressed', 'false');
            }
            if (toggleIcon) {
                toggleIcon.className = 'bi bi-eye-fill';
            }
        }
        return false;
    }

    function handleLoginSubmit(event) {
        const loginVal = document.getElementById('loginInput').value.trim();
        const passEl = document.getElementById('loginPassword') || document.getElementById('passwordInput');
        const passVal = passEl ? passEl.value : '';

        if (!loginVal || !passVal) {
            event.preventDefault();
            return false;
        }

        const btn = document.getElementById('submitLoginBtn');
        const text = document.getElementById('submitBtnText');

        if (btn) btn.disabled = true;
        if (text) text.innerText = 'LOGGING IN...';

        if (window.showDavahomeLoader) {
            window.showDavahomeLoader('Signing you in...', 'Authenticating credentials');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.hideDavahomeLoader) {
            window.hideDavahomeLoader(true);
        }
        const btn = document.getElementById('submitLoginBtn');
        const text = document.getElementById('submitBtnText');
        if (btn) btn.disabled = false;
        if (text) text.innerText = 'LOGIN';
    });
</script>
@endsection
