/**
 * Clip Coupon — Frontend JS
 * Applies WooCommerce coupon via AJAX on checkbox click.
 */
( function () {
    'use strict';

    function init() {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( setup );
    }

    function setup( el ) {
        if ( el.classList.contains( 'wsb-cc--clipped' ) ) return;

        var check   = el.querySelector( '[data-wsb-cc-check]' );
        var textEl  = el.querySelector( '[data-wsb-cc-text]' );
        var spinner = el.querySelector( '[data-wsb-cc-spin]' );
        var code    = el.dataset.code;
        var ajax    = el.dataset.ajax;
        var nonce   = el.dataset.nonce;
        var textOk  = el.dataset.textDone;
        var textErr = el.dataset.textError;
        var textClip = el.dataset.textClip;

        if ( ! check || ! code ) return;

        check.addEventListener( 'change', function () {
            if ( ! check.checked ) return;

            el.classList.add( 'wsb-cc--loading' );
            if ( spinner ) spinner.style.display = '';

            var fd = new FormData();
            fd.append( 'action', 'wsb_clip_coupon' );
            fd.append( 'coupon_code', code );
            fd.append( 'nonce', nonce );

            fetch( ajax, { method: 'POST', credentials: 'same-origin', body: fd } )
                .then( function ( r ) { return r.json(); } )
                .then( function ( res ) {
                    if ( res.success ) {
                        el.classList.add( 'wsb-cc--clipped' );
                        check.disabled = true;
                        if ( textEl ) textEl.textContent = textOk;
                        // Refresh cart fragments.
                        if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                    } else {
                        check.checked = false;
                        if ( textEl ) {
                            textEl.textContent = res.data?.message || textErr;
                            textEl.style.color = '#DC2626';
                            setTimeout( function () {
                                textEl.textContent = textClip;
                                textEl.style.color = '';
                            }, 3000 );
                        }
                    }
                } )
                .catch( function () {
                    check.checked = false;
                    if ( textEl ) {
                        textEl.textContent = textErr;
                        textEl.style.color = '#DC2626';
                        setTimeout( function () { textEl.textContent = textClip; textEl.style.color = ''; }, 3000 );
                    }
                } )
                .finally( function () {
                    el.classList.remove( 'wsb-cc--loading' );
                    if ( spinner ) spinner.style.display = 'none';
                } );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
