<!-- DAVAHOME UNIFIED PHARMACY-THEMED GLOBAL LOADING SYSTEM -->
<style>
/* 1. FULL VIEWPORT OVERLAY - VISUALLY 100% TRANSPARENT (NO DIMMING, NO BLUR) */
.dh-loader-overlay {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    background: transparent !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    z-index: 9999999 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.18s ease, visibility 0.18s ease !important;
    pointer-events: none;
}

.dh-loader-overlay.is-visible {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
}

body.dh-loader-active {
    overflow: hidden !important;
}

/* 2. FLOATING CONTENT CONTAINER (NO CARD, NO CONTAINER, NO BORDER, NO SHADOW) */
.dh-loader-floating-content {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
    margin: 0 !important;
    text-align: center !important;
}

/* 3. SINGLE MEDICINE ANIMATION */
.dh-single-medicine-wrapper {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 70px !important;
    margin-bottom: 10px !important;
}

.dh-single-capsule-svg {
    filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.35)) !important;
    animation: dhCapsuleSmoothMotion 1.8s ease-in-out infinite !important;
}

@keyframes dhCapsuleSmoothMotion {
    0% {
        transform: translateY(0px) rotate(0deg) scale(1);
    }
    50% {
        transform: translateY(-4px) rotate(180deg) scale(1.04);
    }
    100% {
        transform: translateY(0px) rotate(360deg) scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .dh-single-capsule-svg {
        animation: none !important;
        transform: rotate(0deg) !important;
    }
}

/* 4. FLOATING TEXT & SUBTITLE (HIGH CONTRAST ON BOTH LIGHT AND DARK PAGES) */
.dh-loader-text-area {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    gap: 4px !important;
}

.dh-loader-main-text {
    font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
    font-size: 0.95rem !important;
    font-weight: 700 !important;
    color: #0F172A !important;
    text-shadow: 0 0 10px #FFFFFF, 0 0 6px #FFFFFF, 0 1px 2px #FFFFFF !important;
    letter-spacing: 0.2px !important;
}

.dh-loader-sub-text {
    font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
    font-size: 0.8rem !important;
    font-weight: 600 !important;
    color: #334155 !important;
    text-shadow: 0 0 8px #FFFFFF, 0 0 4px #FFFFFF !important;
}

.dh-loader-pulse-dots {
    display: flex !important;
    gap: 5px !important;
    margin-top: 6px !important;
}

.dh-pulse-dot {
    width: 5px !important;
    height: 5px !important;
    border-radius: 50% !important;
    background-color: #16833B !important;
    box-shadow: 0 0 6px #FFFFFF !important;
    animation: dhDotPulse 1.2s infinite ease-in-out !important;
}
.dh-pulse-dot:nth-child(2) { animation-delay: 0.2s !important; }
.dh-pulse-dot:nth-child(3) { animation-delay: 0.4s !important; }

@keyframes dhDotPulse {
    0%, 100% { opacity: 0.3; transform: scale(0.8); }
    50% { opacity: 1; transform: scale(1.2); }
}
</style>

<!-- GLOBAL OVERLAY CONTAINER (FULLY TRANSPARENT, NO CARD, NO BLUR) -->
<div id="davahomeGlobalLoaderOverlay" class="dh-loader-overlay" role="status" aria-live="polite" aria-busy="true">
    <div class="dh-loader-floating-content">

        <!-- SINGLE PHARMACEUTICAL CAPSULE ANIMATION -->
        <div class="dh-single-medicine-wrapper">
            <svg class="dh-single-capsule-svg" width="68" height="34" viewBox="0 0 68 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Outer Base Capsule -->
                <rect x="2" y="2" width="64" height="30" rx="15" fill="#16833B" stroke="rgba(255,255,255,0.25)" stroke-width="1.5"/>
                <!-- Right Half (White) -->
                <path d="M34 2H51C59.2843 2 66 8.71573 66 17C66 25.2843 59.2843 32 51 32H34V2Z" fill="#FFFFFF"/>
                <!-- Center Divider Band (Gold Accent) -->
                <rect x="32" y="2" width="4" height="30" fill="#F4B400"/>
                <!-- Glossy Highlight -->
                <rect x="10" y="5" width="48" height="4" rx="2" fill="#FFFFFF" opacity="0.35"/>
            </svg>
        </div>

        <!-- FLOATING LOADING MESSAGING -->
        <div class="dh-loader-text-area">
            <div class="dh-loader-main-text" id="dhGlobalLoaderMainText">Processing sale...</div>
            <div class="dh-loader-sub-text" id="dhGlobalLoaderSubText">Please wait</div>
            <div class="dh-loader-pulse-dots">
                <span class="dh-pulse-dot"></span>
                <span class="dh-pulse-dot"></span>
                <span class="dh-pulse-dot"></span>
            </div>
        </div>

    </div>
</div>

<script>
(function() {
    let _activeRequestsCount = 0;
    let _thresholdTimer = null;
    let _safetyTimer = null;
    const THRESHOLD_MS = 180;
    const SAFETY_MS = 10000;

    function getRouteDefaultTexts() {
        const path = window.location.pathname;
        if (path.includes('/login')) {
            return { main: 'Signing you in...', sub: 'Please wait' };
        }
        if (path.includes('/billing') || path.includes('/sale-invoice')) {
            return { main: 'Processing sale...', sub: 'Please wait' };
        }
        if (path.includes('/sales-return')) {
            return { main: 'Processing return...', sub: 'Please wait' };
        }
        if (path.includes('/inventory')) {
            return { main: 'Loading inventory...', sub: 'Please wait' };
        }
        if (path.includes('/reports')) {
            return { main: 'Generating report...', sub: 'Please wait' };
        }
        if (path.includes('/outlet-po')) {
            return { main: 'Processing purchase...', sub: 'Please wait' };
        }
        if (path.includes('/cash')) {
            return { main: 'Processing cash...', sub: 'Please wait' };
        }
        return { main: 'Loading DavaHome POS...', sub: 'Please wait' };
    }

    window.showDavahomeLoader = function(mainMsg, subMsg) {
        _activeRequestsCount++;

        const defaults = getRouteDefaultTexts();
        const main = mainMsg || defaults.main;
        const sub = subMsg || defaults.sub;

        const mainEl = document.getElementById('dhGlobalLoaderMainText');
        const subEl = document.getElementById('dhGlobalLoaderSubText');
        if (mainEl) mainEl.textContent = main;
        if (subEl) subEl.textContent = sub;

        if (_thresholdTimer) clearTimeout(_thresholdTimer);

        _thresholdTimer = setTimeout(function() {
            if (_activeRequestsCount > 0) {
                const overlay = document.getElementById('davahomeGlobalLoaderOverlay');
                if (overlay) {
                    overlay.classList.add('is-visible');
                    document.body.classList.add('dh-loader-active');
                }
            }
        }, THRESHOLD_MS);

        if (_safetyTimer) clearTimeout(_safetyTimer);
        _safetyTimer = setTimeout(function() {
            window.hideDavahomeLoader(true);
        }, SAFETY_MS);
    };

    window.hideDavahomeLoader = function(force = false) {
        if (force) {
            _activeRequestsCount = 0;
        } else {
            _activeRequestsCount = Math.max(0, _activeRequestsCount - 1);
        }

        if (_activeRequestsCount === 0) {
            if (_thresholdTimer) {
                clearTimeout(_thresholdTimer);
                _thresholdTimer = null;
            }
            if (_safetyTimer) {
                clearTimeout(_safetyTimer);
                _safetyTimer = null;
            }
            const overlay = document.getElementById('davahomeGlobalLoaderOverlay');
            if (overlay) {
                overlay.classList.remove('is-visible');
            }
            document.body.classList.remove('dh-loader-active');
        }
    };

    // ALIASES FOR BACKWARDS COMPATIBILITY ACROSS CODEBASE
    window.showDavaHomeFullPageLoader = function(msg) {
        window.showDavahomeLoader(msg || 'Loading pharmacy data...', 'Please wait');
    };

    window.hideDavaHomeFullPageLoader = function() {
        window.hideDavahomeLoader(true);
    };

    window.showDavahomeLoginLoader = function(mainMsg, subMsg) {
        window.showDavahomeLoader(mainMsg || 'Signing you in...', subMsg || 'Please wait');
    };

    window.hideDavahomeLoginLoader = function() {
        window.hideDavahomeLoader(true);
    };

    // ALIAS DavaLoader OBJECT
    window.DavaLoader = {
        show: function(msg) { window.showDavahomeLoader(msg); },
        hide: function() { window.hideDavahomeLoader(); },
        forceHide: function() { window.hideDavahomeLoader(true); },
        setButtonProcessing: function(btn, customText) {
            if (!btn) return;
            btn.dataset.originalHtml = btn.innerHTML;
            btn.disabled = true;
            const text = customText || 'Processing...';
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status"></span> ${text}`;
        },
        resetButton: function(btn) {
            if (!btn) return;
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
                delete btn.dataset.originalHtml;
            }
        }
    };

    // CLEANUP LISTENERS FOR PAGE TRANSITIONS
    window.addEventListener('DOMContentLoaded', function() {
        window.hideDavahomeLoader(true);
    });

    window.addEventListener('pageshow', function() {
        window.hideDavahomeLoader(true);
    });

    window.addEventListener('load', function() {
        window.hideDavahomeLoader(true);
    });

    // GLOBAL FORM SUBMISSION LISTENER
    document.addEventListener('submit', function(e) {
        if (e.target && e.target.tagName === 'FORM' && !e.defaultPrevented && !e.target.dataset.noLoader) {
            const action = e.target.getAttribute('action') || '';
            if (action.includes('/logout')) {
                window.showDavahomeLoader('Signing you out...', 'Please wait');
            } else if (action.includes('/login')) {
                window.showDavahomeLoader('Signing you in...', 'Please wait');
            } else {
                window.showDavahomeLoader();
            }
        }
    });
})();
</script>
