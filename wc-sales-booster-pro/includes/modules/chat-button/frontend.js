/**
 * Chat Button — Frontend JS
 *
 * Keeps the "online / offline" status right as time passes, using the
 * store's opening hours in the store's time zone (not the visitor's clock
 * zone). Must match WSB_Module_Chat_Button::is_open().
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

    function init() {
        document.querySelectorAll( '[data-wsb-cb-schedule]' ).forEach( setup );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
