/**
 * Module: Best Seller Badge — handles dynamic badge positioning.
 *
 * The badge is primarily CSS-driven. This script ensures the parent
 * container of the product image has `position: relative` so the
 * absolutely-positioned badge renders correctly across themes.
 *
 * @package WSB
 */
( function () {
    'use strict';

    /**
     * Initialize the Best Seller Badge module.
     */
    function init() {
        const badges = document.querySelectorAll( '[data-wsb-module="best_seller_badge"]' );

        if ( ! badges.length ) {
            return;
        }

        badges.forEach( function ( badge ) {
            ensureParentPositioning( badge );
        } );
    }

    /**
     * Ensure the badge's parent image container has position: relative.
     *
     * Many themes leave the product image wrapper as position: static,
     * which breaks the absolute positioning of the badge. This checks
     * and fixes that without adding !important.
     *
     * @param {HTMLElement} badge The badge element.
     */
    function ensureParentPositioning( badge ) {
        var parent = badge.parentElement;

        if ( ! parent ) {
            return;
        }

        var computed = window.getComputedStyle( parent );

        if ( computed.position === 'static' ) {
            parent.style.position = 'relative';
        }

        // Also ensure overflow is visible so the ribbon tail shows.
        if ( computed.overflow === 'hidden' && badge.classList.contains( 'wsb-best-seller--ribbon' ) ) {
            parent.style.overflow = 'visible';
        }
    }

    // Initialize when DOM is ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
