/**
 * Clip Coupon — Frontend JS
 *
 * One click clips the coupon, without reloading the page.
 * The server applies it to the cart right away when the cart qualifies, or
 * keeps it clipped and applies it automatically once it does (product added,
 * minimum spend reached). The block reflects the state the server reports.
 */
( function () {
    'use strict';

    var STATES = [ 'available', 'pending', 'applied', 'exhausted' ];

    function init() {
        document.querySelectorAll( '[data-wsb-cc]' ).forEach( function ( el ) {
            setup( el );
            followVariations( el );
        } );

        // The cart changed on this page (popup add-to-cart, sticky bar, bundle…):
        // a clipped coupon may have just been applied — refresh its state.
        document.addEventListener( 'wsb:cart-updated', refreshPending );
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart wc_fragments_refreshed', refreshPending );
        }
    }

    /* A coupon valid only for some variations shows when one of them is chosen. */
    function followVariations( el ) {
        var ids;
        try { ids = JSON.parse( el.dataset.variations || 'null' ); } catch ( e ) { ids = null; }
        var form = document.querySelector( 'form.variations_form' );
        if ( ! ids || ! form || ! window.jQuery ) return;
        window.jQuery( form )
            .on( 'found_variation', function ( e, v ) { el.hidden = ids.indexOf( v.variation_id ) < 0; } )
            .on( 'reset_data', function () { el.hidden = false; } );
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
        var btn    = el.querySelector( '[data-wsb-cc-btn]' );
        var label  = el.querySelector( '[data-wsb-cc-btn-text]' );
        var textEl = el.querySelector( '[data-wsb-cc-text]' );
        var done   = data.state === 'applied' || data.state === 'pending';

        el.dataset.state = data.state;
        el.classList.toggle( 'wsb-cc--clipped', done );
        el.classList.toggle( 'wsb-cc--pending', data.state === 'pending' );
        el.classList.toggle( 'wsb-cc--exhausted', data.state === 'exhausted' );
        if ( btn ) {
            if ( data.state === 'available' ) btn.removeAttribute( 'aria-disabled' );
            else btn.setAttribute( 'aria-disabled', 'true' );
        }
        if ( label ) {
            label.textContent = { applied: el.dataset.badgeDone, pending: el.dataset.badgePending, available: el.dataset.clipLabel }[ data.state ] || '';
        }
        if ( textEl ) textEl.textContent = textFor( el, data ) || '';
    }

    function showError( el ) {
        var textEl = el.querySelector( '[data-wsb-cc-text]' );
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

        var code = ( el.dataset.code || '' ).trim();
        if ( ! code ) return;

        function clip( e ) {
            if ( e ) e.preventDefault();
            var state = el.dataset.state || 'available';
            if ( state !== 'available' || el.classList.contains( 'wsb-cc--loading' ) ) return;

            el.classList.add( 'wsb-cc--loading' );
            el.setAttribute( 'aria-busy', 'true' );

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

        // The whole ticket is clickable; the button serves keyboard and screen readers.
        el.addEventListener( 'click', clip );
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
