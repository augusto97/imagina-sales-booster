/**
 * Chat Button — Frontend JS
 *
 * Keeps the "online / offline" status right as time passes, using the
 * store's opening hours in the store's time zone (not the visitor's clock
 * zone). Must match WSB_Module_Chat_Button::is_open().
 *
 * On a variable product it also names the chosen variation in the message
 * (options, its link, SKU and price), so the shop knows what is asked about.
 */
( function () {
    'use strict';

    function isOpen( s, ts ) {
        var local = ts + s.offset;
        var mins = Math.floor( ( ( local % 86400 ) + 86400 ) % 86400 / 60 );
        var dow = new Date( local * 1000 ).getUTCDay();
        var on = function ( d ) { return s.days.indexOf( d ) !== -1; };
        if ( s.from === s.to ) return on( dow );
        if ( s.from < s.to ) return on( dow ) && mins >= s.from && mins < s.to;
        if ( mins >= s.from ) return on( dow );
        if ( mins < s.to ) return on( ( dow + 6 ) % 7 );
        return false;
    }

    function setup( el ) {
        var s;
        try { s = JSON.parse( el.getAttribute( 'data-wsb-cb-schedule' ) || 'null' ); } catch ( e ) { return; }
        if ( ! s ) return;
        var dot = el.querySelector( '[data-wsb-cb-dot]' );
        var status = el.querySelector( '[data-wsb-cb-status]' );

        function update() {
            var open = isOpen( s, Math.floor( Date.now() / 1000 ) );
            if ( dot ) dot.className = 'wsb-cb__dot wsb-cb__dot--' + ( open ? 'on' : 'off' );
            if ( status ) {
                var t = status.getAttribute( open ? 'data-on' : 'data-off' ) || '';
                if ( status.textContent !== t ) status.textContent = t;
            }
        }
        update();
        setInterval( update, 60000 );
    }

    /** "Blue, M" — the options as the shopper reads them. */
    function chosen( form, attrs ) {
        var out = [];
        form.querySelectorAll( 'select[name^="attribute_"]' ).forEach( function ( sel ) {
            var o = sel.options[ sel.selectedIndex ];
            if ( o && o.value ) out.push( o.text.trim() );
        } );
        return out.length ? out : Object.keys( attrs || {} ).map( function ( k ) { return attrs[ k ]; } ).filter( Boolean );
    }

    function priceText( html ) {
        var box = document.createElement( 'template' );
        box.innerHTML = html || '';
        var el = box.content.querySelector( 'ins .amount' ) || box.content.querySelector( '.amount' );
        return el ? el.textContent.trim() : '';
    }

    function setupMessage( el, form ) {
        var base, link = el.querySelector( '.wsb-cb__link' );
        try { base = JSON.parse( el.getAttribute( 'data-wsb-cb-message' ) ); } catch ( e ) { return; }
        if ( ! base || ! link ) return;
        var original = link.getAttribute( 'href' );

        window.jQuery( form )
            .on( 'found_variation', function ( e, v ) {
                var url = new URL( base.url, location.href );
                form.querySelectorAll( 'select[name^="attribute_"]' ).forEach( function ( sel ) {
                    if ( sel.value ) url.searchParams.set( sel.name, sel.value );
                } );
                var opts = chosen( form, v.attributes );
                var tags = {
                    '{product_name}': base.name + ( opts.length ? ' (' + opts.join( ', ' ) + ')' : '' ),
                    '{product_url}': url.href,
                    '{product_sku}': v.sku || base.sku,
                    '{product_price}': priceText( v.price_html ) || base.price
                };
                var msg = base.message.replace( /\{product_(?:name|url|sku|price)\}/g, function ( t ) { return tags[ t ]; } );
                link.setAttribute( 'href', original.replace( /([?&](?:text|body)=)[^&]*/, function ( m, k ) { return k + encodeURIComponent( msg ); } ) );
            } )
            .on( 'reset_data', function () { link.setAttribute( 'href', original ); } );
    }

    function init() {
        var form = document.querySelector( 'form.variations_form' );
        if ( form && window.jQuery ) {
            document.querySelectorAll( '[data-wsb-cb-message]' ).forEach( function ( el ) { setupMessage( el, form ); } );
        }
        document.querySelectorAll( '[data-wsb-cb-schedule]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
