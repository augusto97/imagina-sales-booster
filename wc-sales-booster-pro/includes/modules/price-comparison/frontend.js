/**
 * Price Comparison — Frontend JS
 *
 * Updates price display when a product variation is selected.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Format a price according to WooCommerce currency settings.
     *
     * @param {number} price          The price to format.
     * @param {object} currencyFormat Currency format config.
     * @returns {string} Formatted price string.
     */
    function formatPrice( price, currencyFormat ) {
        if ( ! currencyFormat ) {
            return price.toFixed( 2 );
        }

        var decimals  = currencyFormat.decimals || 2;
        var separator = currencyFormat.separator || '.';
        var thousand  = currencyFormat.thousand || ',';
        var symbol    = currencyFormat.symbol || '$';
        var position  = currencyFormat.position || 'left';

        var fixed  = Math.abs( price ).toFixed( decimals );
        var parts  = fixed.split( '.' );
        var intPart = parts[0].replace( /\B(?=(\d{3})+(?!\d))/g, thousand );
        var decPart = parts.length > 1 ? separator + parts[1] : '';
        var formatted = intPart + decPart;

        switch ( position ) {
            case 'left':
                return symbol + formatted;
            case 'right':
                return formatted + symbol;
            case 'left_space':
                return symbol + ' ' + formatted;
            case 'right_space':
                return formatted + ' ' + symbol;
            default:
                return symbol + formatted;
        }
    }

    /**
     * Build savings text.
     *
     * @param {number} amount  Savings amount.
     * @param {number} percent Savings percentage.
     * @param {string} format  Display format: 'amount', 'percent', or 'both'.
     * @param {object} currencyFormat Currency settings.
     * @returns {string}
     */
    function buildSavingsText( amount, percent, format, currencyFormat ) {
        var formattedAmount = formatPrice( amount, currencyFormat );

        switch ( format ) {
            case 'amount':
                return 'Save ' + formattedAmount;
            case 'percent':
                return 'Save ' + percent + '%';
            case 'both':
            default:
                return 'Save ' + formattedAmount + ' (' + percent + '%)';
        }
    }

    /**
     * Update the price comparison display for a variation.
     *
     * @param {HTMLElement} el        The price comparison container.
     * @param {object}      variation WooCommerce variation data.
     */
    function updateForVariation( el, variation ) {
        var config;

        try {
            config = JSON.parse( el.dataset.wsbPcConfig || '{}' );
        } catch ( e ) {
            config = {};
        }

        var currencyFormat = config.currencyFormat || {};

        var regularPrice = parseFloat( variation.display_regular_price );
        var salePrice    = parseFloat( variation.display_price );
        var isOnSale     = variation.is_on_sale || false;

        var pricesEl  = el.querySelector( '.wsb-price-comparison__prices' );
        var perUnitEl = el.querySelector( '[data-wsb-pc-per-unit]' );

        if ( ! pricesEl ) {
            return;
        }

        // Build prices HTML.
        var html = '';

        if ( isOnSale && config.showStrikethrough ) {
            html += '<span class="wsb-price-comparison__regular" data-wsb-pc-regular>';
            html += '<del>' + formatPrice( regularPrice, currencyFormat ) + '</del>';
            html += '</span>';
            html += ' <span class="wsb-price-comparison__arrow" aria-hidden="true">';
            html += '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>';
            html += '</span> ';
            html += '<span class="wsb-price-comparison__sale" data-wsb-pc-sale>';
            html += '<ins>' + formatPrice( salePrice, currencyFormat ) + '</ins>';
            html += '</span>';

            if ( config.showSavings && regularPrice > salePrice ) {
                var savingsAmount  = regularPrice - salePrice;
                var savingsPercent = Math.round( ( savingsAmount / regularPrice ) * 100 );

                html += ' <span class="wsb-price-comparison__savings" data-wsb-pc-savings>';
                html += escapeHtml( buildSavingsText( savingsAmount, savingsPercent, config.savingsFormat, currencyFormat ) );
                html += '</span>';
            }

            el.classList.add( 'wsb-price-comparison--on-sale' );
        } else {
            html += '<span class="wsb-price-comparison__current" data-wsb-pc-current>';
            html += formatPrice( salePrice || regularPrice, currencyFormat );
            html += '</span>';

            el.classList.remove( 'wsb-price-comparison--on-sale' );
        }

        pricesEl.innerHTML = html;

        // Update per-unit price.
        if ( perUnitEl && config.showPerUnit && config.unitMeasure ) {
            var unitQty   = Math.max( 1, config.unitQuantity || 1 );
            var unitPrice = ( salePrice || regularPrice ) / unitQty;
            perUnitEl.innerHTML = formatPrice( unitPrice, currencyFormat ) + '/' + escapeHtml( config.unitMeasure );
        }
    }

    /**
     * Simple HTML escape.
     *
     * @param {string} str
     * @returns {string}
     */
    function escapeHtml( str ) {
        var div = document.createElement( 'div' );
        div.appendChild( document.createTextNode( str ) );
        return div.innerHTML;
    }

    /**
     * Initialize a single price comparison element.
     *
     * @param {HTMLElement} el The container.
     */
    function initPriceComparison( el ) {
        var isVariable = el.dataset.isVariable === '1';

        el.classList.add( 'wsb-price-comparison--visible' );

        if ( ! isVariable ) {
            return;
        }

        // Listen for variation change events.
        document.addEventListener( 'wsb_variation_found', function ( e ) {
            if ( ! e.detail || ! e.detail.variation ) {
                return;
            }

            var productId = el.dataset.wsbProduct;
            if ( e.detail.productId && String( e.detail.productId ) !== String( productId ) ) {
                return;
            }

            updateForVariation( el, e.detail.variation );
        } );

        // Bridge WooCommerce jQuery events to native events.
        var form = document.querySelector( 'form.variations_form' );

        if ( form && window.jQuery ) {
            window.jQuery( form ).on( 'found_variation', function ( event, variation ) {
                document.dispatchEvent( new CustomEvent( 'wsb_variation_found', {
                    detail: {
                        productId: el.dataset.wsbProduct,
                        variation: variation,
                    },
                } ) );
            } );

            window.jQuery( form ).on( 'reset_data', function () {
                // Reset to initial state — reload from PHP-rendered content.
                el.classList.remove( 'wsb-price-comparison--on-sale' );
            } );
        }
    }

    /**
     * Initialize all price comparison elements.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-price-comparison]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            initPriceComparison( el );
        } );
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
