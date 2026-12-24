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
            var cb = closestEl(e.target, '[data-wsb-bt-check]');
            if (!cb) return;
            var container = cb.closest('[data-wsb-module="bought_together"]');
            if (container) recalculate(container);
        });

        document.addEventListener('wsb:pick', function (e) {
            var container = closestEl(e.target, '[data-wsb-module="bought_together"]');
            if (!container) return;
            var note = container.querySelector('[data-wsb-bt-note]');
            if (note && !e.detail.silent) note.hidden = true;
            recalculate(container);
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
            recalculate(c);
        });

        followVariations();
    }

    function money(n) {
        return (window.WSB && WSB.formatPrice) ? WSB.formatPrice(n) : n.toFixed(2);
    }

    function pickedOf(el) {
        var pick = el.querySelector('.wsb-pick');
        var id = pick && pick.getAttribute('data-value');
        if (!id) return null;
        try {
            return JSON.parse(pick.getAttribute('data-wsb-pick')).filter(function (v) { return String(v.i) === id; })[0] || null;
        } catch (e) { return null; }
    }

    function recalculate(container) {
        var discount = parseFloat(container.getAttribute('data-wsb-bt-discount')) || 0;
        var total = 0;
        var count = 0;

        container.querySelectorAll('[data-wsb-bt-product-id]').forEach(function (el) {
            var cb = el.querySelector('[data-wsb-bt-check]');
            var price = parseFloat(el.getAttribute('data-wsb-bt-price')) || 0;
            // Variable product: the price of the option picked.
            var picked = pickedOf(el);
            if (picked) price = picked.p;
            var checked = cb ? cb.checked : true;
            el.classList.toggle('wsb-bt__item--off', !checked);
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
        var saveEl = container.querySelector('[data-wsb-bt-save]');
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
                var priceEl = card.querySelector('.wsb-pick') ? null : card.querySelector('.wsb-bt__price');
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

    function formVariation() {
        var input = document.querySelector('form.variations_form input[name="variation_id"]');
        return input ? parseInt(input.value, 10) || 0 : 0;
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
            if (cb && !cb.checked) return;
            var id = el.getAttribute('data-wsb-bt-product-id');
            if (id === mainId) {
                mainVariable = el.getAttribute('data-wsb-bt-variable') === '1';
                return;
            }
            ids.push(id);
            var pick = el.querySelector('.wsb-pick');
            if (pick) {
                if (pick.getAttribute('data-value')) options[id] = pick.getAttribute('data-value');
                else if (!missing) missing = pick;
            }
        });

        // The current product first: it is the one the shopper is looking at.
        var mainPick = container.querySelector('[data-wsb-pick-form]');
        if (mainVariable && mainPick && !formVariation()) missing = mainPick;
        if (missing) {
            WSB.pickMissing(missing);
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
            var vid = formVariation();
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

                btn.textContent = btn.getAttribute('data-wsb-bt-added') || 'Added';
                setTimeout(function () { btn.disabled = false; btn.textContent = origText; }, 2500);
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
