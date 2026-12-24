/**
 * Savings Calculator — Frontend JS
 *
 * Variable products only: shows the chosen variation's saving (messages
 * come ready from the server) and hides the block for a variation that is
 * not on sale. jQuery is used only to hear WooCommerce's variation events.
 */
( function () {
    'use strict';

    function setup( el ) {
        var messages;
        try { messages = JSON.parse( el.getAttribute( 'data-wsb-savings-variations' ) || 'null' ); } catch ( e ) { return; }
        var textEl = el.querySelector( '[data-wsb-savings-text]' );
        var form   = el.closest( 'form.variations_form' ) || document.querySelector( 'form.variations_form' );
        if ( ! messages || ! textEl || ! form || ! window.jQuery ) return;

        var original = textEl.innerHTML;
        var waits    = el.hasAttribute( 'data-wsb-savings-wait' ); // nothing until a variation is chosen

        window.jQuery( form )
            .on( 'found_variation', function ( e, v ) {
                var msg = messages[ v.variation_id ];
                el.hidden = ! msg;
                // Ready-to-print markup: escaped by the server.
                if ( msg && el.getAttribute( 'data-wsb-shown' ) !== String( v.variation_id ) ) {
                    el.setAttribute( 'data-wsb-shown', v.variation_id );
                    textEl.innerHTML = msg;
                    el.classList.remove( 'wsb-savings--updated' );
                    void el.offsetWidth;
                    el.classList.add( 'wsb-savings--updated' );
                }
            } )
            .on( 'reset_data', function () {
                el.hidden = waits;
                el.removeAttribute( 'data-wsb-shown' );
                textEl.innerHTML = original;
            } );
    }

    function init() {
        document.querySelectorAll( '[data-wsb-savings-variations]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
