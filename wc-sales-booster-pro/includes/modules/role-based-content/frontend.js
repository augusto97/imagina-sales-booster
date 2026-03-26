/**
 * Role-Based Content — Frontend JS
 *
 * Handles visibility animation for role-based content blocks.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single role-based content element.
     *
     * @param {HTMLElement} el
     */
    function initRoleContent( el ) {
        el.classList.add( 'wsb-role-content--visible' );
    }

    /**
     * Initialize all role-based content elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-role-content]' );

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
                                initRoleContent( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '100px' }
                );
                observer.observe( el );
            } else {
                initRoleContent( el );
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
