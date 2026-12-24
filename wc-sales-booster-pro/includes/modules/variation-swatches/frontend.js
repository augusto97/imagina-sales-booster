/**
 * Variation Swatches — Frontend JS
 *
 * A swatch selects the option in WooCommerce's own (visually hidden) menu;
 * WooCommerce's script does everything else. The swatches then mirror the
 * menu: what is chosen and what is no longer available.
 */
(function () {
    'use strict';

    function selectOf(group) {
        var native = group.previousElementSibling;
        return native && native.classList.contains('wsb-sw-native') ? native.querySelector('select') : null;
    }

    /* "Colour: Blue", next to the name of the attribute. */
    function name(group, text) {
        if (!group.hasAttribute('data-wsb-sw-named')) return;
        if (!group._name) {
            var row = group.closest('tr');
            var label = row ? row.querySelector('label') : (group.previousElementSibling && group.previousElementSibling.querySelector('label'));
            if (!label) return;
            group._name = document.createElement('span');
            group._name.className = 'wsb-sw__name';
            group._name.setAttribute('aria-hidden', 'true');
            label.insertAdjacentElement('afterend', group._name);
        }
        group._name.textContent = text;
    }

    function sync(group) {
        var sel = selectOf(group);
        if (!sel) { // admin preview
            var on = group.querySelector('.wsb-sw__opt--on');
            if (on) name(group, on.getAttribute('data-n'));
            return;
        }
        var free = {};
        [].forEach.call(sel.options, function (o) { if (o.value && !o.disabled) free[o.value] = o.text; });
        name(group, sel.value ? (free[sel.value] || '') : '');
        group.querySelectorAll('[data-wsb-sw]').forEach(function (b) {
            var v = b.getAttribute('data-wsb-sw');
            var on = sel.value === v;
            var off = !(v in free);
            b.classList.toggle('wsb-sw__opt--on', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            // Not combinable with the rest of the choice: still clickable, it
            // starts a new choice (as "Clear" would).
            b.classList.toggle('wsb-sw__opt--off', off);
        });
    }

    function change(sel, value) {
        sel.value = value;
        if (window.jQuery) window.jQuery(sel).trigger('change');
        else sel.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function init() {
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-wsb-sw]');
            if (!b) return;
            var group = b.closest('.wsb-sw');
            var sel = selectOf(group);
            if (!sel) {
                // Admin preview: no form behind.
                group.querySelectorAll('[data-wsb-sw]').forEach(function (x) { x.classList.toggle('wsb-sw__opt--on', x === b); });
                name(group, b.getAttribute('data-n'));
                return;
            }
            var v = b.getAttribute('data-wsb-sw');
            if (sel.value === v) { change(sel, ''); return; }
            var form = sel.closest('form');
            if (b.classList.contains('wsb-sw__opt--off') && form) {
                form.querySelectorAll('.wsb-sw-native select').forEach(function (other) { if (other !== sel) other.value = ''; });
                change(sel, ''); // WooCommerce puts back the options it had taken out
            }
            change(sel, v);
        });

        function all() { document.querySelectorAll('.wsb-sw').forEach(sync); }
        if (window.jQuery) {
            window.jQuery(document.body).on('woocommerce_update_variation_values reset_data wc_variation_form change', 'form.variations_form', function () { setTimeout(all, 0); });
        }
        // The label "Size" points to the hidden menu: move on to the buttons.
        document.addEventListener('focusin', function (e) {
            var native = e.target.closest && e.target.closest('.wsb-sw-native');
            var group = native && native.nextElementSibling;
            var first = group && group.querySelector('.wsb-sw__opt--on, .wsb-sw__opt');
            if (first) first.focus();
        });
        document.querySelectorAll('.wsb-sw-native select').forEach(function (s) { s.tabIndex = -1; });
        all();
        window.addEventListener('pageshow', function () { setTimeout(all, 50); });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
