/**
 * Comparison Table — Frontend JS
 * Add-to-cart via AJAX + cart fragment refresh.
 */
( function () {
    'use strict';

    function init() {
        // Store original button text.
        document.querySelectorAll( '.wsb-ct__btn[data-product_id]' ).forEach( function ( btn ) {
            btn.setAttribute( 'data-original-text', btn.textContent.trim() );
        } );

        // Add to cart clicks.
        document.addEventListener( 'click', function ( e ) {
            var btn = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '.wsb-ct__btn[data-product_id]' );
            if ( ! btn ) return;
            e.preventDefault();

            var text = btn.textContent;
            btn.textContent = '...';
            btn.style.pointerEvents = 'none';

            WSB.addToCart( btn.getAttribute( 'data-product_id' ), 1 ).then( function ( ok ) {
                if ( ! ok ) {
                    // Let WooCommerce show why (stock, options…) on its own page.
                    window.location.href = btn.getAttribute( 'href' );
                    return;
                }
                btn.textContent = '✓';
                setTimeout( function () {
                    btn.textContent = btn.getAttribute( 'data-original-text' ) || text;
                    btn.style.pointerEvents = '';
                }, 2000 );
            } );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
