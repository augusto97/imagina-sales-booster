/**
 * Clip Coupon — Frontend JS
 * Applies WooCommerce coupon via AJAX. After every attempt, syncs
 * ALL checkboxes with the actual cart state returned by the server.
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

        // Prevent duplicate listeners.
        if ( el.dataset.wsbBound ) return;
        el.dataset.wsbBound = '1';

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
                    // Both success and error responses include applied_coupons.
                    var activeCoupons = ( res.data && res.data.applied_coupons ) || [];

                    // Sync ALL coupons on the page with actual cart state.
                    syncAllCoupons( activeCoupons );

                    if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                } )
                .catch( function () {
                    // Network error — revert this checkbox only.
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
     * Sync all coupon elements with the actual cart state.
     */
    function syncAllCoupons( activeCoupons ) {
        var activeList = activeCoupons.map( function ( c ) { return c.toLowerCase(); } );

        document.querySelectorAll( '[data-wsb-cc]' ).forEach( function ( el ) {
            var code   = ( el.dataset.code || '' ).toLowerCase();
            var check  = el.querySelector( '[data-wsb-cc-check]' );
            var textEl = el.querySelector( '[data-wsb-cc-text]' );
            var isActive = activeList.indexOf( code ) !== -1;

            if ( isActive ) {
                el.classList.add( 'wsb-cc--clipped' );
                if ( check ) { check.checked = true; check.disabled = true; }
                if ( textEl ) { textEl.textContent = el.dataset.textDone || ''; textEl.style.color = ''; }
            } else if ( el.classList.contains( 'wsb-cc--clipped' ) ) {
                // Was clipped but no longer in cart — reset.
                el.classList.remove( 'wsb-cc--clipped' );
                if ( check ) { check.checked = false; check.disabled = false; }
                if ( textEl ) { textEl.textContent = el.dataset.textClip || ''; textEl.style.color = ''; }
                // Remove bound flag so setup() can re-attach.
                delete el.dataset.wsbBound;
                setup( el );
            } else {
                // Was never clipped and not in cart — just ensure unchecked.
                if ( check ) check.checked = false;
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
