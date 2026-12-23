/**
 * Bought Together — Frontend JS
 *
 * - Checkboxes recalculate the total (and the bundle discount).
 * - A variable current product follows the variation chosen in the page's
 *   form (price in the total; it is added as that variation).
 * - "Add all" sends the whole bundle in one request; the server checks the
 *   items are this product's suggestions and applies the advertised
 *   discount in the cart.
 */
(function () {
    'use strict';

    function closestEl(target, sel) {
        var el = target && target.nodeType === 1 ? target : (target && target.parentElement);
        return el ? el.closest(sel) : null;
    }

    function init() {
        document.addEventListener('change', function (e) {
            var cb = closestEl(e.target, '[data-wsb-bt-check], [data-wsb-bt-option]');
            if (!cb) return;
            if (cb.hasAttribute('data-wsb-bt-option')) cb.removeAttribute('aria-invalid');
            var container = cb.closest('[data-wsb-module="bought_together"]');
            if (container) recalculate(container);
        });

        document.addEventListener('click', function (e) {
            var btn = closestEl(e.target, '[data-wsb-bt-add]');
            if (!btn) return;
            e.preventDefault();
            var container = btn.closest('[data-wsb-module="bought_together"]');
            if (container) addBundle(container, btn);
        });

        // The browser may restore earlier choices when coming back.
        document.querySelectorAll('[data-wsb-module="bought_together"]').forEach(function (c) {
            if (c.querySelector('[data-wsb-bt-option]')) recalculate(c);
        });

        followVariations();
    }

    function money(n) {
        return (window.WSB && WSB.formatPrice) ? WSB.formatPrice(n) : n.toFixed(2);
    }

    function recalculate(container) {
        var discount = parseFloat(container.getAttribute('data-wsb-bt-discount')) || 0;
        var total = 0;
        var count = 0;

        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            var price = parseFloat(el.getAttribute('data-wsb-bt-price')) || 0;
            // Variable suggestion: the price of the option picked.
            var opt = el.querySelector('[data-wsb-bt-option]');
            var picked = opt && opt.options[opt.selectedIndex];
            if (picked && picked.value) price = parseFloat(picked.getAttribute('data-price')) || price;
            if (opt) opt.disabled = !!cb && !cb.checked;
            var checked = cb ? (cb.checked || cb.disabled) : true;
            el.classList.toggle('wsb-bt__card--unchecked', !checked);
            if (checked) { total += price; count++; }
        });

        // The discount is for the bundle: the current product plus at least one more.
        var final = discount > 0 && count > 1 ? total - (total * discount / 100) : total;

        var totalEl = container.querySelector('[data-wsb-bt-total]');
        if (totalEl) totalEl.textContent = money(final);
        var regEl = container.querySelector('[data-wsb-bt-regular]');
        if (regEl) {
            regEl.textContent = money(total);
            regEl.hidden = final === total;
        }
        var saveEl = container.querySelector('.wsb-bt__save');
        if (saveEl) saveEl.hidden = final === total;
    }

    /* A variable current product follows the page's variation form. */
    function followVariations() {
        var form = document.querySelector('form.variations_form');
        if (!form || !window.jQuery) return;
        var $form = window.jQuery(form);

        function mainCards() {
            return document.querySelectorAll('[data-wsb-module="bought_together"] [data-wsb-bt-variable="1"]');
        }
        mainCards().forEach(function (card) {
            card.setAttribute('data-wsb-bt-base-price', card.getAttribute('data-wsb-bt-price'));
        });

        $form.on('found_variation', function (e, v) {
            mainCards().forEach(function (card) {
                if (v.display_price !== undefined) card.setAttribute('data-wsb-bt-price', v.display_price);
                var priceEl = card.querySelector('.wsb-bt__price');
                if (priceEl && v.price_html) priceEl.innerHTML = v.price_html;
                var c = card.closest('[data-wsb-module="bought_together"]');
                var note = c && c.querySelector('[data-wsb-bt-note]');
                if (note) note.hidden = true;
                if (c) recalculate(c);
            });
        });
        $form.on('reset_data', function () {
            mainCards().forEach(function (card) {
                card.setAttribute('data-wsb-bt-price', card.getAttribute('data-wsb-bt-base-price'));
                var c = card.closest('[data-wsb-module="bought_together"]');
                if (c) recalculate(c);
            });
        });
    }

    function showNote(container, text) {
        var note = container.querySelector('[data-wsb-bt-note]');
        if (!note) return;
        if (text) note.textContent = text;
        note.hidden = false;
    }

    function addBundle(container, btn) {
        if (btn.disabled) return;

        var mainId = btn.getAttribute('data-wsb-bt-main');
        var ids = [];
        var mainVariable = false;
        var options = {};
        var missing = null;

        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            if (!(cb ? (cb.checked || cb.disabled) : true)) return;
            var id = el.getAttribute('data-wsb-bt-product-id');
            if (id === mainId) {
                mainVariable = el.getAttribute('data-wsb-bt-variable') === '1';
                return;
            }
            ids.push(id);
            var opt = el.querySelector('[data-wsb-bt-option]');
            if (opt) {
                if (opt.value) options[id] = opt.value;
                else if (!missing) missing = opt;
            }
        });

        if (missing) {
            missing.setAttribute('aria-invalid', 'true');
            missing.focus();
            showNote(container);
            return;
        }

        var fd = new FormData();
        fd.append('main', mainId);
        fd.append('nonce', btn.getAttribute('data-wsb-bt-nonce') || '');
        ids.forEach(function (id) { 
            fd.append('ids[]', id);
            if (options[id]) fd.append('options[' + id + ']', options[id]);
        });

        // A variable current product is added as the variation chosen in the
        // product form; without a choice, send the shopper there.
        if (mainVariable) {
            var form = document.querySelector('form.variations_form');
            var vInput = form && form.querySelector('input[name="variation_id"]');
            var vid = vInput ? parseInt(vInput.value, 10) : 0;
            if (!vid) {
                if (form) {
                    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    var sel = form.querySelector('.variations select');
                    if (sel) setTimeout(function () { sel.focus({ preventScroll: true }); }, 400);
                }
                showNote(container);
                return;
            }
            fd.append('variation_id', vid);
            form.querySelectorAll('[name^="attribute_"]').forEach(function (f) {
                fd.append('variation[' + f.name + ']', f.value);
            });
        }

        btn.disabled = true;
        var origText = btn.textContent;

        // WooCommerce's convention: announce first (the block Mini-Cart loads on it).
        if (window.jQuery) window.jQuery(document.body).trigger('adding_to_cart', [window.jQuery(btn), {}]);
        else document.body.dispatchEvent(new CustomEvent('wc-blocks_adding_to_cart', { bubbles: true, cancelable: true }));
        btn.textContent = btn.getAttribute('data-wsb-bt-adding') || 'Adding...';

        var endpoint = btn.getAttribute('data-wsb-bt-endpoint')
            || ((typeof wsbData !== 'undefined' && wsbData.wcAjaxUrl) ? wsbData.wcAjaxUrl.replace('%%endpoint%%', 'wsb_bt_add') : '/?wc-ajax=wsb_bt_add');

        fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success) {
                    btn.disabled = false;
                    btn.textContent = origText;
                    showNote(container, (res && res.messages && res.messages.join(' ')) || '');
                    return;
                }

                btn.textContent = btn.getAttribute('data-wsb-bt-added') || '✓ Added!';
                btn.style.opacity = '0.7';
                if (res.partial) showNote(container, (res.messages || []).join(' '));

                // The Added-to-Cart popup shows exactly what was added…
                document.dispatchEvent(new CustomEvent('wsb:items-added', { detail: { items: res.items || [], summary: res } }));
                // …and WooCommerce's own events refresh mini-carts (classic
                // through fragments, the block Mini-Cart via its relay).
                if (window.jQuery) {
                    window.jQuery(document.body).trigger('added_to_cart', [res.fragments || {}, res.cart_hash || '', window.jQuery(btn)]);
                } else {
                    document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true, cancelable: true }));
                }
                document.dispatchEvent(new CustomEvent('wsb:cart-updated'));
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = origText;
            });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
