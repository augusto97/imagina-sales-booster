/**
 * Stock Indicator — Frontend JS
 *
 * Variable products only: shows the chosen variation's stock (prepared by
 * the server) and hides for variations that are not low on stock.
 * jQuery is used only to hear WooCommerce's variation events.
 */
( function () {
    'use strict';

    function setup( el ) {
        var states;
        try { states = JSON.parse( el.getAttribute( 'data-wsb-si-variations' ) || 'null' ); } catch ( e ) { return; }
        var form = el.closest( 'form.variations_form' ) || document.querySelector( 'form.variations_form' );
        if ( ! states || ! form || ! window.jQuery ) return;

        var fill = el.querySelector( '[data-wsb-si-fill]' );
        var msg  = el.querySelector( '[data-wsb-si-message]' );

        window.jQuery( form )
            .on( 'found_variation', function ( e, v ) {
                var st = states[ v.variation_id ];
                el.hidden = ! st;
                if ( ! st ) return;
                if ( msg ) msg.innerHTML = st.message; // escaped by the server
                if ( fill ) fill.style.width = st.width + '%';
                el.style.setProperty( '--wsb-si-fill', st.color );
                el.classList.toggle( 'wsb-stock-indicator--critical', !! st.critical );
                el.classList.toggle( 'wsb-stock-indicator--ok', ! st.low );
            } )
            .on( 'reset_data', function () { el.hidden = true; } );
    }

    function init() {
        document.querySelectorAll( '[data-wsb-si-variations]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
