(function () {
    'use strict';

    var container = document.querySelector('.wsb-installments');
    if (!container) return;

    var count = parseInt(container.getAttribute('data-wsb-count'), 10) || 4;
    var symbol = container.getAttribute('data-wsb-currency-symbol') || '$';
    var decimals = parseInt(container.getAttribute('data-wsb-decimals'), 10) || 2;
    var thousandSep = container.getAttribute('data-wsb-thousand-sep') || ',';
    var decimalSep = container.getAttribute('data-wsb-decimal-sep') || '.';

    function formatPrice(amount) {
        var fixed = amount.toFixed(decimals);
        var parts = fixed.split('.');
        var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);
        return symbol + intPart + (decimals > 0 ? decimalSep + parts[1] : '');
    }

    function updateInstallment(price) {
        var installment = price / count;
        var textEl = container.querySelector('.wsb-installments__text');
        if (!textEl) return;

        if (!container.getAttribute('data-wsb-template')) {
            container.setAttribute('data-wsb-template', textEl.textContent);
        }

        var tpl = container.getAttribute('data-wsb-template');
        var escaped = symbol.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var sepEscaped = thousandSep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var decEscaped = decimalSep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var priceRegex = new RegExp(escaped + '[\\d' + sepEscaped + decEscaped + ']+');

        textEl.textContent = tpl.replace(priceRegex, formatPrice(installment));
    }

    // Listen for WooCommerce variation changes.
    if (window.jQuery) {
        jQuery(document).on('found_variation', function (e, variation) {
            if (variation && variation.display_price) {
                container.classList.add('wsb-installments--updating');
                updateInstallment(parseFloat(variation.display_price));
                setTimeout(function () {
                    container.classList.remove('wsb-installments--updating');
                }, 200);
            }
        });

        jQuery(document).on('reset_data', function () {
            var origPrice = parseFloat(container.getAttribute('data-wsb-price'));
            if (origPrice) updateInstallment(origPrice);
        });
    }
})();
