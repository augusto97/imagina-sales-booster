/**
 * Guarantee Box – Frontend JavaScript
 *
 * Handles expandable description toggle with keyboard accessibility.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Toggle expanded state of a guarantee item.
     *
     * @param {HTMLElement} header The header element that was activated.
     */
    function toggleItem( header ) {
        const item = header.closest( '.wsb-guarantee__item--expandable' );
        if ( ! item ) {
            return;
        }

        const isExpanded = item.classList.contains( 'wsb-guarantee__item--expanded' );
        const body = item.querySelector( '.wsb-guarantee__body' );

        if ( isExpanded ) {
            item.classList.remove( 'wsb-guarantee__item--expanded' );
            header.setAttribute( 'aria-expanded', 'false' );
            if ( body ) {
                body.setAttribute( 'aria-hidden', 'true' );
            }
        } else {
            item.classList.add( 'wsb-guarantee__item--expanded' );
            header.setAttribute( 'aria-expanded', 'true' );
            if ( body ) {
                body.setAttribute( 'aria-hidden', 'false' );
            }
        }
    }

    /**
     * Initialize all guarantee box instances on the page.
     */
    function init() {
        document.addEventListener( 'click', function ( e ) {
            const header = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-gb-toggle]' );
            if ( header ) {
                e.preventDefault();
                toggleItem( header );
            }
        } );

        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key !== 'Enter' && e.key !== ' ' ) {
                return;
            }

            const header = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-gb-toggle]' );
            if ( header ) {
                e.preventDefault();
                toggleItem( header );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
