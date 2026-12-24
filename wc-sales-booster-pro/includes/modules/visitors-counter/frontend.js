/**
 * Visitors Counter — Frontend JS
 *
 * Tells the server this shopper is looking at the product and keeps the
 * figure live. The messages come escaped and ready from the server.
 */
( function () {
    'use strict';

    // Must match WSB_Module_Visitors_Counter::format_count().
    function format( count, how ) {
        if ( how === 'rounded' ) {
            if ( count >= 100 ) return Math.floor( count / 10 ) * 10 + '+';
            if ( count >= 10 ) return Math.floor( count / 5 ) * 5 + '+';
        } else if ( how === 'range' ) {
            var low = Math.floor( count / 5 ) * 5;
            return Math.max( 1, low ) + '–' + ( low + 5 );
        }
        return String( count );
    }

    function update( el, config, count ) {
        // Fewer real viewers than the minimum: hide rather than inflate.
        var was = el.hidden;
        el.hidden = count < ( config.minCount || 1 );
        var text = el.querySelector( '[data-wsb-vc-text]' );
        if ( el.hidden || ! text || ! config.message ) return;

        var next = document.createElement( 'span' );
        next.innerHTML = ( count === 1 && config.messageOne ? config.messageOne : config.message ).split( '{count}' ).join( format( count, config.displayFormat ) );
        if ( text.textContent === next.textContent ) return;
        if ( was ) { text.innerHTML = next.innerHTML; return; }
        text.classList.add( 'wsb-visitors-counter__text--fading' );
        setTimeout( function () {
            text.innerHTML = next.innerHTML;
            text.classList.remove( 'wsb-visitors-counter__text--fading' );
        }, 200 );
    }

    function init() {
        // The block may be placed more than once: one request per product.
        var groups = {};
        document.querySelectorAll( '[data-wsb-module="visitors_counter"]' ).forEach( function ( el ) {
            var config;
            try { config = JSON.parse( el.getAttribute( 'data-wsb-config' ) || '{}' ); } catch ( e ) { config = {}; }
            var id = config.productId || el.getAttribute( 'data-wsb-product' );
            if ( id ) ( groups[ id ] = groups[ id ] || [] ).push( { el: el, config: config } );
        } );
        if ( typeof wsbData === 'undefined' || ! wsbData.ajaxUrl ) return;

        Object.keys( groups ).forEach( function ( id ) {
            // Heartbeat: registers this visitor right away, then keeps the count
            // live. Also corrects a count frozen by a full-page cache.
            var ping = function () {
                if ( document.hidden ) return; // background tabs don't count as viewing
                var fd = new FormData();
                fd.append( 'action', 'wsb_dynamic_data' );
                fd.append( 'nonce', wsbData.nonce || '' );
                fd.append( 'product_id', id );
                fd.append( 'modules[]', 'visitors_counter' );

                fetch( wsbData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
                    .then( function ( r ) { return r.json(); } )
                    .then( function ( j ) {
                        var data = j && j.success && j.data && j.data.visitors_counter;
                        if ( ! data || typeof data.count !== 'number' ) return;
                        groups[ id ].forEach( function ( g ) { update( g.el, g.config, data.count ); } );
                    } )
                    .catch( function () {} );
            };
            ping();
            // A viewer is forgotten after 5 minutes: always refresh before that.
            setInterval( ping, Math.min( 240000, Math.max( 15000, groups[ id ][ 0 ].config.updateInterval || 60000 ) ) );
        } );
    }

    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', init );
    else init();
} )();
