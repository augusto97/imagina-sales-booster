/**
 * Visitors Counter — Frontend JS
 */
(function () {
    'use strict';

    function init() {
        var el = document.querySelector('[data-wsb-module="visitors_counter"]');
        if (!el) return;

        // Show with fade-in.
        el.classList.add('wsb-visitors-counter--visible');

        // Setup AJAX polling for count updates.
        var config;
        try { config = JSON.parse(el.getAttribute('data-wsb-config') || '{}'); }
        catch (e) { config = {}; }

        var interval = config.updateInterval || 60000;
        var productId = config.productId || el.getAttribute('data-wsb-product') || 0;
        var message = config.message || '{count} people are viewing this right now';
        var format = config.displayFormat || 'exact';

        function formatCount(count) {
            // Must match WSB_Module_Visitors_Counter::format_count().
            if (format === 'rounded') {
                if (count >= 100) return String(Math.floor(count / 10) * 10) + '+';
                if (count >= 10) return String(Math.floor(count / 5) * 5) + '+';
                return String(count);
            }
            if (format === 'range') {
                var low = Math.floor(count / 5) * 5;
                return Math.max(1, low) + '-' + (low + 5);
            }
            return String(count);
        }

        var minCount = config.minCount || 1;

        function updateText(count) {
            // Fewer real viewers than the minimum: hide rather than inflate.
            el.hidden = count < minCount;
            if (el.hidden) return;
            var textEl = el.querySelector('[data-wsb-vc-text]');
            if (!textEl) return;
            var msg = message.replace('{count}', formatCount(count));
            if (textEl.textContent === msg) return;
            textEl.classList.add('wsb-visitors-counter__text--fading');
            setTimeout(function () {
                textEl.textContent = msg;
                textEl.classList.remove('wsb-visitors-counter__text--fading');
            }, 300);
        }

        // Heartbeat: registers this visitor right away, then keeps the count
        // live. Also corrects a count frozen by a full-page cache.
        if (productId && typeof wsbData !== 'undefined' && wsbData.ajaxUrl) {
            var ping = function () {
                if (document.hidden) return; // background tabs don't count as viewing
                var fd = new FormData();
                fd.append('action', 'wsb_dynamic_data');
                fd.append('nonce', wsbData.nonce || '');
                fd.append('product_id', productId);
                fd.append('modules[]', 'visitors_counter');

                fetch(wsbData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (j && j.success && j.data && j.data.visitors_counter && typeof j.data.visitors_counter.count === 'number') {
                            updateText(j.data.visitors_counter.count);
                        }
                    })
                    .catch(function () {});
            };
            ping();
            setInterval(ping, Math.max(15000, interval));
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
