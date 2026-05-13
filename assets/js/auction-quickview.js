/**
 * Auction Quick View drawer.
 *
 * Intercepts clicks on `.cca-carousel-btn-quickview` (desktop only),
 * fetches rendered HTML from the cca_quickview AJAX endpoint, and slides
 * the drawer in from the right. Esc / scrim / Go Back closes.
 *
 * On mobile (<= 991px) the click is NOT intercepted — the existing
 * link-to-product-page behaviour is preserved.
 *
 * Requires `window.ccaQuickview = { ajaxUrl: '...' }` localized by PHP.
 */
(function () {
    if (window.__ccaQuickviewInit) return;
    window.__ccaQuickviewInit = true;

    var DESKTOP_MIN_PX = 992;
    var openTrigger = null; // remember the button so we can return focus on close

    function getDrawer() {
        return document.querySelector('[data-cca-quickview-drawer]');
    }

    function getContent() {
        return document.querySelector('[data-cca-quickview-content]');
    }

    function getActionsSlot() {
        return document.querySelector('[data-cca-quickview-actions]');
    }

    function setActions(html) {
        var slot = getActionsSlot();
        if (!slot) return;
        slot.innerHTML = html || '';
        // Notify Woodmart so the wishlist module can pick up the new
        // .wd-wishlist-btn (its handler is delegated, but its initial
        // button-state sync runs once at page load).
        if (window.jQuery) {
            window.jQuery(document.body).trigger('wood-images-loaded');
        }
    }

    function clearActions() {
        var slot = getActionsSlot();
        if (slot) slot.innerHTML = '';
    }

    function isDesktop() {
        return window.matchMedia('(min-width: ' + DESKTOP_MIN_PX + 'px)').matches;
    }

    function showLoading() {
        var content = getContent();
        if (!content) return;
        content.innerHTML =
            '<div class="cca-quickview-loading" aria-live="polite">' +
                '<div class="cca-quickview-spinner" aria-hidden="true"></div>' +
            '</div>';
    }

    function showError(message) {
        var content = getContent();
        if (!content) return;
        content.innerHTML =
            '<div class="cca-quickview-error">' +
                String(message || 'Something went wrong loading the auction.') +
            '</div>';
    }

    function openDrawer() {
        var drawer = getDrawer();
        if (!drawer) return;
        drawer.hidden = false;
        // Force a reflow so the CSS transition fires when we add .is-open.
        // eslint-disable-next-line no-unused-expressions
        drawer.offsetHeight;
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cca-quickview-locked');
    }

    function closeDrawer() {
        var drawer = getDrawer();
        if (!drawer) return;
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('cca-quickview-locked');
        // Hide after the transition so screen readers + tab order skip it.
        window.setTimeout(function () {
            if (!drawer.classList.contains('is-open')) {
                drawer.hidden = true;
                clearActions();
            }
        }, 320);
        if (openTrigger && typeof openTrigger.focus === 'function') {
            openTrigger.focus();
        }
        openTrigger = null;
    }

    function fetchQuickview(productId) {
        if (!window.ccaQuickview || !window.ccaQuickview.ajaxUrl) {
            showError('Quick view is not configured.');
            return;
        }
        var body = new URLSearchParams();
        body.set('action', 'cca_quickview');
        body.set('product_id', String(productId));

        showLoading();

        window.fetch(window.ccaQuickview.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json || !json.success || !json.data || !json.data.html) {
                    var msg = (json && json.data && json.data.message) || 'Unable to load this auction.';
                    showError(msg);
                    return;
                }
                var content = getContent();
                if (content) content.innerHTML = json.data.html;
                setActions(json.data.actions || '');
            })
            .catch(function () {
                showError('Network error — please try again.');
            });
    }

    /**
     * Toggle WUA watchlist for the given auction product.
     * Mirrors WUA's own .uwa-watchlist-action click handler — same endpoint,
     * same params. The endpoint returns HTML (the full toggled button) which
     * we don't actually need; we flip the icon's visual state ourselves.
     */
    function toggleWatchlist(button) {
        var productId = parseInt(button.getAttribute('data-product-id'), 10);
        if (!productId || !window.ccaQuickview || !window.ccaQuickview.ajaxUrl) return;
        if (button.classList.contains('is-busy')) return;

        button.classList.add('is-busy');

        var params = new URLSearchParams();
        params.set('post_id', String(productId));
        params.set('uwa-ajax', 'watchlist');

        window.fetch(
            window.ccaQuickview.ajaxUrl + '?' + params.toString(),
            { method: 'GET', credentials: 'same-origin' }
        )
            .then(function () {
                button.classList.toggle('is-active');
                var nowActive = button.classList.contains('is-active');
                button.setAttribute('aria-pressed', nowActive ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    nowActive ? 'Remove from watchlist' : 'Add to watchlist'
                );
            })
            .catch(function () {
                /* swallow — keep state unchanged */
            })
            .finally(function () {
                button.classList.remove('is-busy');
            });
    }

    /**
     * Place a bid via our cca_quickview_place_bid endpoint, which routes
     * through WUA's UWA_Bid::uwa_bidplace(). On success the drawer body is
     * replaced with a freshly-rendered version (updated bid count + min);
     * on failure an inline notice appears under the form.
     */
    function placeBid(form) {
        if (!form || !window.ccaQuickview || !window.ccaQuickview.ajaxUrl) return;
        if (form.classList.contains('is-busy')) return;

        var input = form.querySelector('input[name="uwa_bid_value"]');
        var submit = form.querySelector('.cca-quickview-bid-submit');
        var notice = form.querySelector('[data-cca-quickview-notice]');
        var body = form.closest('.cca-quickview-body');
        var productId = body && parseInt(body.getAttribute('data-product-id'), 10);
        var bidValue = input ? parseFloat(input.value) : 0;
        if (!productId || !bidValue) return;

        form.classList.add('is-busy');
        if (submit) {
            submit.disabled = true;
            submit.dataset.originalLabel = submit.dataset.originalLabel || submit.textContent;
            submit.textContent = 'Placing bid…';
        }
        if (notice) {
            notice.hidden = true;
            notice.textContent = '';
            notice.classList.remove('is-error', 'is-success');
        }

        var params = new URLSearchParams();
        params.set('action', 'cca_quickview_place_bid');
        params.set('product_id', String(productId));
        params.set('bid', String(bidValue));

        window.fetch(window.ccaQuickview.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        })
            .then(function (res) { return res.json().catch(function () { return null; }); })
            .then(function (json) {
                var success = !!(json && json.success);
                var data = json && json.data ? json.data : {};

                if (success && data.html) {
                    var content = getContent();
                    if (content) content.innerHTML = data.html;
                    // Surface the success message inside the freshly-rendered notice slot.
                    var freshNotice = document.querySelector('[data-cca-quickview-notice]');
                    if (freshNotice) {
                        freshNotice.textContent = data.message || 'Your bid was placed successfully.';
                        freshNotice.classList.add('is-success');
                        freshNotice.hidden = false;
                    }
                    return;
                }

                var msg = (data && data.message) || 'Bid was not placed. Please try again.';
                if (notice) {
                    notice.textContent = msg;
                    notice.classList.add('is-error');
                    notice.hidden = false;
                }
            })
            .catch(function () {
                if (notice) {
                    notice.textContent = 'Network error — please try again.';
                    notice.classList.add('is-error');
                    notice.hidden = false;
                }
            })
            .finally(function () {
                form.classList.remove('is-busy');
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = submit.dataset.originalLabel || 'Bid Now';
                }
            });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target.closest && e.target.closest('[data-cca-quickview-bid-form]');
        if (!form) return;
        e.preventDefault();
        placeBid(form);
    });

    document.addEventListener('click', function (e) {
        // Watchlist button click (inside the drawer header).
        var watchlistBtn = e.target.closest && e.target.closest('[data-cca-quickview-watchlist]');
        if (watchlistBtn) {
            e.preventDefault();
            e.stopPropagation();
            toggleWatchlist(watchlistBtn);
            return;
        }

        // Wishlist click is intentionally NOT intercepted — the .wd-wishlist-btn
        // markup we render inside the drawer matches Woodmart's standard,
        // so its delegated handler (woodmartThemeModule.$body.on('click',
        // '.wd-wishlist-btn a', ...)) processes it natively.

        var trigger = e.target.closest && e.target.closest('[data-cca-quickview]');
        if (trigger) {
            // Mobile: keep the default behaviour (navigate to product page).
            if (!isDesktop()) return;

            var productId = parseInt(trigger.getAttribute('data-cca-quickview'), 10);
            if (!productId) return;

            e.preventDefault();
            e.stopPropagation();
            openTrigger = trigger;
            openDrawer();
            fetchQuickview(productId);
            return;
        }

        var dismiss = e.target.closest && e.target.closest('[data-cca-quickview-dismiss]');
        if (dismiss) {
            e.preventDefault();
            closeDrawer();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var drawer = getDrawer();
            if (drawer && drawer.classList.contains('is-open')) {
                closeDrawer();
            }
        }
    });
})();
