/**
 * Cart Suggestions — Frontend JS
 *
 * Adds a suggestion without leaving the cart and refreshes the cart in place,
 * both the classic one and the block one.
 */
(function () {
    'use strict';

    function note(root, text) {
        var el = root.querySelector('[data-wsb-ca-note]');
        if (!el) return;
        el.textContent = text || '';
        el.hidden = !text;
    }

    function refreshCart() {
        // Block cart: ask its data store to load the cart again.
        if (document.querySelector('.wp-block-woocommerce-cart') && window.wp && wp.data) {
            var cart = wp.data.dispatch('wc/store/cart');
            if (cart && cart.invalidateResolutionForStore) { cart.invalidateResolutionForStore(); return; }
        }
        var form = document.querySelector('form.woocommerce-cart-form');
        if (form && window.jQuery) window.jQuery(document.body).trigger('wc_update_cart');
        else if (form) window.location.reload();
    }

    document.addEventListener('wsb:pick', function (e) {
        var root = e.target.closest('.wsb-ca');
        if (root && !e.detail.silent) note(root, '');
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-wsb-ca-add]');
        if (!btn || btn.disabled || !window.WSB || !WSB.addToCart) return;
        var root = btn.closest('.wsb-ca');
        var pick = btn.closest('.wsb-ca__item').querySelector('.wsb-pick');
        var id = pick ? pick.getAttribute('data-value') : btn.getAttribute('data-wsb-ca-add');
        if (!id) { WSB.pickMissing(pick); return; }
        var text = btn.querySelector('span');
        var label = text.textContent;
        btn.disabled = true;
        text.textContent = root.getAttribute('data-wsb-ca-adding');
        note(root, '');
        WSB.addToCart(id, 1, 'cart_addons').then(function (ok) {
            text.textContent = ok ? root.getAttribute('data-wsb-ca-added') : label;
            btn.classList.toggle('is-done', ok);
            if (!ok) {
                btn.disabled = false;
                note(root, root.getAttribute('data-wsb-ca-error'));
                return;
            }
            refreshCart();
        });
    });

    // The classic cart replaces its HTML after every change.
    if (window.jQuery) window.jQuery(document.body).on('updated_wc_div updated_cart_totals', function () { if (window.WSB && WSB.initPickers) WSB.initPickers(); });
})();
