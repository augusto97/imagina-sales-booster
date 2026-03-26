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
            if (format === 'rounded') {
                if (count >= 100) return String(Math.round(count / 10) * 10) + '+';
                if (count >= 10) return String(Math.round(count / 5) * 5) + '+';
                return String(count);
            }
            if (format === 'range') {
                var low = Math.max(1, count - Math.floor(Math.random() * 4 + 2));
                var high = count + Math.floor(Math.random() * 4 + 2);
                return low + '-' + high;
            }
            return String(count);
        }

        function updateText(count) {
            var textEl = el.querySelector('[data-wsb-vc-text]');
            if (!textEl) return;
            var msg = message.replace('{count}', formatCount(count));
            textEl.classList.add('wsb-visitors-counter__text--fading');
            setTimeout(function () {
                textEl.textContent = msg;
                textEl.classList.remove('wsb-visitors-counter__text--fading');
            }, 300);
        }

        // Poll via AJAX.
        if (productId && typeof wsbData !== 'undefined' && wsbData.ajaxUrl) {
            setInterval(function () {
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
            }, interval);
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
