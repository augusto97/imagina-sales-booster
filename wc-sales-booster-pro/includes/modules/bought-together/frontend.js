/**
 * Bought Together — Frontend JS
 */
(function () {
    'use strict';

    function init() {
        // Checkbox toggle → recalculate total.
        document.addEventListener('change', function (e) {
            var cb = e.target.closest('[data-wsb-bt-check]');
            if (!cb) return;
            var container = cb.closest('[data-wsb-module="bought_together"]');
            if (container) recalculate(container);
        });

        // Add to cart button.
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-wsb-bt-add]');
            if (!btn) return;
            e.preventDefault();
            var container = btn.closest('[data-wsb-module="bought_together"]');
            if (container) addAllToCart(container, btn);
        });
    }

    function recalculate(container) {
        var discount = parseFloat(container.getAttribute('data-wsb-bt-discount')) || 0;
        var total = 0;

        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            var price = parseFloat(el.getAttribute('data-wsb-bt-price')) || 0;
            var checked = cb ? (cb.checked || cb.disabled) : true;

            if (checked) {
                total += price;
                el.classList.remove('wsb-bought-together__product--unchecked');
            } else {
                el.classList.add('wsb-bought-together__product--unchecked');
            }
        });

        if (discount > 0) total = total - (total * discount / 100);

        var totalEl = container.querySelector('[data-wsb-bt-total]');
        if (totalEl) {
            var sym = (typeof wsbData !== 'undefined' && wsbData.currSymbol) ? wsbData.currSymbol : '$';
            totalEl.textContent = sym + total.toFixed(2);
        }
    }

    function addAllToCart(container, btn) {
        var ids = [];
        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            if (cb ? (cb.checked || cb.disabled) : true) {
                ids.push(parseInt(el.getAttribute('data-wsb-bt-product-id'), 10));
            }
        });

        if (ids.length === 0) return;

        btn.disabled = true;
        var origText = btn.textContent;
        btn.textContent = btn.getAttribute('data-wsb-bt-adding') || 'Adding...';

        // Add products one by one using WooCommerce's native add-to-cart.
        var added = 0;
        var errors = 0;

        function addNext() {
            if (added + errors >= ids.length) {
                btn.disabled = false;
                if (errors === 0) {
                    btn.textContent = btn.getAttribute('data-wsb-bt-added') || '✓ Added!';
                    btn.disabled = true;
                    btn.style.opacity = '0.7';
                    // Refresh WC cart fragments.
                    if (window.jQuery) {
                        jQuery(document.body).trigger('wc_fragment_refresh');
                    }
                } else {
                    btn.textContent = origText;
                }
                return;
            }

            var pid = ids[added + errors];
            var fd = new FormData();
            fd.append('product_id', pid);
            fd.append('quantity', 1);

            fetch('/?wc-ajax=add_to_cart', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.error) { errors++; } else { added++; }
                addNext();
            })
            .catch(function () {
                errors++;
                addNext();
            });
        }

        addNext();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
