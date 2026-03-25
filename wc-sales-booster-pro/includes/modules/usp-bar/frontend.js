/**
 * USP Bar — Frontend Script
 *
 * Minimal JavaScript — mostly CSS-driven. Handles horizontal scroll
 * indicators on mobile when content overflows.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const BAR_SELECTOR    = '[data-wsb-usp-bar]';
    const SCROLL_CLASS    = 'wsb-usp-bar--scrollable';
    const SCROLL_END_CLS  = 'wsb-usp-bar--scroll-end';
    const SCROLL_START_CLS = 'wsb-usp-bar--scroll-start';

    /**
     * Initialise all USP bars on the page.
     */
    function init() {
        const bars = document.querySelectorAll( BAR_SELECTOR );

        bars.forEach( function ( bar ) {
            checkOverflow( bar );
            setupScrollTracking( bar );
        } );

        // Re-check on resize.
        let resizeTimer;
        window.addEventListener( 'resize', function () {
            clearTimeout( resizeTimer );
            resizeTimer = setTimeout( function () {
                bars.forEach( checkOverflow );
            }, 150 );
        }, { passive: true } );
    }

    /**
     * Check if the bar content overflows and add a scrollable indicator class.
     *
     * @param {HTMLElement} bar The USP bar element.
     */
    function checkOverflow( bar ) {
        if ( bar.scrollWidth > bar.clientWidth + 1 ) {
            bar.classList.add( SCROLL_CLASS );
            bar.classList.add( SCROLL_START_CLS );
        } else {
            bar.classList.remove( SCROLL_CLASS );
            bar.classList.remove( SCROLL_START_CLS );
            bar.classList.remove( SCROLL_END_CLS );
        }
    }

    /**
     * Track scroll position to toggle start/end indicator classes.
     *
     * @param {HTMLElement} bar The USP bar element.
     */
    function setupScrollTracking( bar ) {
        bar.addEventListener( 'scroll', function () {
            const scrollLeft = bar.scrollLeft;
            const maxScroll  = bar.scrollWidth - bar.clientWidth;

            if ( scrollLeft <= 2 ) {
                bar.classList.add( SCROLL_START_CLS );
                bar.classList.remove( SCROLL_END_CLS );
            } else if ( scrollLeft >= maxScroll - 2 ) {
                bar.classList.remove( SCROLL_START_CLS );
                bar.classList.add( SCROLL_END_CLS );
            } else {
                bar.classList.remove( SCROLL_START_CLS );
                bar.classList.remove( SCROLL_END_CLS );
            }
        }, { passive: true } );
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
