{{-- Pricing section behaviour (billing toggle, comparison table, dashboard upgrade flow). Needs $upgradeMode. --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        try {
            const upgradeToastRaw = sessionStorage.getItem('upgrade_toast');
            if (upgradeToastRaw) {
                sessionStorage.removeItem('upgrade_toast');
                const upgradeToast = JSON.parse(upgradeToastRaw);
                if (upgradeToast && upgradeToast.type && upgradeToast.message && typeof toastr !== 'undefined') {
                    toastr[upgradeToast.type](upgradeToast.message);
                }
            }
        } catch (e) {
            // ignore
        }

        const billingToggle = document.getElementById('billingToggle');
        const monthlyPrices = document.querySelectorAll('.monthly-price');
        const yearlyPrices = document.querySelectorAll('.yearly-price');
        const monthlyPeriods = document.querySelectorAll('.monthly-period');
        const yearlyPeriods = document.querySelectorAll('.yearly-period');
        const yearlyTotals = document.querySelectorAll('.yearly-total');
        const monthlyLabel = document.getElementById('monthlyLabel');
        const yearlyLabel = document.getElementById('yearlyLabel');

        if (billingToggle) {
            billingToggle.addEventListener('change', function() {
                const isYearly = this.checked;

                document.querySelectorAll('.js-get-started[data-plan-slug]').forEach((link) => {
                    try {
                        const url = new URL(link.href, window.location.origin);
                        url.searchParams.set('billing', isYearly ? 'yearly' : 'monthly');
                        url.searchParams.set('plan', link.dataset.planSlug);
                        link.href = url.pathname + url.search;
                    } catch (e) {}
                });
                
                monthlyPrices.forEach(price => {
                    price.style.display = isYearly ? 'none' : 'inline';
                });
                
                yearlyPrices.forEach(price => {
                    price.style.display = isYearly ? 'inline' : 'none';
                });
                
                monthlyPeriods.forEach(period => {
                    period.style.display = isYearly ? 'none' : 'inline';
                });
                
                yearlyPeriods.forEach(period => {
                    period.style.display = isYearly ? 'inline' : 'none';
                });
                
                yearlyTotals.forEach(total => {
                    total.style.display = isYearly ? 'block' : 'none';
                });

                document.querySelectorAll('.monthly-total').forEach(line => {
                    line.style.display = isYearly ? 'none' : 'block';
                });

                // Update label styling
                if (isYearly) {
                    monthlyLabel.style.opacity = '0.6';
                    yearlyLabel.style.opacity = '1';
                    yearlyLabel.style.fontWeight = '600';
                    monthlyLabel.style.fontWeight = '400';
                } else {
                    monthlyLabel.style.opacity = '1';
                    yearlyLabel.style.opacity = '0.6';
                    monthlyLabel.style.fontWeight = '600';
                    yearlyLabel.style.fontWeight = '400';
                }
            });
        }

        // Prevent swipe gestures on comparison table
        const comparisonTableWrapper = document.querySelector('.comparison-table-wrapper');
        if (comparisonTableWrapper) {
            let touchStartX = 0;
            let touchStartY = 0;
            let touchStartTime = 0;
            let lastTouchX = 0;
            let lastTouchY = 0;
            let isScrolling = false;

            comparisonTableWrapper.addEventListener('touchstart', function(e) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                lastTouchX = touchStartX;
                lastTouchY = touchStartY;
                touchStartTime = Date.now();
                isScrolling = false;
            }, { passive: true });

            comparisonTableWrapper.addEventListener('touchmove', function(e) {
                const touchX = e.touches[0].clientX;
                const touchY = e.touches[0].clientY;
                const deltaX = touchX - lastTouchX;
                const deltaY = touchY - lastTouchY;
                const totalDeltaX = Math.abs(touchX - touchStartX);
                const totalDeltaY = Math.abs(touchY - touchStartY);

                lastTouchX = touchX;
                lastTouchY = touchY;

                // If there's significant vertical movement, it's scrolling
                if (totalDeltaY > 10) {
                    isScrolling = true;
                }

                // Check if this is a horizontal swipe gesture (not table scrolling)
                if (Math.abs(deltaX) > Math.abs(deltaY) && totalDeltaX > 30 && !isScrolling) {
                    const scrollLeft = comparisonTableWrapper.scrollLeft;
                    const scrollWidth = comparisonTableWrapper.scrollWidth;
                    const clientWidth = comparisonTableWrapper.clientWidth;
                    const maxScroll = scrollWidth - clientWidth;

                    // Only prevent if we're trying to swipe beyond scroll boundaries
                    const tryingToSwipeLeft = deltaX < 0 && scrollLeft <= 5;
                    const tryingToSwipeRight = deltaX > 0 && scrollLeft >= (maxScroll - 5);

                    if (tryingToSwipeLeft || tryingToSwipeRight || maxScroll <= 0) {
                        // This is a swipe gesture, prevent it
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                }
            }, { passive: false });

            comparisonTableWrapper.addEventListener('touchend', function(e) {
                const touchEndX = e.changedTouches[0].clientX;
                const touchEndY = e.changedTouches[0].clientY;
                const deltaX = touchEndX - touchStartX;
                const deltaY = Math.abs(touchEndY - touchStartY);
                const deltaTime = Date.now() - touchStartTime;
                const minSwipeDistance = 50;
                const maxSwipeTime = 400;

                // Prevent fast horizontal swipes that aren't scrolling
                if (!isScrolling && 
                    Math.abs(deltaX) > deltaY && 
                    Math.abs(deltaX) > minSwipeDistance && 
                    deltaTime < maxSwipeTime) {
                    // This is a swipe gesture - prevent any navigation
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                }
            }, { passive: true });
        }

        // Fix tooltip positioning to prevent clipping (only for comparison table)
        const comparisonTableTooltips = document.querySelectorAll('.comparison-table-wrapper .feature-tooltip');
        comparisonTableTooltips.forEach(function(button) {
            let tooltipElement = null;
            let closeHandler = null;

            function showTooltip() {
                if (tooltipElement) {
                    return;
                }

                const tooltipText = button.getAttribute('data-tooltip');
                if (!tooltipText) return;

                // Hide CSS tooltip by adding a class
                button.classList.add('js-tooltip-active');

                const rect = button.getBoundingClientRect();
                tooltipElement = document.createElement('div');
                tooltipElement.className = 'dynamic-tooltip';
                tooltipElement.textContent = tooltipText;
                
                // Calculate position
                const leftPos = rect.left + (rect.width / 2);
                const bottomPos = window.innerHeight - rect.top + 10;
                
                tooltipElement.style.cssText = `
                    position: fixed;
                    background: #111;
                    color: #fff;
                    padding: 8px 12px;
                    border-radius: 6px;
                    font-size: 12px;
                    line-height: 1.4;
                    max-width: 220px;
                    z-index: 99999;
                    pointer-events: none;
                    opacity: 0;
                    transition: opacity 0.2s ease;
                    left: ${leftPos}px;
                    bottom: ${bottomPos}px;
                    transform: translateX(-50%);
                    white-space: normal;
                    word-wrap: break-word;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
                `;
                document.body.appendChild(tooltipElement);

                // Show tooltip
                setTimeout(() => {
                    tooltipElement.style.opacity = '1';
                }, 10);
            }

            function hideTooltip() {
                if (tooltipElement) {
                    tooltipElement.style.opacity = '0';
                    setTimeout(() => {
                        if (tooltipElement && tooltipElement.parentNode) {
                            tooltipElement.remove();
                        }
                        tooltipElement = null;
                    }, 200);
                }
                // Remove class to restore CSS tooltip
                button.classList.remove('js-tooltip-active');
                
                // Remove close handler if exists
                if (closeHandler) {
                    document.removeEventListener('click', closeHandler);
                    closeHandler = null;
                }
            }

            // For mobile (touch devices) - click to toggle
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (tooltipElement) {
                    hideTooltip();
                } else {
                    showTooltip();
                    // Close on outside click
                    setTimeout(() => {
                        closeHandler = function(event) {
                            if (!button.contains(event.target) && (!tooltipElement || !tooltipElement.contains(event.target))) {
                                hideTooltip();
                            }
                        };
                        document.addEventListener('click', closeHandler);
                    }, 100);
                }
            });

            // For desktop (hover) - use JavaScript tooltip to prevent clipping
            button.addEventListener('mouseenter', showTooltip);
            button.addEventListener('mouseleave', hideTooltip);
            button.addEventListener('focus', showTooltip);
            button.addEventListener('blur', hideTooltip);
        });

@if($upgradeMode ?? false)
        initUpgradePlanFlow();

        function initUpgradePlanFlow() {
            // Rendered only when the server saw ?upgrade_token= (UpgradeMode), so the token is in the query.
            const upgradeToken = new URL(window.location.href).searchParams.get('upgrade_token');
            if (!upgradeToken) {
                return;
            }

            // Drop the token from the address bar (and from history / shared links).
            try {
                window.history.replaceState({}, '', `${window.location.pathname}#pricing`);
            } catch (e) {
                // ignore
            }

            // Plan ids the gym may upgrade to; filled only by a successful validate-token call.
            // Nothing outside this set can ever reach /api/subscription/upgrade.
            const upgradeState = { token: upgradeToken, allowedIds: new Set(), inFlight: false };

            // The server rendered the upgrade bar and buttons (disabled, aria-busy) instead of the
            // sign-up CTAs; they stay disabled until validate-token answers.
            const pricingSection = document.getElementById('pricing');
            document.documentElement.classList.add('js-upgrade-mode');
            if (pricingSection) {
                pricingSection.classList.add('js-upgrade-loading');
            }
            scrollToPricing();

            document.addEventListener('click', function(e) {
                const target = e.target;
                if (!(target instanceof Element)) {
                    return;
                }
                const upgradeBtn = target.closest('.js-upgrade-plan-btn');
                if (!(upgradeBtn instanceof HTMLButtonElement) || upgradeBtn.disabled || upgradeState.inFlight) {
                    return;
                }
                const selectedPlanId = String(upgradeBtn.dataset.planId || '');
                if (!upgradeState.allowedIds.has(selectedPlanId)) {
                    return;
                }
                upgradeState.inFlight = true;
                // On success the browser is leaving for the payment page, so keep everything locked.
                runUpgrade({ token: upgradeState.token, selectedPlanId, upgradeBtn })
                    .then((ok) => { if (ok === false) { upgradeState.inFlight = false; } });
            });

            const gymividaWebsiteBaseUrl = @json(rtrim((string) config('app.gymivida_website'), '/'));
            fetch(`${gymividaWebsiteBaseUrl}/api/v1/subscription/validate-token`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ token: upgradeToken }),
            })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error(`Token validation failed (${response.status})`);
                }
                const payload = await response.json();
                if (!payload || payload.status === false || !payload.data || typeof payload.data !== 'object') {
                    throw new Error('Token validation failed');
                }
                applyUpgradeState(payload.data, upgradeState);
            })
            .catch(() => {
                // Fail closed: 403 (expired / used), network error or bad payload.
                upgradeState.allowedIds.clear();
                getUpgradeButtons().forEach((btn) => { btn.disabled = true; });
                document.querySelectorAll('.js-upgrade-expired').forEach((el) => el.classList.remove('d-none'));
            })
            .finally(() => {
                if (pricingSection) {
                    pricingSection.classList.remove('js-upgrade-loading');
                }
                getUpgradeButtons().forEach((btn) => btn.removeAttribute('aria-busy'));
                requestAnimationFrame(scrollToPricing);
            });
        }

        function getUpgradeButtons() {
            return document.querySelectorAll('.js-upgrade-plan-btn[data-plan-id]');
        }

        function scrollToPricing() {
            const section = document.getElementById('pricing');
            if (!section) {
                return;
            }
            // Home sections use content-visibility placeholders; reveal them so the offset is real.
            document.querySelectorAll('body.home-page main.main > section').forEach((s) => {
                s.style.contentVisibility = 'visible';
            });
            const margin = parseInt(getComputedStyle(section).scrollMarginTop, 10) || 0;
            window.scrollTo({ top: Math.max(0, section.getBoundingClientRect().top + window.scrollY - margin), behavior: 'auto' });
        }

        function applyUpgradeState(data, upgradeState) {
            const normalizeName = (value) => String(value ?? '').trim().toLowerCase();
            const currentPlanName = normalizeName(data.current_plan);

            // id -> English name, as the platform reports it.
            const allowed = new Map();
            (Array.isArray(data.allowed_upgrades) ? data.allowed_upgrades : []).forEach((plan) => {
                if (plan && plan.id !== undefined && plan.id !== null && String(plan.id) !== '') {
                    allowed.set(String(plan.id), normalizeName(plan.name));
                }
            });

            const classify = (planId, planName) => {
                const name = normalizeName(planName);
                if (currentPlanName && name === currentPlanName) {
                    return 'current';
                }
                if (allowed.has(planId)) {
                    // Safety net: if the platform names this id differently, don't sell the wrong plan.
                    const allowedName = allowed.get(planId);
                    if (!allowedName || allowedName === name) {
                        return 'upgrade';
                    }
                }
                return 'downgrade';
            };

            const labels = {
                current: @json(__('pricing.current_plan')),
                downgrade: @json(__('pricing.downgrade')),
            };

            upgradeState.allowedIds.clear();

            getUpgradeButtons().forEach((btn) => {
                const planId = String(btn.dataset.planId || '');
                const state = classify(planId, btn.dataset.planName);
                btn.dataset.upgradeState = state;
                btn.disabled = state !== 'upgrade';
                btn.textContent = state === 'upgrade' ? (btn.dataset.upgradeLabel || btn.textContent) : labels[state];
                if (state === 'upgrade') {
                    upgradeState.allowedIds.add(planId);
                }
            });

            document.querySelectorAll('.pricing-card[data-plan-id]').forEach((card) => {
                const state = classify(String(card.dataset.planId || ''), card.dataset.planName);
                card.classList.toggle('current-plan', state === 'current');
                card.classList.toggle('is-downgrade', state === 'downgrade');
                const badge = card.querySelector('.current-plan-badge');
                if (badge) {
                    badge.classList.toggle('d-none', state !== 'current');
                }
            });

            document.querySelectorAll('.comparison-table thead th[data-plan-id]').forEach((th) => {
                const btn = document.querySelector(`.js-upgrade-actions-row .js-upgrade-plan-btn[data-plan-id="${CSS.escape(th.dataset.planId || '')}"]`);
                th.classList.toggle('current-plan', !!btn && btn.dataset.upgradeState === 'current');
            });
        }

        function runUpgrade({ token, selectedPlanId, upgradeBtn }) {
            const originalText = upgradeBtn.textContent;
            upgradeBtn.disabled = true;
            upgradeBtn.classList.add('js-upgrading');
            upgradeBtn.textContent = @json(__('pricing.upgrading'));

            return fetch('/api/subscription/upgrade', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    token,
                    selected_plan_id: Number(selectedPlanId),
                }),
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const message = data?.message || @json(__('pricing.upgrade_failed'));
                    throw new Error(message);
                }

                const paymentUrl = (function resolvePaymentUrl(payload) {
                    if (!payload || typeof payload !== 'object') {
                        return null;
                    }
                    const inner = payload.data && typeof payload.data === 'object' ? payload.data : null;
                    const candidates = [
                        payload.payment_url,
                        payload.paymentUrl,
                        inner?.payment_url,
                        inner?.paymentUrl,
                    ];
                    for (let i = 0; i < candidates.length; i++) {
                        const u = candidates[i];
                        if (typeof u === 'string' && u.trim()) {
                            return u.trim();
                        }
                    }
                    return null;
                })(data);

                try {
                    sessionStorage.setItem('upgrade_toast', JSON.stringify({
                        type: 'success',
                        message: data?.message || @json(__('pricing.upgrade_request_sent')),
                    }));
                } catch (e) {
                    // ignore
                }

                try {
                    window.history.replaceState({}, '', `${window.location.pathname}#pricing`);
                } catch (e) {
                    // ignore
                }

                if (paymentUrl) {
                    // Full navigation avoids popup blockers (window.open after async fetch is often blocked).
                    window.location.assign(paymentUrl);
                    return;
                }

                window.location.reload();
            })
            .catch((err) => {
                if (typeof toastr !== 'undefined') {
                    toastr.error(err?.message || @json(__('pricing.upgrade_failed')));
                }
                upgradeBtn.disabled = false;
                upgradeBtn.classList.remove('js-upgrading');
                upgradeBtn.textContent = originalText;
                return false;
            });
        }
@else
        // Old dashboard links put the token in the hash (#pricing?upgrade_token=…), which the
        // server can't see: reload with it in the query so upgrade mode is rendered server-side.
        (function () {
            const hashToken = new URLSearchParams((window.location.hash || '').split('?')[1] || '').get('upgrade_token');
            if (hashToken) {
                window.location.replace(`${window.location.pathname}?upgrade_token=${encodeURIComponent(hashToken)}#pricing`);
            }
        })();
@endif
    });
</script>
