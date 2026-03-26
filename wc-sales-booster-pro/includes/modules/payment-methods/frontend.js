/**
 * Payment Methods — Frontend Script
 *
 * Minimal script: adds tooltip behaviour on hover for payment badges.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const CONTAINER_SELECTOR = '[data-wsb-payment-methods]';
    const BADGE_SELECTOR     = '[data-wsb-pm-badge]';
    const TOOLTIP_CLASS      = 'wsb-payment-methods__tooltip';

    /**
     * Initialise tooltip behaviour for payment badges.
     */
    function init() {
        const containers = document.querySelectorAll( CONTAINER_SELECTOR );
        containers.forEach( setupTooltips );
    }

    /**
     * Set up tooltip listeners on a container using event delegation.
     *
     * @param {HTMLElement} container The payment methods wrapper.
     */
    function setupTooltips( container ) {
        var activeTooltip = null;

        container.addEventListener( 'mouseenter', function ( e ) {
            var badge = e.target.closest( BADGE_SELECTOR );
            if ( ! badge ) {
                return;
            }

            removeTooltip( activeTooltip );

            var label = badge.getAttribute( 'title' ) || '';
            if ( ! label ) {
                return;
            }

            // Temporarily remove native title to prevent browser tooltip.
            badge.setAttribute( 'data-wsb-pm-title', label );
            badge.removeAttribute( 'title' );

            var tooltip = document.createElement( 'span' );
            tooltip.className = TOOLTIP_CLASS;
            tooltip.textContent = label;

            badge.style.position = 'relative';
            badge.appendChild( tooltip );
            activeTooltip = tooltip;
        }, true );

        container.addEventListener( 'mouseleave', function ( e ) {
            var badge = e.target.closest( BADGE_SELECTOR );
            if ( ! badge ) {
                return;
            }

            // Restore title attribute.
            var saved = badge.getAttribute( 'data-wsb-pm-title' );
            if ( saved ) {
                badge.setAttribute( 'title', saved );
                badge.removeAttribute( 'data-wsb-pm-title' );
            }

            removeTooltip( activeTooltip );
            activeTooltip = null;
        }, true );
    }

    /**
     * Remove a tooltip element from the DOM.
     *
     * @param {HTMLElement|null} tooltip The tooltip to remove.
     */
    function removeTooltip( tooltip ) {
        if ( tooltip && tooltip.parentNode ) {
            tooltip.parentNode.removeChild( tooltip );
        }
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
