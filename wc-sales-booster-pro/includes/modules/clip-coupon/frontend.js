/**
 * Clip Coupon — Frontend JS
 * Applies WooCommerce coupon via AJAX. When a coupon is applied
 * successfully, resets all OTHER coupon checkboxes on the page
 * (handles "cannot be used with other coupons" case).
 */
( function () {
    'use strict';

    function init() {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( setup );
    }

    function setup( el ) {
        if ( el.classList.contains( 'wsb-cc--clipped' ) ) return;

        var check    = el.querySelector( '[data-wsb-cc-check]' );
        var textEl   = el.querySelector( '[data-wsb-cc-text]' );
        var spinner  = el.querySelector( '[data-wsb-cc-spin]' );
        var code     = el.dataset.code;
        var ajax     = el.dataset.ajax;
        var nonce    = el.dataset.nonce;
        var textOk   = el.dataset.textDone;
        var textErr  = el.dataset.textError;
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
                        // Reset ALL other coupon elements on the page first.
                        resetOtherCoupons( el );

                        // Mark this one as clipped.
                        el.classList.add( 'wsb-cc--clipped' );
                        check.checked = true;
                        check.disabled = true;
                        if ( textEl ) textEl.textContent = textOk;

                        if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                    } else {
                        check.checked = false;
                        showError( textEl, res.data?.message || textErr, textClip );
                    }
                } )
                .catch( function () {
                    check.checked = false;
                    showError( textEl, textErr, textClip );
                } )
                .finally( function () {
                    el.classList.remove( 'wsb-cc--loading' );
                    if ( spinner ) spinner.style.display = 'none';
                } );
        } );
    }

    /**
     * Reset all OTHER coupon elements back to unclipped state.
     * This handles the case where WooCommerce removes previous coupons
     * because the new one cannot be combined with others.
     */
    function resetOtherCoupons( currentEl ) {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( function ( el ) {
            if ( el === currentEl ) return;
            if ( ! el.classList.contains( 'wsb-cc--clipped' ) ) return;

            el.classList.remove( 'wsb-cc--clipped' );

            var check  = el.querySelector( '[data-wsb-cc-check]' );
            var textEl = el.querySelector( '[data-wsb-cc-text]' );

            if ( check ) {
                check.checked = false;
                check.disabled = false;
            }

            if ( textEl ) {
                textEl.textContent = el.dataset.textClip || '';
                textEl.style.color = '';
            }

            // Re-attach event listener since we need to re-setup.
            setup( el );
        } );
    }

    function showError( textEl, msg, restoreText ) {
        if ( ! textEl ) return;
        textEl.textContent = msg;
        textEl.style.color = '#DC2626';
        setTimeout( function () {
            textEl.textContent = restoreText;
            textEl.style.color = '';
        }, 3000 );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
