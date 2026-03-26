/**
 * Quantity Discounts – Frontend JavaScript
 *
 * Highlights the matching tier row when the quantity selector changes.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Find the tier row matching a given quantity and highlight it.
     *
     * @param {HTMLElement} container The quantity discounts container.
     * @param {number}      qty       The current quantity value.
     */
    function highlightTier( container, qty ) {
        var configStr = container.getAttribute( 'data-wsb-qd-config' );
        if ( ! configStr ) {
            return;
        }

        var config = JSON.parse( configStr );
        if ( ! config.highlight ) {
            return;
        }

        var rows = container.querySelectorAll( '.wsb-quantity-discounts__row' );
        var activeRow = null;

        rows.forEach( function ( row ) {
            row.classList.remove( 'wsb-quantity-discounts__row--active' );
            var minQty = parseInt( row.getAttribute( 'data-wsb-qd-min' ), 10 );
            if ( qty >= minQty ) {
                activeRow = row;
            }
        } );

        if ( activeRow ) {
            activeRow.classList.add( 'wsb-quantity-discounts__row--active' );
        }
    }

    /**
     * Initialize quantity discount tables on the page.
     */
    function init() {
        var containers = document.querySelectorAll( '[data-wsb-module="quantity_discounts"]' );

        if ( ! containers.length ) {
            return;
        }

        // Listen for quantity input changes (event delegation).
        document.addEventListener( 'change', function ( e ) {
            var input = e.target.closest( 'input.qty, input[name="quantity"]' );
            if ( ! input ) {
                return;
            }

            var qty = parseInt( input.value, 10 ) || 1;

            containers.forEach( function ( container ) {
                highlightTier( container, qty );
            } );
        } );

        // Also listen for input events (spinner buttons, typing).
        document.addEventListener( 'input', function ( e ) {
            var input = e.target.closest( 'input.qty, input[name="quantity"]' );
            if ( ! input ) {
                return;
            }

            var qty = parseInt( input.value, 10 ) || 1;

            containers.forEach( function ( container ) {
                highlightTier( container, qty );
            } );
        } );

        // Initial highlight based on current quantity.
        var qtyInput = document.querySelector( 'input.qty, input[name="quantity"]' );
        var initialQty = qtyInput ? ( parseInt( qtyInput.value, 10 ) || 1 ) : 1;

        containers.forEach( function ( container ) {
            highlightTier( container, initialQty );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
