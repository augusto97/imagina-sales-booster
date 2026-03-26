/**
 * AI Review Summary — Frontend JS
 *
 * Handles fade-in animation and optional collapsible behavior.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single review summary element.
     *
     * @param {HTMLElement} el The summary container.
     */
    function initSummary( el ) {
        el.classList.add( 'wsb-ai-review-summary--visible' );
    }

    /**
     * Initialize all review summary elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-ai-review-summary]' );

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
                                initSummary( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '50px' }
                );
                observer.observe( el );
            } else {
                initSummary( el );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
