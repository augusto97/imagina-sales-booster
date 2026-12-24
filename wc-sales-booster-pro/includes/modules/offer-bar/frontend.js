/**
 * Offer Bar — Frontend Script
 *
 * - Makes room for the bar: publishes its height as --wsb-ob-top /
 *   --wsb-ob-bottom on <html> (the page is padded by it, and other fixed
 *   bars such as Sticky Add to Cart sit next to it). Back to 0 when closed.
 * - Dismiss: hides this offer (by id) for N hours.
 * - Several messages take turns (paused while the pointer or focus is on
 *   the bar, so there is time to read and click).
 * - {countdown}: ticks to the end date and removes the bar when it ends.
 * (A dismissed offer is removed before paint by a tiny inline script.)
 */
( function () {
    'use strict';

    var COOKIE = 'wsb_ob_dismissed';
    var root = document.documentElement;

    function pad( n ) { return ( n < 10 ? '0' : '' ) + n; }

    function left( secs, dfmt ) {
        secs = Math.max( 0, secs );
        var d = Math.floor( secs / 86400 );
        var hms = pad( Math.floor( secs % 86400 / 3600 ) ) + ':' + pad( Math.floor( secs % 3600 / 60 ) ) + ':' + pad( secs % 60 );
        return d > 0 ? ( dfmt || '%dd' ).replace( '%d', d ) + ' ' + hms : hms;
    }

    function setup( bar ) {
        var pos = bar.getAttribute( 'data-wsb-ob-position' ) === 'bottom' ? 'bottom' : 'top';
        var prop = '--wsb-ob-' + pos;
        // A bar that scrolls away takes room in the page only: other fixed
        // bars must not keep a gap for it.
        var fixed = ! bar.classList.contains( 'wsb-offer-bar--static' );

        function publish() {
            var h = bar.isConnected && ! bar.classList.contains( 'wsb-offer-bar--hidden' ) ? bar.offsetHeight + 'px' : '0px';
            root.style.setProperty( prop, fixed ? h : '0px' );
            if ( ! fixed ) root.style.setProperty( '--wsb-ob-room', h );
        }
        publish();
        if ( 'ResizeObserver' in window ) new ResizeObserver( publish ).observe( bar );
        else window.addEventListener( 'resize', publish, { passive: true } );

        function remove() {
            bar.classList.add( 'wsb-offer-bar--hidden' );
            root.style.setProperty( prop, '0px' );
            root.classList.remove( 'wsb-has-ob-' + pos );
            setTimeout( function () { bar.hidden = true; }, 400 );
        }

        var close = bar.querySelector( '[data-wsb-ob-close]' );
        if ( close ) close.addEventListener( 'click', function () {
            var hours = parseInt( bar.getAttribute( 'data-wsb-ob-dismiss-hours' ), 10 ) || 24;
            var exp = new Date( Date.now() + hours * 3600000 ).toUTCString();
            document.cookie = COOKIE + '=' + encodeURIComponent( bar.getAttribute( 'data-wsb-ob-id' ) || '1' ) + ';expires=' + exp + ';path=/;SameSite=Lax';
            remove();
        } );

        var end = parseInt( bar.getAttribute( 'data-wsb-ob-end' ), 10 );
        if ( end ) {
            var slots = bar.querySelectorAll( '[data-wsb-ob-countdown]' );
            var dfmt = bar.getAttribute( 'data-wsb-ob-dfmt' );
            var tick = function () {
                var secs = end - Math.floor( Date.now() / 1000 );
                if ( secs <= 0 ) { clearInterval( timer ); remove(); return; }
                var t = left( secs, dfmt );
                slots.forEach( function ( s ) { if ( s.textContent !== t ) s.textContent = t; } );
            };
            var timer = setInterval( tick, 1000 );
            tick();
        }

        var msgs = bar.querySelectorAll( '[data-wsb-ob-msg]' );
        var every = parseInt( bar.getAttribute( 'data-wsb-ob-rotate' ), 10 );
        if ( every && msgs.length > 1 ) {
            var on = 0, held = false;
            bar.addEventListener( 'mouseenter', function () { held = true; } );
            bar.addEventListener( 'mouseleave', function () { held = false; } );
            bar.addEventListener( 'focusin', function () { held = true; } );
            bar.addEventListener( 'focusout', function () { held = false; } );
            setInterval( function () {
                if ( held || document.hidden || bar.hidden ) return;
                on = ( on + 1 ) % msgs.length;
                msgs.forEach( function ( m, i ) {
                    var link = m.querySelector( 'a' );
                    m.classList.toggle( 'is-on', i === on );
                    if ( i === on ) m.removeAttribute( 'aria-hidden' );
                    else m.setAttribute( 'aria-hidden', 'true' );
                    if ( link ) link.tabIndex = i === on ? 0 : -1;
                } );
            }, every * 1000 );
        }
    }

    function init() {
        document.querySelectorAll( '[data-wsb-offer-bar]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
