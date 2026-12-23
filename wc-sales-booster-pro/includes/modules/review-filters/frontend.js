/**
 * Review Filters — Frontend JS
 *
 * With a filter on, the theme's review list is hidden and the matching
 * reviews (rendered by the server with the theme's own template) are shown
 * instead; clearing the filters brings the original list back.
 */
(function () {
    'use strict';

    // The theme's own list and pagination, classic or made of blocks.
    var NATIVE = '#reviews .commentlist, #reviews .woocommerce-pagination, .wp-block-woocommerce-product-reviews .wp-block-woocommerce-product-review-template, .wp-block-woocommerce-product-reviews .wp-block-woocommerce-product-reviews-pagination';

    function init(root) {
        var state = { rating: '', verified: '', q: '', sort: '', paged: 1 };
        var results = root.querySelector('[data-wsb-rf-results]');
        var list = root.querySelector('[data-wsb-rf-list]');
        var more = root.querySelector('[data-wsb-rf-more]');
        var status = root.querySelector('[data-wsb-rf-status]');
        var clear = root.querySelector('[data-wsb-rf-clear]');
        var search = root.querySelector('[data-wsb-rf-search]');
        var sort = root.querySelector('[data-wsb-rf-sort]');
        var ticket = 0;
        var timer;

        function native(hide) {
            document.querySelectorAll(NATIVE).forEach(function (el) {
                if (!root.contains(el)) el.classList.toggle('wsb-rf-hidden', hide);
            });
        }

        function mark() {
            root.querySelectorAll('[data-wsb-rf-rating]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-wsb-rf-rating') === state.rating)); });
            root.querySelectorAll('[data-wsb-rf-topic]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-wsb-rf-topic') === state.q)); });
            var v = root.querySelector('[data-wsb-rf-verified]');
            if (v) v.setAttribute('aria-pressed', String(!!state.verified));
        }

        function load(append) {
            mark();
            var on = state.rating || state.verified || state.q || state.sort;
            clear.hidden = !on;
            var mine = ++ticket;
            if (!on) {
                results.hidden = true;
                status.textContent = '';
                native(false);
                return;
            }
            state.paged = append ? state.paged + 1 : 1;
            var url = new URL(root.getAttribute('data-wsb-rf-url'), window.location.href);
            url.searchParams.set('product_id', root.getAttribute('data-wsb-product'));
            Object.keys(state).forEach(function (k) { if (state[k]) url.searchParams.set(k, state[k]); });
            results.setAttribute('aria-busy', 'true');
            fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
                if (mine !== ticket) return; // a newer filter was chosen meanwhile
                if (!res || !res.success) throw new Error('reviews');
                // Server-rendered with WooCommerce's review template.
                if (append) list.insertAdjacentHTML('beforeend', res.data.html);
                else list.innerHTML = res.data.html;
                more.hidden = !res.data.more;
                status.textContent = res.data.text;
                results.hidden = false;
                native(true);
            }).catch(function () {
                if (mine !== ticket) return;
                results.hidden = true;
                status.textContent = '';
                native(false);
            }).then(function () { if (mine === ticket) results.removeAttribute('aria-busy'); });
        }

        root.addEventListener('click', function (e) {
            var b = e.target.closest('button');
            if (!b) return;
            if (b === more) return load(true);
            if (b === clear) {
                state = { rating: '', verified: '', q: '', sort: '', paged: 1 };
                if (search) search.value = '';
                if (sort) sort.value = '';
                load();
                (root.querySelector('.wsb-rf__bar:not([disabled]), .wsb-rf__chip') || root).focus();
                return;
            }
            if (b.hasAttribute('data-wsb-rf-rating')) {
                var r = b.getAttribute('data-wsb-rf-rating');
                state.rating = state.rating === r ? '' : r;
            } else if (b.hasAttribute('data-wsb-rf-verified')) {
                state.verified = state.verified ? '' : '1';
            } else if (b.hasAttribute('data-wsb-rf-topic')) {
                var t = b.getAttribute('data-wsb-rf-topic');
                state.q = state.q === t ? '' : t;
                if (search) search.value = state.q;
            }
            load();
        });
        if (search) search.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                var q = search.value.trim();
                q = q.length > 1 ? q : '';
                if (q !== state.q) { state.q = q; load(); }
            }, 400);
        });
        if (sort) sort.addEventListener('change', function () { state.sort = sort.value; load(); });
    }

    function start() { document.querySelectorAll('[data-wsb-module="review_filters"]').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
