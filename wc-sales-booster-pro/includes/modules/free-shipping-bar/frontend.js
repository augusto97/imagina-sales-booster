/**
 * Free Shipping Bar – Frontend JavaScript
 *
 * Polls for cart updates via WSB AJAX endpoint, updates progress bar
 * and message dynamically. Listens for WooCommerce added_to_cart event.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /** @type {number|null} Poll interval ID. */
    let pollInterval = null;

    /** @type {boolean} Whether the threshold was previously met. */
    let wasMet = false;

    /**
     * Find all free shipping bar instances on the page.
     *
     * @return {NodeList}
     */
    function getBars() {
        return document.querySelectorAll( '[data-wsb-fsb]' );
    }

    /**
     * Update a single free shipping bar with new data.
     *
     * @param {HTMLElement} bar  The bar container element.
     * @param {Object}      data The update data from AJAX.
     */
    function updateBar( bar, data ) {
        const fill    = bar.querySelector( '[data-wsb-fsb-fill]' );
        const message = bar.querySelector( '[data-wsb-fsb-message]' );
        const isMet   = data.is_met;

        // Update progress bar width.
        if ( fill ) {
            fill.style.width = data.progress + '%';
            fill.setAttribute( 'aria-valuenow', data.progress );
        }

        // Update message text.
        if ( message && data.message ) {
            message.innerHTML = data.message;
        }

        // Toggle complete class.
        if ( isMet ) {
            bar.classList.add( 'wsb-shipping-bar--complete' );
        } else {
            bar.classList.remove( 'wsb-shipping-bar--complete' );
        }

        // Trigger celebration if threshold was just reached.
        if ( isMet && ! wasMet ) {
            triggerCelebration( bar );
        }

        wasMet = isMet;
    }

    /**
     * Trigger the celebration animation when threshold is reached.
     *
     * @param {HTMLElement} bar The bar container element.
     */
    function triggerCelebration( bar ) {
        // Remove existing celebration if any.
        const existing = bar.querySelector( '[data-wsb-fsb-celebration]' );
        if ( existing ) {
            existing.remove();
        }

        // Create sparkle elements.
        const celebration = document.createElement( 'div' );
        celebration.className = 'wsb-shipping-bar__celebration';
        celebration.setAttribute( 'data-wsb-fsb-celebration', '' );
        celebration.setAttribute( 'aria-hidden', 'true' );

        for ( let i = 0; i < 3; i++ ) {
            const sparkle = document.createElement( 'span' );
            sparkle.className = 'wsb-shipping-bar__sparkle';
            celebration.appendChild( sparkle );
        }

        bar.appendChild( celebration );

        // Remove celebration after animation completes.
        setTimeout( function () {
            if ( celebration.parentNode ) {
                celebration.remove();
            }
        }, 2000 );
    }

    /**
     * Fetch updated shipping bar data via the WSB AJAX endpoint.
     */
    function fetchUpdate() {
        const bars = getBars();
        if ( ! bars.length ) {
            return;
        }

        const bar       = bars[0];
        const productId = bar.getAttribute( 'data-product-id' ) || '0';

        // Use the consolidated WSB AJAX endpoint.
        const ajaxUrl = ( typeof wsb_ajax !== 'undefined' && wsb_ajax.url )
            ? wsb_ajax.url
            : '/wp-admin/admin-ajax.php';

        const nonce = ( typeof wsb_ajax !== 'undefined' && wsb_ajax.nonce )
            ? wsb_ajax.nonce
            : '';

        const body = new FormData();
        body.append( 'action', 'wsb_dynamic_data' );
        body.append( 'nonce', nonce );
        body.append( 'data', JSON.stringify( {
            product_id: parseInt( productId, 10 ),
            modules: [ 'free_shipping_bar' ]
        } ) );

        fetch( ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        } )
            .then( function ( response ) {
                return response.json();
            } )
            .then( function ( json ) {
                if ( json.success && json.data && json.data.free_shipping_bar ) {
                    bars.forEach( function ( b ) {
                        updateBar( b, json.data.free_shipping_bar );
                    } );
                }
            } )
            .catch( function () {
                // Silently fail; the bar remains in its current state.
            } );
    }

    /**
     * Initialize the free shipping bar module.
     */
    function init() {
        const bars = getBars();
        if ( ! bars.length ) {
            return;
        }

        // Track initial state.
        wasMet = bars[0].classList.contains( 'wsb-shipping-bar--complete' );

        // Listen for WooCommerce added_to_cart event (custom event from WC AJAX).
        document.body.addEventListener( 'added_to_cart', function () {
            fetchUpdate();
        } );

        // Also listen for removed_from_cart and updated_cart_totals if dispatched.
        document.body.addEventListener( 'removed_from_cart', function () {
            fetchUpdate();
        } );

        document.body.addEventListener( 'updated_cart_totals', function () {
            fetchUpdate();
        } );

        // Poll every 30 seconds for cart changes from other tabs.
        pollInterval = setInterval( fetchUpdate, 30000 );

        // Stop polling when page is hidden to save resources.
        document.addEventListener( 'visibilitychange', function () {
            if ( document.hidden ) {
                if ( pollInterval ) {
                    clearInterval( pollInterval );
                    pollInterval = null;
                }
            } else {
                fetchUpdate();
                if ( ! pollInterval ) {
                    pollInterval = setInterval( fetchUpdate, 30000 );
                }
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
