/**
 * WSB Frontend Core — shared utilities for all modules.
 *
 * @package WSB
 */
(function () {
    'use strict';

    window.WSB = window.WSB || {};

    /**
     * Fetch dynamic data for modules via the consolidated AJAX endpoint.
     *
     * @param {number}   productId Product ID.
     * @param {string[]} modules   Module IDs to fetch.
     * @returns {Promise<Object>}
     */
    WSB.fetchData = function (productId, modules) {
        var data = new FormData();
        data.append('action', 'wsb_dynamic_data');
        data.append('nonce', wsbData.nonce);
        data.append('product_id', productId);
        modules.forEach(function (m) {
            data.append('modules[]', m);
        });

        return fetch(wsbData.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: data,
        })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (r.success) return r.data;
                throw new Error(r.data && r.data.message ? r.data.message : 'Request failed');
            });
    };

    /**
     * Set a cookie.
     *
     * @param {string} name  Cookie name.
     * @param {string} value Cookie value.
     * @param {number} hours Hours until expiry.
     */
    WSB.setCookie = function (name, value, hours) {
        var d = new Date();
        d.setTime(d.getTime() + hours * 3600000);
        document.cookie = name + '=' + encodeURIComponent(value) +
            ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    };

    /**
     * Get a cookie value.
     *
     * @param {string} name Cookie name.
     * @returns {string|null}
     */
    WSB.getCookie = function (name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    };

    /**
     * Format a number with the store's WooCommerce currency settings
     * (symbol position, separators, number of decimals — 0 for COP/CLP…).
     *
     * @param {number} amount Amount.
     * @param {object} [args] Currency args; defaults to wsbData.currency.
     * @returns {string}
     */
    WSB.formatPrice = function (amount, args) {
        var c = args || (typeof wsbData !== 'undefined' && wsbData.currency) || {};
        var decimals = (c.decimals !== undefined && c.decimals !== null && c.decimals !== '') ? parseInt(c.decimals, 10) : 2;
        var fixed = Math.abs(parseFloat(amount) || 0).toFixed(decimals);
        var parts = fixed.split('.');
        var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousand_sep !== undefined ? c.thousand_sep : ',');
        var num = intPart + (parts.length > 1 ? (c.decimal_sep !== undefined ? c.decimal_sep : '.') + parts[1] : '');
        var format = c.price_format || '%1$s%2$s';
        return (amount < 0 ? '-' : '') + format.replace('%1$s', c.symbol !== undefined ? c.symbol : '$').replace('%2$s', num);
    };

    /**
     * Add a product to the cart through WooCommerce's AJAX endpoint.
     * Resolves true only when WooCommerce actually accepted it, and refreshes
     * the cart fragments (mini-cart widgets) on success.
     *
     * @param {number|string} productId Product or variation ID.
     * @param {number}        [qty=1]   Quantity.
     * @param {string}        [source]  Module whose button this is (sales attribution).
     * @returns {Promise<boolean>}
     */
    WSB.addToCart = function (productId, qty, source) {
        var url = (typeof wsbData !== 'undefined' && wsbData.wcAjaxUrl)
            ? wsbData.wcAjaxUrl.replace('%%endpoint%%', 'add_to_cart')
            : '/?wc-ajax=add_to_cart';
        var fd = new FormData();
        fd.append('product_id', productId);
        fd.append('quantity', qty || 1);
        if (source) fd.append('wsb_src', source);
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var ok = !!data && !data.error;
                if (ok) {
                    if (window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh');
                    document.dispatchEvent(new CustomEvent('wsb:cart-updated'));
                }
                return ok;
            })
            .catch(function () { return false; });
    };

    /**
     * Initialize a module when it enters the viewport (lazy init).
     *
     * @param {string}   selector CSS selector for module root element.
     * @param {Function} callback Initialization function.
     */
    WSB.onVisible = function (selector, callback) {
        var elements = document.querySelectorAll(selector);
        if (!elements.length) return;

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        observer.unobserve(entry.target);
                        callback(entry.target);
                    }
                });
            }, { rootMargin: '100px' });

            elements.forEach(function (el) { observer.observe(el); });
        } else {
            // Fallback: init immediately.
            elements.forEach(callback);
        }
    };

    /**
     * Debounce a function.
     *
     * @param {Function} fn    Function to debounce.
     * @param {number}   delay Delay in ms.
     * @returns {Function}
     */
    WSB.debounce = function (fn, delay) {
        var timer;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
        };
    };

    /**
     * Emit a custom event.
     *
     * @param {string} name   Event name.
     * @param {Object} detail Event detail data.
     */
    WSB.emit = function (name, detail) {
        document.dispatchEvent(new CustomEvent('wsb:' + name, { detail: detail }));
    };

    /**
     * Listen for a custom event.
     *
     * @param {string}   name     Event name.
     * @param {Function} callback Handler.
     */
    WSB.on = function (name, callback) {
        document.addEventListener('wsb:' + name, function (e) {
            callback(e.detail);
        });
    };

    /* ── Floating blocks ─────────────────────────────────────
       The chat, the floating cart and the purchase notices make room for
       each other. (With html:has() in CSS the browser would restyle the
       whole page at every change.) */
    function dockFloats() {
        var chat = document.querySelector('.wsb-cb--floating');
        var cart = document.querySelector('.wsb-atc-float');
        var toast = document.querySelector('.wsb-recent-purchases');
        if (!!chat + !!cart + !!toast < 2) return;

        function is(el, name) { return !!el && el.classList.contains(name); }
        function dock() {
            var side = is(chat, 'wsb-cb--left') ? 'left' : 'right';
            var cartOn = cart && !is(cart, 'wsb-atc-float--hidden');
            var over = is(toast, 'wsb-recent-purchases--bottom-' + side) && is(toast, 'wsb-recent-purchases--visible');
            if (chat) {
                chat.classList.toggle('wsb-cb--over-toast', over);
                chat.classList.toggle('wsb-cb--over-cart', !over && !!cartOn && is(cart, 'wsb-atc-float--bottom-' + side));
            }
            if (toast) toast.classList.toggle('wsb-recent-purchases--narrow', !!chat || (!!cartOn && is(cart, 'wsb-atc-float--bottom-right')));
        }
        var watcher = new MutationObserver(dock);
        [cart, toast].forEach(function (el) { if (el) watcher.observe(el, { attributes: true, attributeFilter: ['class'] }); });
        dock();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', dockFloats);
    else dockFloats();

    /* ── Analytics ───────────────────────────────────────────
       Impressions and clicks are reported from the browser in one beacon,
       so the server never writes during page render and pages served from
       a full-page cache are still counted. */
    (function () {
        if (typeof wsbData === 'undefined' || !wsbData.track || !wsbData.ajaxUrl) return;

        var pageProduct = parseInt(wsbData.productId, 10) || 0;
        var clicked = {};

        function productOf(el) {
            var holder = el.closest('[data-wsb-product]');
            return holder ? (parseInt(holder.getAttribute('data-wsb-product'), 10) || pageProduct) : pageProduct;
        }

        function send(events) {
            if (!events.length) return;
            var fd = new FormData();
            fd.append('action', 'wsb_track');
            fd.append('nonce', wsbData.nonce || '');
            fd.append('events', JSON.stringify(events));
            if (navigator.sendBeacon && navigator.sendBeacon(wsbData.ajaxUrl, fd)) return;
            fetch(wsbData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
        }

        // Remember which modules this product page showed, for conversion
        // attribution at checkout. Cookie: "pid:i.i.i|pid:i.i" (last 5 products).
        function rememberSeen(ids) {
            if (!pageProduct || !wsbData.modules) return;
            var idx = [];
            ids.forEach(function (id) {
                var i = wsbData.modules.indexOf(id);
                if (i > -1 && idx.indexOf(i) === -1) idx.push(i);
            });
            if (!idx.length) return;
            var current = (WSB.getCookie && WSB.getCookie('wsb_seen')) || '';
            var list = current.split('|').filter(function (c) { return c && c.split(':')[0] !== String(pageProduct); });
            list.unshift(pageProduct + ':' + idx.join('.'));
            document.cookie = 'wsb_seen=' + encodeURIComponent(list.slice(0, 5).join('|')) + ';path=/;max-age=' + (30 * 86400) + ';SameSite=Lax';
        }

        /* An impression is a block the shopper actually had on screen: half of
           it (or half the screen, for tall blocks), not faded out or hidden.
           They are sent together when the page is left, in one request. */
        var seen = {};
        var queue = [];
        var ids = [];
        var onScreen = [];
        var recheck = null;

        function painted(el) {
            return !el.checkVisibility || el.checkVisibility({ opacityProperty: true, visibilityProperty: true, checkOpacity: true, checkVisibilityCSS: true });
        }

        function count(el) {
            var m = el.getAttribute('data-wsb-module');
            var p = productOf(el);
            var key = m + ':' + p;
            if (!seen[key]) {
                seen[key] = true;
                queue.push({ m: m, p: p, t: 'impression' });
                if (p === pageProduct) {
                    ids.push(m);
                    rememberSeen(ids);
                }
            }
        }

        function flush() {
            while (queue.length) send(queue.splice(0, 40));
        }

        /* A/B tests: count this visitor once in each test whose module is on
           the page (shown or hidden), and remember it for the order. */
        function joinTests() {
            var tests = window.wsbAB;
            if (!tests || !wsbData.modules) return;
            var mine = ((WSB.getCookie && WSB.getCookie('wsb_ab')) || '').split('|').filter(function (c) {
                var p = c.split('.');
                var t = tests[wsbData.modules[p[0]]];
                return t && t.s === p[1];
            });
            var events = [];
            Object.keys(tests).forEach(function (m) {
                var tag = wsbData.modules.indexOf(m) + '.' + tests[m].s + '.' + tests[m].h;
                if (mine.indexOf(tag) > -1 || !document.querySelector('[data-wsb-module="' + m + '"]')) return;
                mine.push(tag);
                events.push({ m: m, t: 'visit', v: tests[m].s, h: tests[m].h });
            });
            if (!events.length) return;
            document.cookie = 'wsb_ab=' + encodeURIComponent(mine.join('|')) + ';path=/;max-age=' + (90 * 86400) + ';SameSite=Lax';
            send(events);
        }

        function watch() {
            joinTests();
            var els = document.querySelectorAll('[data-wsb-module]');
            if (!('IntersectionObserver' in window)) {
                els.forEach(count);
                flush();
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    var i = onScreen.indexOf(en.target);
                    var enough = en.isIntersecting && (en.intersectionRatio >= 0.5 || en.intersectionRect.height >= window.innerHeight / 2);
                    if (!enough) {
                        if (i > -1) onScreen.splice(i, 1);
                    } else if (painted(en.target)) {
                        io.unobserve(en.target);
                        count(en.target);
                    } else if (i < 0) {
                        onScreen.push(en.target);
                    }
                });
                // In place but invisible (a closed popup): look again until it opens.
                if (onScreen.length && !recheck) {
                    recheck = setInterval(function () {
                        onScreen = onScreen.filter(function (el) {
                            if (!painted(el)) return true;
                            io.unobserve(el);
                            count(el);
                            return false;
                        });
                        if (!onScreen.length) { clearInterval(recheck); recheck = null; }
                    }, 1000);
                }
            }, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.75, 1] });
            els.forEach(function (el) { io.observe(el); });

            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'hidden') flush();
            });
            window.addEventListener('pagehide', flush);
        }

        // Clicks on anything interactive inside a module (once per module per page).
        document.addEventListener('click', function (e) {
            var t = e.target && e.target.nodeType === 1 ? e.target : (e.target && e.target.parentElement);
            if (!t) return;
            var root = t.closest('[data-wsb-module]');
            if (!root || !t.closest('a, button, input, label, summary, [role="button"]')) return;
            var m = root.getAttribute('data-wsb-module');
            var p = productOf(root);
            if (clicked[m + ':' + p]) return;
            clicked[m + ':' + p] = true;
            send([{ m: m, p: p, t: 'click' }]);
        }, true);

        // After load and idle, so tracking never competes with rendering.
        function schedule() {
            if ('requestIdleCallback' in window) requestIdleCallback(watch, { timeout: 3000 });
            else setTimeout(watch, 1500);
        }
        if (document.readyState === 'complete') schedule();
        else window.addEventListener('load', schedule);
    })();

})();
