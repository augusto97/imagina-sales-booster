/**
 * Urgency Escalator – Frontend JavaScript
 *
 * Keeps the message at the right level as time passes, with live
 * {days}/{hours}/{minutes}. Levels (must match level_for() in PHP):
 * 1 > 72 h · 2 > 24 h · 3 > 6 h · 4 > 1 h · 5 = last hour.
 * On variable products it follows the chosen variation's sale end.
 * Vanilla JS (jQuery only to hear WooCommerce's variation events).
 *
 * @package WSB_Pro
 */

( function () {
    'use strict';

    function levelFor( secs ) {
        var h = secs / 3600;
        if ( h > 72 ) return 1;
        if ( h > 24 ) return 2;
        if ( h > 6 ) return 3;
        if ( h > 1 ) return 4;
        return 5;
    }

    /* "1 day" / "3 days" from the words printed by the server ("one|many"). */
    function unit( el, name, n ) {
        var words = ( el.getAttribute( 'data-wsb-ue-' + name ) || '' ).split( '|' );
        return ( words[ n === 1 ? 0 : 1 ] || '%d' ).replace( '%d', n );
    }

    function fill( el, tpl, secs ) {
        var n = {
            days: Math.max( 1, Math.floor( secs / 86400 ) ),
            hours: Math.max( 1, Math.floor( secs / 3600 ) ),
            minutes: Math.max( 1, Math.floor( secs / 60 ) )
        };
        return String( tpl || '' ).replace( /\{(days|hours|minutes)(_text)?\}/g, function ( m, name, text ) {
            return text ? unit( el, name, n[ name ] ) : n[ name ];
        } );
    }

    function apply( el, level, look, message ) {
        var messageEl = el.querySelector( '[data-wsb-ue-message]' );
        if ( messageEl && messageEl.textContent !== message ) messageEl.textContent = message;
        if ( el.getAttribute( 'data-level' ) === String( level ) ) return;

        el.setAttribute( 'data-level', level );
        el.style.setProperty( '--wsb-ue-text', look.color );
        el.style.setProperty( '--wsb-ue-bg', look.bg );
        el.style.setProperty( '--wsb-ue-border', look.border );

        // The icons are drawn by the server (plugin markup, no shopper data).
        var iconEl = el.querySelector( '[data-wsb-ue-icon]' );
        if ( iconEl && look.icon ) iconEl.innerHTML = look.icon;
    }

    function update( el ) {
        var levels;
        try { levels = JSON.parse( el.getAttribute( 'data-wsb-ue-levels' ) || '{}' ); } catch ( e ) { levels = {}; }
        var endTs = parseInt( el._wsbEnd !== undefined ? el._wsbEnd : el.getAttribute( 'data-wsb-ue-end' ), 10 );

        if ( ! endTs ) {
            el.hidden = true;
            return;
        }

        var secs = endTs - Math.floor( Date.now() / 1000 );
        if ( secs <= 0 ) {
            var expired = el.getAttribute( 'data-wsb-ue-expired' );
            if ( ! expired ) {
                el.hidden = true;
                return;
            }
            el.hidden = false;
            apply( el, 0, levels[ 1 ] || {}, expired );
            return;
        }

        var level = levelFor( secs );
        var look = levels[ level ];
        if ( ! look ) return;
        el.hidden = false;
        apply( el, level, look, fill( el, look.message, secs ) );
    }

    /* Variable product: follow the chosen variation's own sale end. */
    function followVariations( el ) {
        var ends;
        try { ends = JSON.parse( el.getAttribute( 'data-wsb-ue-variation-ends' ) || 'null' ); } catch ( e ) { ends = null; }
        var form = document.querySelector( 'form.variations_form' );
        if ( ! ends || ! form || ! window.jQuery ) return;

        window.jQuery( form )
            .on( 'found_variation', function ( e, v ) {
                // A variation not on sale has no deadline: hide.
                el._wsbEnd = ends[ v.variation_id ] || 0;
                update( el );
            } )
            .on( 'reset_data', function () {
                delete el._wsbEnd;
                update( el );
            } );
    }

    function init() {
        var elements = document.querySelectorAll( '[data-wsb-module="urgency_escalator"]' );
        if ( ! elements.length ) return;

        elements.forEach( function ( el ) {
            followVariations( el );
            update( el );
        } );

        // Every 30 s: enough for "{minutes}" in the last hour, cheap otherwise.
        setInterval( function () {
            elements.forEach( update );
        }, 30000 );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
