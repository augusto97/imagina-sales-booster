/**
 * Policy Express — Frontend JS
 *
 * Tooltip show/hide on hover and focus for accessibility.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Reposition a tooltip if it overflows the viewport.
     *
     * @param {HTMLElement} tooltip The tooltip element.
     */
    function repositionTooltip( tooltip ) {
        var rect = tooltip.getBoundingClientRect();

        // Reset any previous adjustments.
        tooltip.style.left = '';
        tooltip.style.transform = 'translateX(-50%)';

        // Check after reset.
        rect = tooltip.getBoundingClientRect();

        if ( rect.left < 8 ) {
            tooltip.style.left = '0';
            tooltip.style.transform = 'translateX(0)';
        } else if ( rect.right > window.innerWidth - 8 ) {
            tooltip.style.left = 'auto';
            tooltip.style.right = '0';
            tooltip.style.transform = 'translateX(0)';
        }
    }

    /**
     * Initialize tooltip behavior for items with tooltips.
     *
     * @param {HTMLElement} container The policy express container.
     */
    function initTooltips( container ) {
        var items = container.querySelectorAll( '[data-wsb-pe-tooltip]' );

        items.forEach( function ( item ) {
            var tooltip = item.querySelector( '.wsb-policy-express__tooltip' );

            if ( ! tooltip ) {
                return;
            }

            // Reposition on show.
            item.addEventListener( 'mouseenter', function () {
                tooltip.setAttribute( 'aria-hidden', 'false' );
                repositionTooltip( tooltip );
            } );

            item.addEventListener( 'mouseleave', function () {
                tooltip.setAttribute( 'aria-hidden', 'true' );
            } );

            // Focus support for keyboard accessibility.
            item.addEventListener( 'focusin', function () {
                tooltip.setAttribute( 'aria-hidden', 'false' );
                repositionTooltip( tooltip );
            } );

            item.addEventListener( 'focusout', function () {
                tooltip.setAttribute( 'aria-hidden', 'true' );
            } );
        } );
    }

    /**
     * Initialize a single policy express element.
     *
     * @param {HTMLElement} el The container element.
     */
    function initPolicyExpress( el ) {
        el.classList.add( 'wsb-policy-express--visible' );
        initTooltips( el );
    }

    /**
     * Initialize all policy express elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-policy-express]' );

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
                                initPolicyExpress( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '100px' }
                );
                observer.observe( el );
            } else {
                initPolicyExpress( el );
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
