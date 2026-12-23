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

    document.addEventListener('change', function (e) {
        var sel = e.target.closest && e.target.closest('.wsb-ca [data-wsb-bt-option]');
        if (!sel) return;
        sel.removeAttribute('aria-invalid');
        note(sel.closest('.wsb-ca'), '');
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-wsb-ca-add]');
        if (!btn || btn.disabled || !window.WSB || !WSB.addToCart) return;
        var root = btn.closest('.wsb-ca');
        var item = btn.closest('.wsb-ca__item');
        var option = item.querySelector('[data-wsb-bt-option]');
        if (option && !option.value) {
            option.setAttribute('aria-invalid', 'true');
            option.focus();
            note(root, option.options[0].textContent);
            return;
        }
        var label = btn.textContent;
        btn.disabled = true;
        btn.textContent = root.getAttribute('data-wsb-ca-adding');
        note(root, '');
        WSB.addToCart(option ? option.value : btn.getAttribute('data-wsb-ca-add'), 1, 'cart_addons').then(function (ok) {
            btn.textContent = ok ? root.getAttribute('data-wsb-ca-added') : label;
            if (!ok) {
                btn.disabled = false;
                note(root, root.getAttribute('data-wsb-ca-error'));
                return;
            }
            refreshCart();
        });
    });
})();
