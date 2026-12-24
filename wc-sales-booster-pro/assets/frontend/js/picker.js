/**
 * Visual option picker + quick-choice window (shared by the blocks).
 *
 * .wsb-pick holds the variations; choosing an option updates the price and
 * photo of the card around it and announces the choice with "wsb:pick".
 */
(function () {
    'use strict';

    var WSB = window.WSB = window.WSB || {};

    function data(root) {
        if (!root._wsb) {
            try { root._wsb = JSON.parse(root.getAttribute('data-wsb-pick') || '[]'); } catch (e) { root._wsb = []; }
        }
        return root._wsb;
    }

    function groups(root) { return [].slice.call(root.querySelectorAll('[data-wsb-pick-attr]')); }

    function chosen(root) {
        return groups(root).map(function (g) {
            var on = g.querySelector('.wsb-pick__opt.is-on');
            return on ? on.getAttribute('data-v') : '';
        });
    }

    function fits(v, want, skip) {
        return want.every(function (w, i) { return i === skip || !w || v.a[i] === w; });
    }

    function money(n) { return WSB.formatPrice ? WSB.formatPrice(n) : String(n); }

    function paint(root, silent) {
        var vars = data(root);
        var want = chosen(root);
        groups(root).forEach(function (g, i) {
            var name = g.querySelector('[data-wsb-pick-name]');
            var label = '';
            g.querySelectorAll('.wsb-pick__opt').forEach(function (b) {
                var on = b.classList.contains('is-on');
                if (on) label = b.getAttribute('data-n');
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
                b.classList.toggle('is-off', !vars.some(function (v) { return v.a[i] === b.getAttribute('data-v') && fits(v, want, i); }));
            });
            if (name) name.textContent = label;
        });

        var full = want.every(Boolean);
        var hit = full && vars.filter(function (v) { return fits(v, want, -1); })[0] || null;
        var value = hit ? String(hit.i) : '';
        if (hit) clear(root);

        // Photo: as soon as the colour is known, before the size.
        var scope = root.closest('[data-wsb-pick-scope]') || root.closest('.wsb-quick__body');
        if (scope) {
            var img = scope.querySelector('[data-wsb-pick-img] img');
            var shown = hit || (want.some(Boolean) ? vars.filter(function (v) { return fits(v, want, -1); })[0] : null);
            if (img) {
                if (!img._src) img._src = [img.getAttribute('src'), img.getAttribute('srcset')];
                if (shown && shown.m) { img.removeAttribute('srcset'); img.src = shown.m; }
                else if (img.getAttribute('src') !== img._src[0]) { img.src = img._src[0]; if (img._src[1]) img.setAttribute('srcset', img._src[1]); }
            }
            var price = scope.querySelector('[data-wsb-pick-price]');
            if (price) {
                if (price._html === undefined) price._html = price.innerHTML;
                if (hit) {
                    price.textContent = '';
                    if (hit.r) { var del = document.createElement('del'); del.textContent = money(hit.r); price.appendChild(del); price.appendChild(document.createTextNode(' ')); }
                    var now = document.createElement(hit.r ? 'ins' : 'span');
                    now.textContent = money(hit.p);
                    price.appendChild(now);
                } else {
                    price.innerHTML = price._html;
                }
            }
        }
        if (root.getAttribute('data-value') === value && root._painted) return;
        root._painted = true;
        root.setAttribute('data-value', value);
        root.dispatchEvent(new CustomEvent('wsb:pick', { bubbles: true, detail: { value: value, price: hit ? hit.p : null, regular: hit && hit.r || null, silent: !!silent } }));
    }

    function clear(root) {
        root.classList.remove('is-missing');
        var err = root.querySelector('[data-wsb-pick-error]');
        if (err) err.hidden = true;
    }

    /** Point at what is still to be chosen. */
    WSB.pickMissing = function (root) {
        var first = null;
        groups(root).forEach(function (g) {
            var missing = !g.querySelector('.wsb-pick__opt.is-on');
            g.classList.toggle('is-missing', missing);
            if (missing && !first) first = g;
        });
        root.classList.remove('is-missing');
        void root.offsetWidth; // restart the nudge
        root.classList.add('is-missing');
        var err = root.querySelector('[data-wsb-pick-error]');
        if (err) {
            if (!err._text) err._text = err.textContent;
            err.textContent = err._text + (first ? ': ' + first.getAttribute('aria-label') : '');
            err.hidden = false;
        }
        var b = (first || root).querySelector('.wsb-pick__opt');
        if (b) b.focus();
    };

    /* ── The product form of the page ── */
    function formSelect(attr) {
        return document.querySelector('form.variations_form [name="' + (window.CSS && CSS.escape ? CSS.escape(attr) : attr) + '"]');
    }

    function change(sel, value) {
        if (sel.value === value) return;
        sel.value = value;
        if (window.jQuery) window.jQuery(sel).trigger('change');
        else sel.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function fromForm() {
        document.querySelectorAll('[data-wsb-pick-form]').forEach(function (root) {
            groups(root).forEach(function (g) {
                var sel = formSelect(g.getAttribute('data-wsb-pick-attr'));
                if (!sel) return;
                g.querySelectorAll('.wsb-pick__opt').forEach(function (b) { b.classList.toggle('is-on', !!sel.value && b.getAttribute('data-v') === sel.value); });
            });
            paint(root, true);
        });
    }

    function toForm(root) {
        var gs = groups(root);
        // Free the menus first: WooCommerce drops options that do not combine.
        var want = chosen(root);
        gs.forEach(function (g, i) {
            var sel = formSelect(g.getAttribute('data-wsb-pick-attr'));
            if (sel && sel.value && sel.value !== want[i]) change(sel, '');
        });
        gs.forEach(function (g, i) {
            var sel = formSelect(g.getAttribute('data-wsb-pick-attr'));
            if (sel && want[i]) change(sel, want[i]);
        });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.wsb-pick__opt');
        if (!b) return;
        e.preventDefault();
        var root = b.closest('.wsb-pick');
        var g = b.closest('[data-wsb-pick-attr]');
        var was = b.classList.contains('is-on');
        var off = b.classList.contains('is-off');
        g.classList.remove('is-missing');
        g.querySelectorAll('.wsb-pick__opt').forEach(function (x) { x.classList.toggle('is-on', x === b && !was); });
        // Not combinable with the rest: it starts a new choice.
        if (off && !was) groups(root).forEach(function (other) {
            if (other !== g) other.querySelectorAll('.wsb-pick__opt').forEach(function (x) { x.classList.remove('is-on'); });
        });
        paint(root);
        if (root.hasAttribute('data-wsb-pick-form')) toForm(root);
    });

    /* ── Quick-choice window ── */
    var box = null;
    var last = null;

    function announce(btn) {
        // WooCommerce's own events: the Added-to-Cart popup and mini-carts listen.
        if (window.jQuery) window.jQuery(document.body).trigger('added_to_cart', [{}, '', window.jQuery(btn)]);
        else document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true, cancelable: true }));
    }

    function open(link) {
        var url = (typeof wsbData !== 'undefined' && wsbData.wcAjaxUrl ? wsbData.wcAjaxUrl.replace('%%endpoint%%', 'wsb_quick') : '/?wc-ajax=wsb_quick');
        var id = link.getAttribute('data-wsb-quick');
        var go = function () { if (link.href) window.location.href = link.href; };
        link.setAttribute('aria-busy', 'true');
        fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + 'id=' + encodeURIComponent(id), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                link.removeAttribute('aria-busy');
                if (!res || !res.success) { go(); return; }
                if (!box) {
                    box = document.createElement('dialog');
                    box.className = 'wsb-quick';
                    box.setAttribute('aria-labelledby', 'wsb-quick-title');
                    box.addEventListener('click', function (e) { if (e.target === box || e.target.closest('.wsb-quick__close')) box.close(); });
                    box.addEventListener('close', function () { document.documentElement.style.overflow = ''; if (last) last.focus({ preventScroll: true }); });
                    document.body.appendChild(box);
                }
                last = link;
                box.setAttribute('data-src', link.getAttribute('data-wsb-quick-src') || '');
                box.innerHTML = '<button type="button" class="wsb-quick__close" aria-label="' + ((typeof wsbData !== 'undefined' && wsbData.close) || 'Close') + '"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button><div class="wsb-quick__body">' + res.html + '</div>';
                box.querySelectorAll('.wsb-pick').forEach(function (r) { paint(r, true); });
                document.documentElement.style.overflow = 'hidden';
                box.showModal();
            })
            .catch(function () { link.removeAttribute('aria-busy'); go(); });
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-wsb-quick], [data-wsb-quick-add]');
        if (!t) return;
        if (t.hasAttribute('data-wsb-quick')) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement || !window.fetch) return;
            e.preventDefault();
            if (t.getAttribute('aria-busy') !== 'true') open(t);
            return;
        }
        var root = box.querySelector('.wsb-pick');
        var id = root ? root.getAttribute('data-value') : t.getAttribute('data-wsb-quick-add');
        if (!id) { WSB.pickMissing(root); return; }
        if (t.getAttribute('aria-busy') === 'true') return;
        t.setAttribute('aria-busy', 'true');
        var note = box.querySelector('[data-wsb-quick-note]');
        note.hidden = true;
        WSB.addToCart(id, 1, box.getAttribute('data-src')).then(function (ok) {
            t.removeAttribute('aria-busy');
            if (!ok) { note.textContent = t.getAttribute('data-error'); note.hidden = false; return; }
            var label = t.textContent;
            t.textContent = t.getAttribute('data-added');
            t.setAttribute('data-product_id', id);
            setTimeout(function () { t.textContent = label; box.close(); announce(t); }, 450);
        });
    });

    /** Pickers added to the page later (load more, refreshed cart). */
    WSB.initPickers = function (within) {
        (within || document).querySelectorAll('.wsb-pick').forEach(function (r) { if (!r._painted) paint(r, true); });
    };

    function init() {
        WSB.initPickers();
        if (document.querySelector('[data-wsb-pick-form]')) {
            fromForm();
            if (window.jQuery) window.jQuery(document.body).on('woocommerce_update_variation_values found_variation reset_data change', 'form.variations_form', function () { setTimeout(fromForm, 0); });
            else document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('form.variations_form')) fromForm(); });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
