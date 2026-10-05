/**
 * Trust Badges – Frontend JavaScript
 *
 * Adds optional tooltip on hover for badge labels.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Create and attach a tooltip element to a badge item.
     *
     * @param {HTMLElement} item The badge item element.
     */
    function showTooltip( item ) {
        if ( item.querySelector( '.wsb-trust-badges__tooltip' ) ) {
            return;
        }

        const label = item.getAttribute( 'aria-label' );
        if ( ! label ) {
            return;
        }

        const tooltip = document.createElement( 'span' );
        tooltip.className = 'wsb-trust-badges__tooltip';
        tooltip.textContent = label;
        tooltip.setAttribute( 'role', 'tooltip' );
        item.appendChild( tooltip );
    }

    /**
     * Remove tooltip element from a badge item.
     *
     * @param {HTMLElement} item The badge item element.
     */
    function hideTooltip( item ) {
        const tooltip = item.querySelector( '.wsb-trust-badges__tooltip' );
        if ( tooltip ) {
            tooltip.remove();
        }
    }

    /**
     * Initialize trust badges interactions.
     */
    function init() {
        document.addEventListener( 'mouseenter', function ( e ) {
            const item = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '.wsb-trust-badges__item' );
            if ( item ) {
                showTooltip( item );
            }
        }, true );

        document.addEventListener( 'mouseleave', function ( e ) {
            const item = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '.wsb-trust-badges__item' );
            if ( item ) {
                hideTooltip( item );
            }
        }, true );

        document.addEventListener( 'focusin', function ( e ) {
            const item = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '.wsb-trust-badges__item' );
            if ( item ) {
                showTooltip( item );
            }
        } );

        document.addEventListener( 'focusout', function ( e ) {
            const item = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '.wsb-trust-badges__item' );
            if ( item ) {
                hideTooltip( item );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
