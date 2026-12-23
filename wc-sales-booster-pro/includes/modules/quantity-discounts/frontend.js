/**
 * Quantity Discounts — Frontend JS
 *
 * Highlights the tier reached with the quantity typed, lets a click on a tier
 * set it, and shows unit prices of the variation chosen. Prices are applied
 * by the server in the cart; nothing here affects them.
 */
(function () {
    'use strict';

    function init(root) {
        var form = root.closest('form.cart') || document.querySelector('form.cart');
        var tiers = [].slice.call(root.querySelectorAll('[data-wsb-qd-min]'));
        var factor = parseFloat(root.getAttribute('data-wsb-qd-factor')) || 1;
        var percent = root.getAttribute('data-wsb-qd-type') !== 'amount';

        function input() {
            return form && form.querySelector('input.qty, input[name="quantity"]');
        }

        function highlight() {
            var qty = input() ? parseFloat(input().value) || 0 : 0;
            var active = null;
            tiers.forEach(function (t) { if (qty >= parseFloat(t.getAttribute('data-wsb-qd-min'))) active = t; });
            tiers.forEach(function (t) {
                t.classList.toggle('wsb-qd__tier--active', t === active);
                if (t.tagName === 'BUTTON') t.setAttribute('aria-pressed', t === active ? 'true' : 'false');
            });
        }

        function prices(price) {
            tiers.forEach(function (t) {
                var el = t.querySelector('[data-wsb-qd-unit]');
                if (!el || !window.WSB || !WSB.formatPrice) return;
                var v = parseFloat(t.getAttribute('data-wsb-qd-value')) || 0;
                var unit = percent ? price * (1 - v / 100) : price - v * factor;
                el.textContent = WSB.formatPrice(unit > 0 ? unit : price);
                el.parentNode.hidden = false;
            });
        }

        root.addEventListener('click', function (e) {
            var tier = e.target.closest('button[data-wsb-qd-min]');
            var qty = input();
            if (!tier || !qty) return;
            var want = parseFloat(tier.getAttribute('data-wsb-qd-min'));
            var max = parseFloat(qty.max);
            qty.value = max && want > max ? max : want;
            qty.dispatchEvent(new Event('input', { bubbles: true }));
            qty.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) window.jQuery(qty).trigger('change');
            highlight();
        });

        if (form) {
            form.addEventListener('input', highlight);
            form.addEventListener('change', highlight);
            // Theme + / − buttons change the value without an event.
            form.addEventListener('click', function () { setTimeout(highlight, 50); });
        }

        if (form && window.jQuery) {
            var initial = tiers.map(function (t) {
                var el = t.querySelector('[data-wsb-qd-unit]');
                return el ? { el: el, text: el.textContent, hidden: el.parentNode.hidden } : null;
            }).filter(Boolean);
            window.jQuery(form).on('found_variation', function (e, v) {
                var sale = v.display_price < v.display_regular_price;
                root.hidden = !v.is_in_stock || v.is_sold_individually === 'yes' || (sale && root.hasAttribute('data-wsb-qd-no-sale'));
                prices(parseFloat(v.display_price) || 0);
                setTimeout(highlight, 0);
            }).on('reset_data', function () {
                root.hidden = false;
                initial.forEach(function (i) { i.el.textContent = i.text; i.el.parentNode.hidden = i.hidden; });
            });
        }
        highlight();
    }

    function start() {
        document.querySelectorAll('[data-wsb-module="quantity_discounts"]').forEach(init);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
