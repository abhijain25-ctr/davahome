import * as bootstrap from 'bootstrap';

// Live Status Bar Clock
function initStatusBarClock() {
    const clockElement = document.getElementById('dh-live-clock');
    const dateElement = document.getElementById('dh-live-date');

    if (!clockElement && !dateElement) return;

    function updateTime() {
        const now = new Date();
        
        if (clockElement) {
            clockElement.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        
        if (dateElement) {
            dateElement.textContent = now.toLocaleDateString([], { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' });
        }
    }

    updateTime();
    setInterval(updateTime, 1000);
}

// Password Visibility Toggle
function initPasswordToggle() {
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('passwordInput');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
            }
        });
    }
}

// Global Desktop Keyboard Shortcuts
function initKeyboardShortcuts() {
    document.addEventListener('keydown', function (e) {
        // F2 - Go to Billing
        if (e.key === 'F2') {
            e.preventDefault();
            const billingLink = document.getElementById('nav-billing-link');
            if (billingLink) billingLink.click();
        }
        
        // F4 - Focus Search if present
        if (e.key === 'F4') {
            e.preventDefault();
            const searchInput = document.getElementById('dh-global-search') || document.getElementById('barcodeInput');
            if (searchInput) searchInput.focus();
        }

        // F1 - Go to Dashboard
        if (e.key === 'F1') {
            e.preventDefault();
            const dashLink = document.getElementById('nav-dashboard-link');
            if (dashLink) dashLink.click();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initStatusBarClock();
    initPasswordToggle();
    initKeyboardShortcuts();
});
