/**
 * Quantity Discounts — Frontend JS
 *
 * Marks the level reached with the quantity typed, lets a click on a level
 * set it, and shows the prices of the variation chosen. Prices are applied
 * by the server in the cart; nothing here affects them.
 */
(function () {
    'use strict';

    function init(root) {
        var form = root.closest('form.cart') || document.querySelector('form.cart');
        var tiers = [].slice.call(root.querySelectorAll('[data-wsb-qd-min]'));
        var factor = parseFloat(root.getAttribute('data-wsb-qd-factor')) || 1;
        var percent = root.getAttribute('data-wsb-qd-type') !== 'amount';
        var summary = root.getAttribute('data-wsb-qd-summary');
        var sum = root.querySelector('[data-wsb-qd-sum]');
        // Unknown while a variable product shows "from" prices.
        var price = root.querySelector('.wsb-qd__unit[hidden], [data-wsb-qd-was][hidden]') ? 0 : parseFloat(root.getAttribute('data-wsb-qd-price')) || 0;

        function input() {
            return form && form.querySelector('input.qty, input[name="quantity"]');
        }
        function num(t, name) { return parseFloat(t.getAttribute('data-wsb-qd-' + name)) || 0; }
        function money(n) { return window.WSB && WSB.formatPrice ? WSB.formatPrice(n) : ''; }

        // Rounded like the cart does.
        function unitPrice(p, value) {
            var c = window.wsbData && wsbData.currency || {};
            var d = Math.pow(10, isNaN(parseInt(c.decimals, 10)) ? 2 : parseInt(c.decimals, 10));
            var unit = percent ? p * (1 - value / 100) : p - value * factor;
            return unit > 0 && value ? Math.round((unit + 1e-9) * d) / d : p;
        }

        function mark(active) {
            tiers.forEach(function (t) {
                t.classList.toggle('wsb-qd__tier--active', t === active);
                if (t.tagName === 'BUTTON') t.setAttribute('aria-pressed', t === active ? 'true' : 'false');
            });
        }

        function highlight() {
            var field = input();
            if (!field) return;
            var qty = parseFloat(field.value) || 0;
            var max = parseFloat(field.max);
            var active = null;
            tiers.forEach(function (t) {
                var min = num(t, 'min');
                // One unit is that card only: 2 of "from 3" is no level yet.
                if (min === 1 ? qty === 1 : qty >= min) active = t;
                if (max > 0 && min > max) t.setAttribute('aria-disabled', 'true');
                else t.removeAttribute('aria-disabled');
            });
            mark(active);
            if (!sum) return;
            var value = active ? num(active, 'value') : 0;
            var show = summary && price && value && qty !== num(active, 'min');
            var unit = show ? unitPrice(price, value) : 0;
            sum.hidden = !show;
            sum.textContent = show ? summary.replace('{qty}', qty).replace('{total}', money(unit * qty)).replace('{saved}', money((price - unit) * qty)) : '';
        }

        function prices(p) {
            price = p;
            tiers.forEach(function (t) {
                if (!money(0)) return;
                var qty = num(t, 'min');
                var unit = unitPrice(p, num(t, 'value'));
                [['unit', unit], ['total', unit * qty], ['was', p * qty]].forEach(function (x) {
                    var el = t.querySelector('[data-wsb-qd-' + x[0] + ']');
                    if (!el) return;
                    el.textContent = money(x[1]);
                    el.hidden = false;
                    el.parentNode.hidden = false;
                });
            });
        }

        function set(want) {
            var qty = input();
            if (!qty) return;
            var max = parseFloat(qty.max);
            qty.value = max && want > max ? max : want;
            qty.dispatchEvent(new Event('input', { bubbles: true }));
            qty.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) window.jQuery(qty).trigger('change');
            highlight();
        }

        root.addEventListener('click', function (e) {
            var tier = e.target.closest('button[data-wsb-qd-min]');
            if (!tier || tier.getAttribute('aria-disabled')) return;
            if (input()) set(num(tier, 'min'));
            else mark(tier); // preview
        });

        if (form) {
            form.addEventListener('input', highlight);
            form.addEventListener('change', highlight);
            // Theme + / − buttons change the value without an event.
            form.addEventListener('click', function () { setTimeout(highlight, 50); });
        }

        if (form && window.jQuery) {
            // What the page said before any variation was chosen.
            var initial = [].slice.call(root.querySelectorAll('.wsb-qd__unit, .wsb-qd__prices, [data-wsb-qd-unit], [data-wsb-qd-total], [data-wsb-qd-was]')).map(function (el) {
                return { el: el, text: el.children.length ? null : el.textContent, hidden: el.hidden };
            });
            var firstPrice = price;
            window.jQuery(form).on('found_variation', function (e, v) {
                var sale = v.display_price < v.display_regular_price;
                root.hidden = !v.is_in_stock || v.is_sold_individually === 'yes' || (sale && root.hasAttribute('data-wsb-qd-no-sale'));
                prices(parseFloat(v.display_price) || 0);
                setTimeout(highlight, 0);
            }).on('reset_data', function () {
                root.hidden = false;
                price = firstPrice;
                initial.forEach(function (i) { if (i.text !== null) i.el.textContent = i.text; i.el.hidden = i.hidden; });
                setTimeout(highlight, 0);
            });
        }

        // Level chosen by the merchant to start with (a quantity the page
        // already carries, for example after an error, is respected).
        var first = parseFloat(root.getAttribute('data-wsb-qd-first'));
        if (first && input() && input().value === input().defaultValue && parseFloat(input().value) === 1) set(first);
        else highlight();
    }

    function start() {
        document.querySelectorAll('[data-wsb-module="quantity_discounts"]').forEach(init);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
