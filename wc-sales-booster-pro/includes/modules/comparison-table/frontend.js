/**
 * Comparison Table – Frontend JavaScript
 *
 * Handles scroll indicators for mobile horizontal scrolling
 * and add-to-cart button interactions.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Add scroll shadow indicators on mobile.
     *
     * @param {HTMLElement} scrollContainer
     */
    function handleScroll( scrollContainer ) {
        var parent   = scrollContainer.closest( '.wsb-comparison-table' );
        if ( ! parent ) {
            return;
        }

        var scrollLeft = scrollContainer.scrollLeft;
        var maxScroll  = scrollContainer.scrollWidth - scrollContainer.clientWidth;

        parent.classList.toggle( 'wsb-comparison-table--scroll-left', scrollLeft > 5 );
        parent.classList.toggle( 'wsb-comparison-table--scroll-right', scrollLeft < maxScroll - 5 );
    }

    /**
     * Initialize all comparison tables.
     */
    function init() {
        var tables = document.querySelectorAll( '[data-wsb-module="comparison_table"]' );

        tables.forEach( function ( table ) {
            var scrollEl = table.querySelector( '.wsb-comparison-table__scroll' );
            if ( ! scrollEl ) {
                return;
            }

            // Set initial scroll state.
            handleScroll( scrollEl );

            scrollEl.addEventListener( 'scroll', function () {
                handleScroll( scrollEl );
            }, { passive: true } );
        } );

        // Handle add-to-cart clicks via AJAX (WooCommerce standard).
        document.addEventListener( 'click', function ( e ) {
            var btn = e.target.closest( '.wsb-comparison-table__add-btn' );
            if ( ! btn ) {
                return;
            }

            var productId = btn.getAttribute( 'data-product_id' );
            if ( ! productId ) {
                return;
            }

            e.preventDefault();

            var body = new FormData();
            body.append( 'product_id', productId );
            body.append( 'quantity', '1' );

            btn.textContent = '...';
            btn.style.pointerEvents = 'none';

            fetch( btn.getAttribute( 'href' ), {
                method: 'POST',
                credentials: 'same-origin'
            } )
            .then( function () {
                btn.textContent = '\u2713';
                setTimeout( function () {
                    btn.textContent = btn.getAttribute( 'data-original-text' ) || 'Add to cart';
                    btn.style.pointerEvents = '';
                }, 2000 );

                // Trigger WooCommerce event for cart fragments update.
                document.body.dispatchEvent( new CustomEvent( 'added_to_cart' ) );
            } )
            .catch( function () {
                btn.textContent = 'Error';
                btn.style.pointerEvents = '';
            } );
        } );

        // Store original button text.
        var addBtns = document.querySelectorAll( '.wsb-comparison-table__add-btn' );
        addBtns.forEach( function ( btn ) {
            btn.setAttribute( 'data-original-text', btn.textContent.trim() );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
