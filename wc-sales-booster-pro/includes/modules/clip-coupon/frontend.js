/**
 * Clip Coupon — Frontend JS
 * Applies WooCommerce coupon via AJAX. Syncs all checkboxes with cart.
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

        var code     = ( el.dataset.code || '' ).trim();
        var ajax     = el.dataset.ajax;
        var nonce    = el.dataset.nonce;
        var textOk   = el.dataset.textDone;
        var textErr  = el.dataset.textError;
        var textClip = el.dataset.textClip;
        var check    = el.querySelector( '[data-wsb-cc-check]' );
        var textEl   = el.querySelector( '[data-wsb-cc-text]' );
        var spinner  = el.querySelector( '[data-wsb-cc-spin]' );

        if ( ! code ) return;

        // Click on the whole element — handles styles that hide checkbox.
        el.addEventListener( 'click', function ( e ) {
            // Don't double-fire if clicking the actual checkbox.
            if ( e.target === check ) return;
            if ( el.classList.contains( 'wsb-cc--clipped' ) ) return;
            if ( el.classList.contains( 'wsb-cc--loading' ) ) return;
            applyCode();
        } );

        // Also listen to checkbox change for default style.
        if ( check ) {
            check.addEventListener( 'change', function () {
                if ( ! check.checked ) return;
                if ( el.classList.contains( 'wsb-cc--loading' ) ) return;
                applyCode();
            } );
        }

        function applyCode() {
            el.classList.add( 'wsb-cc--loading' );
            if ( spinner ) spinner.style.display = '';
            if ( check ) check.checked = true;

            var fd = new FormData();
            fd.append( 'action', 'wsb_clip_coupon' );
            fd.append( 'coupon_code', code );
            fd.append( 'nonce', nonce );

            fetch( ajax, { method: 'POST', credentials: 'same-origin', body: fd } )
                .then( function ( r ) {
                    if ( ! r.ok ) throw new Error( 'HTTP ' + r.status );
                    return r.json();
                } )
                .then( function ( res ) {
                    var coupons = [];
                    if ( res && res.data && Array.isArray( res.data.applied_coupons ) ) {
                        coupons = res.data.applied_coupons;
                    }
                    syncAll( coupons );
                    if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                } )
                .catch( function ( err ) {
                    // On any error, just reload the page to get real state.
                    // This is the nuclear option but guarantees correct UI.
                    window.location.reload();
                } )
                .finally( function () {
                    el.classList.remove( 'wsb-cc--loading' );
                    if ( spinner ) spinner.style.display = 'none';
                } );
        }
    }

    function syncAll( activeCoupons ) {
        var activeList = activeCoupons.map( function ( c ) { return c.toLowerCase().trim(); } );

        document.querySelectorAll( '[data-wsb-cc]' ).forEach( function ( el ) {
            var elCode = ( el.dataset.code || '' ).toLowerCase().trim();
            var check  = el.querySelector( '[data-wsb-cc-check]' );
            var textEl = el.querySelector( '[data-wsb-cc-text]' );
            var isActive = activeList.indexOf( elCode ) !== -1;

            if ( isActive ) {
                el.classList.add( 'wsb-cc--clipped' );
                if ( check ) { check.checked = true; check.disabled = true; }
                if ( textEl ) { textEl.textContent = el.dataset.textDone || ''; textEl.style.color = ''; }
            } else if ( el.classList.contains( 'wsb-cc--clipped' ) ) {
                el.classList.remove( 'wsb-cc--clipped' );
                if ( check ) { check.checked = false; check.disabled = false; }
                if ( textEl ) { textEl.textContent = el.dataset.textClip || ''; textEl.style.color = ''; }
                delete el.dataset.wsbBound;
                setup( el );
            } else {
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
