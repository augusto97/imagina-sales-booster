/**
 * Chat Button — Frontend JS
 * Real-time availability check every 60s.
 */
( function () {
    'use strict';

    function init() {
        document.querySelectorAll( '[data-wsb-chat-button]' ).forEach( function ( el ) {
            var data = el.dataset.wsbCbAvailability;
            if ( ! data ) return;
            var avail;
            try { avail = JSON.parse( data ); } catch ( e ) { return; }

            function update() {
                var dot = el.querySelector( '[data-wsb-cb-status]' );
                if ( ! dot ) return;
                var now = new Date();
                var h = String( now.getHours() ).padStart( 2, '0' );
                var m = String( now.getMinutes() ).padStart( 2, '0' );
                var t = h + ':' + m;
                var on = t >= ( avail.from || '09:00' ) && t <= ( avail.to || '18:00' );
                dot.className = 'wsb-cb__dot wsb-cb__dot--' + ( on ? 'on' : 'off' );
            }

            update();
            setInterval( update, 60000 );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
