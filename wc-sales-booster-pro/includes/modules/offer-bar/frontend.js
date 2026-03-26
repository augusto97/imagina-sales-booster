/**
 * Offer Bar — Frontend Script
 *
 * Handles dismiss functionality with cookie persistence and
 * checks cookie on load to hide previously dismissed bars.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const BAR_SELECTOR   = '[data-wsb-offer-bar]';
    const CLOSE_SELECTOR = '[data-wsb-ob-close]';
    const HIDDEN_CLASS   = 'wsb-offer-bar--hidden';
    const COOKIE_NAME    = 'wsb_offer_bar_dismissed';

    /**
     * Set a cookie with a given name, value, and expiry in hours.
     *
     * @param {string} name  Cookie name.
     * @param {string} value Cookie value.
     * @param {number} hours Expiry in hours.
     */
    function setCookie( name, value, hours ) {
        const date = new Date();
        date.setTime( date.getTime() + hours * 60 * 60 * 1000 );
        document.cookie = name + '=' + encodeURIComponent( value ) +
            ';expires=' + date.toUTCString() +
            ';path=/;SameSite=Lax';
    }

    /**
     * Get a cookie value by name.
     *
     * @param {string} name Cookie name.
     * @return {string|null} Cookie value or null.
     */
    function getCookie( name ) {
        const match = document.cookie.match(
            new RegExp( '(^|;\\s*)' + name + '=([^;]*)' )
        );
        return match ? decodeURIComponent( match[ 2 ] ) : null;
    }

    /**
     * Initialise all offer bars on the page.
     */
    function init() {
        const bars = document.querySelectorAll( BAR_SELECTOR );

        bars.forEach( function ( bar ) {
            // If previously dismissed, hide immediately (no animation).
            if ( getCookie( COOKIE_NAME ) === '1' ) {
                bar.style.display = 'none';
                return;
            }

            // Bind close button.
            const closeBtn = bar.querySelector( CLOSE_SELECTOR );
            if ( closeBtn ) {
                closeBtn.addEventListener( 'click', function () {
                    const hours = parseInt(
                        bar.getAttribute( 'data-wsb-ob-dismiss-hours' ) || '24',
                        10
                    );

                    bar.classList.add( HIDDEN_CLASS );
                    setCookie( COOKIE_NAME, '1', hours );

                    // Remove from DOM after transition completes.
                    bar.addEventListener( 'transitionend', function handler() {
                        bar.removeEventListener( 'transitionend', handler );
                        bar.style.display = 'none';
                    } );
                } );
            }
        } );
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
