/**
 * Clip Coupon — Frontend JS
 * Applies WooCommerce coupon via AJAX. After applying, syncs ALL
 * coupon checkboxes on the page with the actual cart state.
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
                        // Sync ALL coupons on the page with actual cart state.
                        var activeCoupons = ( res.data && res.data.applied_coupons ) || [ code ];
                        syncAllCoupons( activeCoupons );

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
     * Sync all coupon elements on the page with the actual cart state.
     * Coupons in the activeCoupons list → mark as clipped.
     * Coupons NOT in the list → reset to available.
     */
    function syncAllCoupons( activeCoupons ) {
        var activeList = activeCoupons.map( function ( c ) { return c.toLowerCase(); } );

        document.querySelectorAll( '[data-wsb-cc]' ).forEach( function ( el ) {
            var code   = ( el.dataset.code || '' ).toLowerCase();
            var check  = el.querySelector( '[data-wsb-cc-check]' );
            var textEl = el.querySelector( '[data-wsb-cc-text]' );
            var isActive = activeList.indexOf( code ) !== -1;

            if ( isActive ) {
                // This coupon IS in the cart — mark as clipped.
                el.classList.add( 'wsb-cc--clipped' );
                if ( check ) { check.checked = true; check.disabled = true; }
                if ( textEl ) {
                    textEl.textContent = el.dataset.textDone || '';
                    textEl.style.color = '';
                }
            } else {
                // This coupon is NOT in the cart — reset to available.
                if ( ! el.classList.contains( 'wsb-cc--clipped' ) ) return;

                el.classList.remove( 'wsb-cc--clipped' );
                if ( check ) { check.checked = false; check.disabled = false; }
                if ( textEl ) {
                    textEl.textContent = el.dataset.textClip || '';
                    textEl.style.color = '';
                }
                // Re-setup event listener for this reset element.
                setup( el );
            }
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
