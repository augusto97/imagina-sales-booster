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

    var ICONS = {
        info:    '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>',
        warning: '<path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>',
        fire:    '<path d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/>'
    };

    function levelFor( secs ) {
        var h = secs / 3600;
        if ( h > 72 ) return 1;
        if ( h > 24 ) return 2;
        if ( h > 6 ) return 3;
        if ( h > 1 ) return 4;
        return 5;
    }

    function fill( tpl, secs, words ) {
        var days = Math.max( 1, Math.floor( secs / 86400 ) );
        return String( tpl || '' )
            .replace( /\{days_text\}/g, ( words[ days === 1 ? 0 : 1 ] || '%d' ).replace( '%d', days ) )
            .replace( /\{days\}/g, Math.max( 1, Math.floor( secs / 86400 ) ) )
            .replace( /\{hours\}/g, Math.max( 1, Math.floor( secs / 3600 ) ) )
            .replace( /\{minutes\}/g, Math.max( 1, Math.floor( secs / 60 ) ) );
    }

    function apply( el, look, message ) {
        var messageEl = el.querySelector( '[data-wsb-ue-message]' );
        if ( messageEl && messageEl.textContent !== message ) messageEl.textContent = message;

        el.style.setProperty( '--wsb-ue-text', look.color );
        el.style.setProperty( '--wsb-ue-icon', look.color );
        el.style.setProperty( '--wsb-ue-bg', look.bg );
        el.style.setProperty( '--wsb-ue-border', look.border );

        el.classList.remove( 'wsb-urgency-escalator--pulse', 'wsb-urgency-escalator--shake' );
        if ( look.animation && look.animation !== 'none' ) {
            el.classList.add( 'wsb-urgency-escalator--' + look.animation );
        }

        var iconEl = el.querySelector( '.wsb-urgency-escalator__icon svg' );
        var svg = ICONS[ look.icon ] || ICONS.info;
        if ( iconEl && iconEl.getAttribute( 'data-icon' ) !== look.icon ) {
            iconEl.innerHTML = svg;
            iconEl.setAttribute( 'data-icon', look.icon );
        }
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
            var calm = levels[ 1 ] || {};
            apply( el, { color: calm.color, bg: calm.bg, border: calm.border, icon: 'info', animation: 'none' }, expired );
            return;
        }

        var look = levels[ levelFor( secs ) ];
        if ( ! look ) return;
        el.hidden = false;
        apply( el, look, fill( look.message, secs, ( el.getAttribute( 'data-wsb-ue-days' ) || '' ).split( '|' ) ) );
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
