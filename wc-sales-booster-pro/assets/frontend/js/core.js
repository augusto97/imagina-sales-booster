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
     * Format a number as currency (basic).
     *
     * @param {number} amount Amount.
     * @returns {string}
     */
    WSB.formatPrice = function (amount) {
        if (typeof wsbData !== 'undefined' && wsbData.currSymbol) {
            return wsbData.currSymbol + parseFloat(amount).toFixed(2);
        }
        return '$' + parseFloat(amount).toFixed(2);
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

})();
