/**
 * Points Display — Frontend JS
 *
 * Updates points calculation dynamically when product variation changes
 * or quantity is adjusted. Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single points display instance.
     *
     * @param {HTMLElement} container The points display container.
     */
    function initPointsDisplay( container ) {
        var pointsPerDollar = parseFloat( container.getAttribute( 'data-points-per-dollar' ) ) || 10;
        var pointValue      = parseFloat( container.getAttribute( 'data-point-value' ) ) || 0.01;
        var messageEl       = container.querySelector( '.wsb-points-display__message' );

        if ( ! messageEl ) {
            return;
        }

        var originalMessage = messageEl.textContent;

        // Listen for WooCommerce variation change events.
        document.addEventListener( 'found_variation', function ( e ) {
            if ( ! e.detail || ! e.detail.display_price ) {
                return;
            }

            updatePoints( e.detail.display_price );
        } );

        // Listen for custom price update events.
        document.addEventListener( 'wsb_price_changed', function ( e ) {
            if ( ! e.detail || ! e.detail.price ) {
                return;
            }

            updatePoints( e.detail.price );
        } );

        // Also watch WooCommerce variation form events via DOM.
        var variationForm = document.querySelector( '.variations_form' );

        if ( variationForm ) {
            // MutationObserver to detect price changes from variation selection.
            var priceEl = document.querySelector( '.woocommerce-variation-price .woocommerce-Price-amount' );

            if ( priceEl ) {
                var priceObserver = new MutationObserver( function () {
                    var priceText  = priceEl.textContent.replace( /[^0-9.,]/g, '' );
                    var priceValue = parseFloat( priceText.replace( ',', '.' ) );

                    if ( ! isNaN( priceValue ) && priceValue > 0 ) {
                        updatePoints( priceValue );
                    }
                } );

                priceObserver.observe( priceEl, { childList: true, characterData: true, subtree: true } );
            }

            // Listen for variation reset.
            variationForm.addEventListener( 'reset_data', function () {
                messageEl.textContent = originalMessage;
            } );
        }

        /**
         * Update the displayed points for a new price.
         *
         * @param {number} price New product price.
         */
        function updatePoints( price ) {
            var points     = Math.round( price * pointsPerDollar );
            var value      = ( points * pointValue ).toFixed( 2 );
            var formattedPoints = points.toLocaleString();

            // Update the message with new values.
            messageEl.innerHTML = 'Earn <strong>' + formattedPoints + '</strong> points (<strong>' + getCurrencySymbol() + value + '</strong> value)';
        }

        /**
         * Try to detect the currency symbol from the page.
         *
         * @return {string} Currency symbol.
         */
        function getCurrencySymbol() {
            var priceEl = document.querySelector( '.woocommerce-Price-currencySymbol' );

            if ( priceEl ) {
                return priceEl.textContent;
            }

            return '$';
        }
    }

    /**
     * Initialize all points display instances.
     */
    function init() {
        var containers = document.querySelectorAll( '[data-wsb-points-display]' );

        if ( ! containers.length ) {
            return;
        }

        containers.forEach( function ( el ) {
            initPointsDisplay( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
