/**
 * Cart Reservation — Frontend JS
 *
 * Manages the reservation countdown timer with cookie persistence.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var COOKIE_PREFIX = 'wsb_cr_';
    var URGENT_THRESHOLD_MS = 120000; // 2 minutes

    /**
     * Get a cookie value by name.
     *
     * @param {string} name
     * @returns {string|null}
     */
    function getCookie( name ) {
        var match = document.cookie.match(
            new RegExp( '(?:^|;\\s*)' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' )
        );
        return match ? decodeURIComponent( match[ 1 ] ) : null;
    }

    /**
     * Set a cookie.
     *
     * @param {string} name
     * @param {string} value
     * @param {number} minutes
     */
    function setCookie( name, value, minutes ) {
        var expires = new Date( Date.now() + minutes * 60000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + expires + ';path=/;SameSite=Lax';
    }

    /**
     * Delete a cookie.
     *
     * @param {string} name
     */
    function deleteCookie( name ) {
        document.cookie = name + '=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/;SameSite=Lax';
    }

    /**
     * Pad a number to 2 digits.
     *
     * @param {number} num
     * @returns {string}
     */
    function pad( num ) {
        return String( num ).padStart( 2, '0' );
    }

    /**
     * Format milliseconds as MM:SS.
     *
     * @param {number} ms
     * @returns {string}
     */
    function formatTime( ms ) {
        if ( ms <= 0 ) {
            return '00:00';
        }
        var totalSeconds = Math.floor( ms / 1000 );
        var minutes = Math.floor( totalSeconds / 60 );
        var seconds = totalSeconds % 60;
        return pad( minutes ) + ':' + pad( seconds );
    }

    /**
     * Get or create the reservation end time.
     *
     * @param {HTMLElement} el
     * @returns {number|null} End time in ms.
     */
    function resolveEndTime( el ) {
        var productId = el.dataset.productId || '0';
        var cookieName = COOKIE_PREFIX + productId;
        var stored = getCookie( cookieName );

        if ( stored ) {
            var storedMs = parseInt( stored, 10 );
            if ( ! isNaN( storedMs ) && storedMs > Date.now() ) {
                return storedMs;
            }
        }

        // Create new reservation.
        var duration = parseInt( el.dataset.duration, 10 ) || 15;
        var endMs = Date.now() + duration * 60000;
        setCookie( cookieName, String( endMs ), duration );
        return endMs;
    }

    /**
     * Update the display of a reservation timer.
     *
     * @param {HTMLElement} el
     * @param {number}      endMs
     * @param {number}      totalDurationMs
     */
    function updateDisplay( el, endMs, totalDurationMs ) {
        var remainingMs = endMs - Date.now();
        var messageEl = el.querySelector( '[data-wsb-cr-message]' );
        var barEl = el.querySelector( '[data-wsb-cr-bar]' );

        if ( remainingMs <= 0 ) {
            return false;
        }

        var template = el.dataset.message || 'Reserved for {time}';
        var timeStr = '<span class="wsb-cart-reservation__time">' + formatTime( remainingMs ) + '</span>';
        if ( messageEl ) {
            messageEl.innerHTML = template.replace( '{time}', timeStr );
        }

        if ( barEl ) {
            var progress = ( remainingMs / totalDurationMs ) * 100;
            barEl.style.width = Math.max( 0, progress ) + '%';
        }

        // Urgency class.
        if ( remainingMs <= URGENT_THRESHOLD_MS ) {
            el.classList.add( 'wsb-cart-reservation--urgent' );
        }

        return true;
    }

    /**
     * Handle expiry.
     *
     * @param {HTMLElement} el
     */
    function handleExpiry( el ) {
        var productId = el.dataset.productId || '0';
        var action = el.dataset.expiryAction || 'hide';

        deleteCookie( COOKIE_PREFIX + productId );

        if ( action === 'remove_from_cart' ) {
            // Fire AJAX request to remove product from cart.
            var formData = new FormData();
            formData.append( 'action', 'wsb_dynamic_data' );
            formData.append( 'data', JSON.stringify( {
                product_id: productId,
                modules: [ 'cart_reservation_remove' ]
            } ) );

            var nonceEl = document.querySelector( '[data-wsb-nonce]' );
            if ( nonceEl ) {
                formData.append( 'nonce', nonceEl.dataset.wsbNonce );
            }

            var ajaxUrl = ( typeof wsbFrontend !== 'undefined' && wsbFrontend.ajaxUrl )
                ? wsbFrontend.ajaxUrl
                : '/wp-admin/admin-ajax.php';

            fetch( ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            } ).catch( function () {
                // Silently fail.
            } );
        }

        el.classList.add( 'wsb-cart-reservation--expired' );
        el.classList.remove( 'wsb-cart-reservation--urgent' );

        var messageEl = el.querySelector( '[data-wsb-cr-message]' );
        if ( messageEl ) {
            messageEl.textContent = action === 'remove_from_cart'
                ? ( typeof wsbCrStrings !== 'undefined' && wsbCrStrings.expired
                    ? wsbCrStrings.expired
                    : 'Reservation expired' )
                : '';
        }

        if ( action === 'hide' ) {
            setTimeout( function () {
                el.style.display = 'none';
            }, 2000 );
        }
    }

    /**
     * Initialize a single reservation element.
     *
     * @param {HTMLElement} el
     */
    function initReservation( el ) {
        var endMs = resolveEndTime( el );

        if ( ! endMs ) {
            el.style.display = 'none';
            return;
        }

        var duration = parseInt( el.dataset.duration, 10 ) || 15;
        var totalDurationMs = duration * 60000;

        // Show the element.
        el.style.display = '';

        var ok = updateDisplay( el, endMs, totalDurationMs );
        if ( ! ok ) {
            handleExpiry( el );
            el.classList.add( 'wsb-cart-reservation--active' );
            return;
        }

        el.classList.add( 'wsb-cart-reservation--active' );

        var interval = setInterval( function () {
            var running = updateDisplay( el, endMs, totalDurationMs );
            if ( ! running ) {
                clearInterval( interval );
                handleExpiry( el );
            }
        }, 1000 );
    }

    /**
     * Initialize all reservation timers on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-cart-reservation]' );

        elements.forEach( function ( el ) {
            // Only auto-init visible (product is in cart).
            if ( el.style.display !== 'none' ) {
                initReservation( el );
            }
        } );
    }

    /**
     * Listen for WooCommerce added_to_cart event to show timer.
     */
    document.addEventListener( 'wsb:added_to_cart', function ( e ) {
        var productId = e.detail && e.detail.product_id ? String( e.detail.product_id ) : null;
        if ( ! productId ) {
            return;
        }

        var elements = document.querySelectorAll( '[data-wsb-cart-reservation][data-product-id="' + productId + '"]' );
        elements.forEach( function ( el ) {
            initReservation( el );
        } );
    } );

    // Also listen on the body for the native WC event via custom event bridge.
    document.body.addEventListener( 'added_to_cart', function () {
        var elements = document.querySelectorAll( '[data-wsb-cart-reservation]' );
        elements.forEach( function ( el ) {
            if ( el.style.display === 'none' && ! el.classList.contains( 'wsb-cart-reservation--expired' ) ) {
                initReservation( el );
            }
        } );
    } );

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
