/**
 * Bought Together — Frontend JS
 */
(function () {
    'use strict';

    function init() {
        // Checkbox toggle → recalculate total.
        document.addEventListener('change', function (e) {
            var cb = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest('[data-wsb-bt-check]');
            if (!cb) return;
            var container = cb.closest('[data-wsb-module="bought_together"]');
            if (container) recalculate(container);
        });

        // Add to cart button.
        document.addEventListener('click', function (e) {
            var btn = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest('[data-wsb-bt-add]');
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
            totalEl.textContent = (window.WSB && WSB.formatPrice) ? WSB.formatPrice(total) : total.toFixed(2);
        }
    }

    function addAllToCart(container, btn) {
        var ids = [];
        var needsOptions = false;

        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            if (!(cb ? (cb.checked || cb.disabled) : true)) return;

            var id = parseInt(el.getAttribute('data-wsb-bt-product-id'), 10);

            // A variable current product is added as the variation chosen in
            // the product form; without a choice, send the shopper there.
            if (el.getAttribute('data-wsb-bt-variable') === '1') {
                var vInput = document.querySelector('form.variations_form input[name="variation_id"]');
                var vid = vInput ? parseInt(vInput.value, 10) : 0;
                if (!vid) { needsOptions = true; return; }
                id = vid;
            }
            ids.push(id);
        });

        if (needsOptions) {
            var form = document.querySelector('form.variations_form');
            if (form) {
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                var sel = form.querySelector('select');
                if (sel) sel.focus({ preventScroll: true });
            }
            var note = container.querySelector('[data-wsb-bt-note]');
            if (note) note.hidden = false;
            return;
        }

        if (ids.length === 0) return;

        btn.disabled = true;
        var origText = btn.textContent;
        btn.textContent = btn.getAttribute('data-wsb-bt-adding') || 'Adding...';

        // Add products one by one using WooCommerce's native AJAX add-to-cart.
        var added = 0;
        var errors = 0;

        function addNext() {
            if (added + errors >= ids.length) {
                if (added > 0) {
                    btn.textContent = btn.getAttribute('data-wsb-bt-added') || '✓ Added!';
                    btn.disabled = true;
                    btn.style.opacity = '0.7';
                } else {
                    btn.disabled = false;
                    btn.textContent = origText;
                }
                return;
            }

            WSB.addToCart(ids[added + errors], 1).then(function (ok) {
                if (ok) { added++; } else { errors++; }
                addNext();
            });
        }

        addNext();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
