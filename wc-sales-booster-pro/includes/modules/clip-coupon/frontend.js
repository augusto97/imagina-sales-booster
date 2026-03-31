/**
 * Clip Coupon — Frontend JS
 * Applies coupon via AJAX then reloads the page to show real state.
 * WooCommerce cart session is unreliable in AJAX responses,
 * so we always reload to let PHP render the correct state.
 */
( function () {
    'use strict';

    function init() {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( setup );
    }

    function setup( el ) {
        if ( el.classList.contains( 'wsb-cc--clipped' ) ) return;
        if ( el.dataset.wsbBound ) return;
        el.dataset.wsbBound = '1';

        var code    = ( el.dataset.code || '' ).trim();
        var ajax    = el.dataset.ajax;
        var nonce   = el.dataset.nonce;
        var check   = el.querySelector( '[data-wsb-cc-check]' );
        var textEl  = el.querySelector( '[data-wsb-cc-text]' );
        var spinner = el.querySelector( '[data-wsb-cc-spin]' );

        if ( ! code ) return;

        function apply() {
            if ( el.classList.contains( 'wsb-cc--loading' ) ) return;
            el.classList.add( 'wsb-cc--loading' );
            if ( check ) check.checked = true;
            if ( spinner ) spinner.style.display = '';

            var fd = new FormData();
            fd.append( 'action', 'wsb_clip_coupon' );
            fd.append( 'coupon_code', code );
            fd.append( 'nonce', nonce );

            fetch( ajax, { method: 'POST', credentials: 'same-origin', body: fd } )
                .then( function () {
                    // Always reload — PHP will render the correct state.
                    window.location.reload();
                } )
                .catch( function () {
                    // Even on network error, reload to check.
                    window.location.reload();
                } );
        }

        // Click on entire element (handles hidden checkbox styles).
        el.addEventListener( 'click', function ( e ) {
            if ( e.target === check ) return;
            if ( el.classList.contains( 'wsb-cc--clipped' ) ) return;
            apply();
        } );

        // Checkbox change for default style.
        if ( check ) {
            check.addEventListener( 'change', function () {
                if ( ! check.checked ) return;
                apply();
            } );
        }
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
