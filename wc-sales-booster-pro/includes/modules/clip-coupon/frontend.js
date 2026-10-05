/**
 * Clip Coupon — Frontend JS
 *
 * Amazon-style: one click clips the coupon, without reloading the page.
 * The server applies it to the cart right away when the cart qualifies, or
 * keeps it clipped and applies it automatically once it does (product added,
 * minimum spend reached). The block reflects the state the server reports.
 */
( function () {
    'use strict';

    var STATES = [ 'available', 'pending', 'applied', 'exhausted' ];

    function init() {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( setup );

        // The cart changed on this page (popup add-to-cart, sticky bar, bundle…):
        // a clipped coupon may have just been applied — refresh its state.
        document.addEventListener( 'wsb:cart-updated', refreshPending );
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart wc_fragments_refreshed', refreshPending );
        }
    }

    function textFor( el, data ) {
        switch ( data.state ) {
            case 'applied':
                return el.dataset.textDone;
            case 'pending':
                return data.remaining
                    ? ( el.dataset.textMin || '' ).replace( '{amount}', data.remaining )
                    : el.dataset.textPending;
            case 'exhausted':
                return el.dataset.textExhausted;
            default:
                return el.dataset.textClip;
        }
    }

    function render( el, data ) {
        var check  = el.querySelector( '[data-wsb-cc-check]' );
        var textEl = el.querySelector( '[data-wsb-cc-text]' );
        var done   = data.state === 'applied' || data.state === 'pending';

        el.dataset.state = data.state;
        el.classList.toggle( 'wsb-cc--clipped', done );
        el.classList.toggle( 'wsb-cc--pending', data.state === 'pending' );
        el.classList.toggle( 'wsb-cc--exhausted', data.state === 'exhausted' );
        if ( check ) {
            check.checked  = done;
            check.disabled = done || data.state === 'exhausted';
        }
        if ( textEl ) textEl.textContent = textFor( el, data ) || '';
    }

    function showError( el ) {
        var textEl = el.querySelector( '[data-wsb-cc-text]' );
        var check  = el.querySelector( '[data-wsb-cc-check]' );
        if ( check ) check.checked = false;
        el.classList.add( 'wsb-cc--error' );
        if ( textEl ) textEl.textContent = el.dataset.textError || '';
        setTimeout( function () {
            el.classList.remove( 'wsb-cc--error' );
            render( el, { state: el.dataset.state || 'available' } );
        }, 3000 );
    }

    function post( el, fields ) {
        var fd = new FormData();
        fd.append( 'nonce', el.dataset.nonce || '' );
        Object.keys( fields ).forEach( function ( k ) {
            [].concat( fields[ k ] ).forEach( function ( v ) { fd.append( k, v ); } );
        } );
        return fetch( el.dataset.ajax, { method: 'POST', credentials: 'same-origin', body: fd } )
            .then( function ( r ) { return r.json(); } );
    }

    function setup( el ) {
        if ( el.dataset.wsbBound ) return;
        el.dataset.wsbBound = '1';

        var code  = ( el.dataset.code || '' ).trim();
        var check = el.querySelector( '[data-wsb-cc-check]' );
        if ( ! code ) return;

        function clip( e ) {
            // The label would toggle the checkbox natively and fire a second
            // event; the state is driven from here instead.
            if ( e ) e.preventDefault();
            var state = el.dataset.state || 'available';
            if ( state !== 'available' || el.classList.contains( 'wsb-cc--loading' ) ) return;

            el.classList.add( 'wsb-cc--loading' );
            el.setAttribute( 'aria-busy', 'true' );
            if ( check ) check.checked = true;

            post( el, { action: 'wsb_clip_coupon', coupon_code: code } )
                .then( function ( res ) {
                    if ( res && res.success && res.data && STATES.indexOf( res.data.state ) > -1 ) {
                        render( el, res.data );
                        if ( res.data.state === 'applied' ) {
                            // Mini-cart widgets and totals elsewhere on the page.
                            if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                            // Totals changed: e.g. the free shipping bar recalculates.
                            document.dispatchEvent( new CustomEvent( 'wsb:cart-updated' ) );
                        }
                    } else if ( res && res.data && res.data.state === 'exhausted' ) {
                        render( el, res.data );
                    } else {
                        showError( el );
                    }
                } )
                .catch( function () { showError( el ); } )
                .then( function () {
                    el.classList.remove( 'wsb-cc--loading' );
                    el.removeAttribute( 'aria-busy' );
                } );
        }

        el.addEventListener( 'click', clip );
        el.addEventListener( 'keydown', function ( e ) {
            if ( e.key === ' ' || e.key === 'Enter' ) clip( e );
        } );
    }

    var refreshing = false;
    function refreshPending() {
        var pending = Array.prototype.filter.call(
            document.querySelectorAll( '[data-wsb-cc]' ),
            function ( el ) { return el.dataset.state === 'pending'; }
        );
        if ( ! pending.length || refreshing ) return;
        refreshing = true;

        // Let WooCommerce finish its own cart request first.
        setTimeout( function () {
            post( pending[ 0 ], {
                action: 'wsb_clip_coupon_state',
                'codes[]': pending.map( function ( el ) { return el.dataset.code; } ),
            } )
                .then( function ( res ) {
                    if ( ! res || ! res.success || ! res.data ) return;
                    pending.forEach( function ( el ) {
                        var data = res.data[ el.dataset.code ];
                        if ( data ) render( el, data );
                    } );
                } )
                .catch( function () {} )
                .then( function () { refreshing = false; } );
        }, 400 );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
