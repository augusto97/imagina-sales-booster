/**
 * Delivery Estimator — Frontend JS
 *
 * Dates are computed on the server in the store's timezone and language
 * (business days, holidays, cutoff). This script only:
 * - keeps "{time_remaining}" ticking and switches to the after-cutoff
 *   message and dates when the cutoff passes;
 * - asks the server again when the data is from an earlier day (a page
 *   served from cache), so the promised date is never stale;
 * - hides itself for a chosen variation that is out of stock or on
 *   backorder.
 */
( function () {
    'use strict';

    function remaining( secs ) {
        var total = Math.max( 1, Math.ceil( Math.max( 0, secs ) / 60 ) ); // whole minutes, rounded up
        var h = Math.floor( total / 60 );
        var m = total % 60;
        return ( h > 0 ? h + 'h ' : '' ) + m + 'm';
    }

    function setup( el ) {
        var textEl = el.querySelector( '[data-wsb-de-message]' );
        if ( ! textEl ) return;
        var stepEls = el.querySelectorAll( '[data-wsb-de-step]' );

        var state;
        try { state = JSON.parse( el.getAttribute( 'data-state' ) || '{}' ); } catch ( e ) { return; }
        var fetching = false;
        // Device clock vs. server clock, learned from a fresh server answer
        // (the page itself may come from a cache, so its "now" is not used).
        var skew = 0;

        function nowSec() { return Math.floor( Date.now() / 1000 - skew ); }

        // Messages come from the server (store settings, escaped dates).
        function paint() {
            if ( state.hidden ) { el.hidden = true; return; }
            var now = nowSec();

            if ( state.valid_until && now >= state.valid_until ) {
                refresh();
                return;
            }
            var ahead = state.cutoff && now < state.cutoff;
            stepEls.forEach( function ( node, i ) {
                var t = ( ( ahead ? state.steps_before : state.steps_after ) || [] )[ i ];
                if ( t && node.textContent !== t ) node.textContent = t;
            } );
            if ( ahead ) {
                textEl.innerHTML = state.before.replace( '{time_remaining}', '<strong>' + remaining( state.cutoff - now ) + '</strong>' );
            } else {
                textEl.innerHTML = state.after;
            }
        }

        function refresh() {
            if ( fetching || typeof wsbData === 'undefined' || ! wsbData.ajaxUrl ) return;
            fetching = true;
            var fd = new FormData();
            fd.append( 'action', 'wsb_dynamic_data' );
            fd.append( 'nonce', wsbData.nonce || '' );
            fd.append( 'product_id', el.getAttribute( 'data-wsb-product' ) || wsbData.productId || 0 );
            fd.append( 'modules[]', 'delivery_estimator' );
            fetch( wsbData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
                .then( function ( r ) { return r.json(); } )
                .then( function ( res ) {
                    var d = res && res.success && res.data && res.data.delivery_estimator;
                    if ( d ) {
                        if ( d.now ) skew = Date.now() / 1000 - d.now;
                        state = d;
                        paint();
                    }
                } )
                .catch( function () {} )
                .then( function () { fetching = false; } );
        }

        // Variable product: a variation that cannot ship now has no date.
        var form = document.querySelector( 'form.variations_form' );
        if ( form && window.jQuery ) {
            window.jQuery( form )
                .on( 'found_variation', function ( e, v ) {
                    var backorder = /available-on-backorder|out-of-stock/.test( v.availability_html || '' );
                    el.hidden = ! v.is_in_stock || backorder || !! v.is_virtual || !! v.is_downloadable;
                } )
                .on( 'reset_data', function () { el.hidden = !! state.hidden; } );
        }

        paint();
        setInterval( paint, 30000 );
        document.addEventListener( 'visibilitychange', function () { if ( ! document.hidden ) paint(); } );
    }

    function init() {
        document.querySelectorAll( '[data-wsb-delivery]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
