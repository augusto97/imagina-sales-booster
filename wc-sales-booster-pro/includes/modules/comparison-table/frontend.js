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
            var btn = e.target.closest( '.wsb-ct__btn[data-product_id]' );
            if ( ! btn ) return;
            e.preventDefault();

            var text = btn.textContent;
            btn.textContent = '...';
            btn.style.pointerEvents = 'none';

            fetch( btn.getAttribute( 'href' ), { method: 'POST', credentials: 'same-origin' } )
                .then( function () {
                    btn.textContent = '✓';
                    if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                    setTimeout( function () {
                        btn.textContent = btn.getAttribute( 'data-original-text' ) || text;
                        btn.style.pointerEvents = '';
                    }, 2000 );
                } )
                .catch( function () {
                    btn.textContent = text;
                    btn.style.pointerEvents = '';
                } );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
