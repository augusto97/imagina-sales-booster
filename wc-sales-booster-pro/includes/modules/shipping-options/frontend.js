/**
 * Shipping Options — Frontend Script
 *
 * Minimal JavaScript. Primarily CSS-driven display. Handles optional
 * AJAX updates when the cart context changes.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const CONTAINER_SELECTOR = '[data-wsb-shipping-options]';

    /**
     * Initialise all shipping option containers on the page.
     */
    function init() {
        var containers = document.querySelectorAll( CONTAINER_SELECTOR );
        if ( ! containers.length ) {
            return;
        }

        // Listen for WooCommerce cart fragment updates to refresh display.
        document.body.addEventListener( 'wc_fragments_refreshed', function () {
            containers.forEach( refreshContainer );
        } );

        document.body.addEventListener( 'wc_fragments_loaded', function () {
            containers.forEach( refreshContainer );
        } );
    }

    /**
     * Request updated shipping options data via the consolidated AJAX endpoint.
     *
     * @param {HTMLElement} container The shipping options wrapper.
     */
    function refreshContainer( container ) {
        var productId = container.getAttribute( 'data-product-id' );
        if ( ! productId ) {
            return;
        }

        // Use WSB consolidated AJAX if available.
        if ( typeof window.WSB !== 'undefined' && typeof window.WSB.ajax === 'function' ) {
            window.WSB.ajax( {
                product_id: productId,
                modules: [ 'shipping_options' ],
            } ).then( function ( response ) {
                if ( response && response.shipping_options && response.shipping_options.html ) {
                    container.innerHTML = response.shipping_options.html;
                }
            } );
        }
    }

    /* -----------------------------------------------------------
       Boot
       ----------------------------------------------------------- */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
