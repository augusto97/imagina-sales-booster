/**
 * Sales Counter — Frontend JS
 *
 * Handles visibility animation for the sales counter.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single sales counter element.
     *
     * @param {HTMLElement} el
     */
    function initSalesCounter( el ) {
        el.classList.add( 'wsb-sales-counter--visible' );
    }

    /**
     * Initialize all sales counter elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-sales-counter]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            if ( 'IntersectionObserver' in window ) {
                var observer = new IntersectionObserver(
                    function ( entries ) {
                        entries.forEach( function ( entry ) {
                            if ( entry.isIntersecting ) {
                                observer.unobserve( entry.target );
                                initSalesCounter( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '100px' }
                );
                observer.observe( el );
            } else {
                initSalesCounter( el );
            }
        } );
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
