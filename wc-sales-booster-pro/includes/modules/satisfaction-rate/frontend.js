/**
 * Satisfaction Rate — Frontend JS
 *
 * Minimal script — module is primarily server-rendered.
 * Handles fade-in animation via IntersectionObserver.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Trigger the fade-in and bar fill animation.
     *
     * @param {HTMLElement} el The satisfaction rate container.
     */
    function animateIn( el ) {
        el.classList.add( 'wsb-satisfaction-rate--visible' );

        // The bar fill width is set inline by PHP; CSS transition handles animation.
        var fill = el.querySelector( '.wsb-satisfaction-rate__fill' );

        if ( fill ) {
            var targetWidth = fill.style.width;

            // Start from zero and animate to target.
            fill.style.width = '0%';

            requestAnimationFrame( function () {
                requestAnimationFrame( function () {
                    fill.style.width = targetWidth;
                } );
            } );
        }
    }

    /**
     * Initialize all satisfaction rate elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-module="satisfaction_rate"]' );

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
                                animateIn( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '50px' }
                );
                observer.observe( el );
            } else {
                animateIn( el );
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
