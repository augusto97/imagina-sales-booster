(function () {
    'use strict';

    function init(container) {
        var items = container.querySelectorAll('.wsb-multi-currency__item');
        if (!items.length) return;

        // Listen for WooCommerce variation changes.
        document.addEventListener('found_variation', function (e) {
            var variation = e.detail || (e.originalEvent && e.originalEvent.detail);
            if (!variation || !variation.display_price) return;

            var newPrice = parseFloat(variation.display_price);
            container.setAttribute('data-wsb-price', newPrice);
            updatePrices(container, items, newPrice);
        });

        // jQuery bridge for WC events.
        if (window.jQuery) {
            jQuery(document).on('found_variation', function (e, variation) {
                if (!variation || !variation.display_price) return;
                var newPrice = parseFloat(variation.display_price);
                container.setAttribute('data-wsb-price', newPrice);
                updatePrices(container, items, newPrice);
            });

            jQuery(document).on('reset_data', function () {
                var orig = parseFloat(container.getAttribute('data-wsb-price'));
                if (orig) updatePrices(container, items, orig);
            });
        }
    }

    function updatePrices(container, items, price) {
        items.forEach(function (item) {
            var rate = parseFloat(item.getAttribute('data-rate'));
            var symbol = item.getAttribute('data-symbol') || '';
            if (!rate) return;

            var converted = price * rate;
            var valueEl = item.querySelector('.wsb-multi-currency__value');
            if (valueEl) {
                valueEl.textContent = symbol + converted.toFixed(2);
            }
        });
    }

    var el = document.querySelector('.wsb-multi-currency');
    if (el) init(el);
})();
