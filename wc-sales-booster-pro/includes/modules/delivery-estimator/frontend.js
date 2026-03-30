/**
 * Delivery Estimator — Frontend JS
 * Live countdown, single line update every minute.
 */
( function () {
    'use strict';

    function init() {
        document.querySelectorAll( '[data-wsb-delivery]' ).forEach( setup );
    }

    function setup( el ) {
        var cutoff     = el.dataset.cutoffTime || '14:00';
        var days       = parseInt( el.dataset.shippingDays, 10 ) || 2;
        var noWe       = el.dataset.excludeWeekends === '1';
        var msgBefore  = el.dataset.messageBefore || '';
        var msgAfter   = el.dataset.messageAfter || '';
        var nonBiz     = [];
        try { nonBiz = JSON.parse( el.dataset.nonBusiness || '[]' ); } catch ( e ) {}

        var textEl = el.querySelector( '[data-wsb-de-message]' );
        if ( ! textEl ) return;

        function update() {
            var now    = new Date();
            var co     = getCutoff( cutoff );
            var remain = co.getTime() - now.getTime();

            if ( remain > 0 ) {
                var h  = Math.floor( remain / 3600000 );
                var m  = Math.floor( ( remain % 3600000 ) / 60000 );
                var ts = ( h > 0 ? h + 'h ' : '' ) + m + 'm';
                var dd = calcDate( now, days, noWe, nonBiz );
                var msg = msgBefore
                    .replace( '{time_remaining}', '<strong>' + ts + '</strong>' )
                    .replace( '{delivery_date}', '<strong>' + fmtDate( dd ) + '</strong>' );
                textEl.innerHTML = msg;
            } else {
                var tom = new Date( now );
                tom.setDate( tom.getDate() + 1 );
                var dd2 = calcDate( tom, days, noWe, nonBiz );
                textEl.innerHTML = ( msgAfter || '{delivery_date}' )
                    .replace( '{delivery_date}', '<strong>' + fmtDate( dd2 ) + '</strong>' );
            }
        }

        update();
        setInterval( update, 60000 );
    }

    function getCutoff( t ) {
        var p = t.split( ':' ), d = new Date();
        d.setHours( parseInt( p[0], 10 ) || 14, parseInt( p[1], 10 ) || 0, 0, 0 );
        return d;
    }

    function calcDate( start, days, noWe, nonBiz ) {
        var d = new Date( start ), added = 0, i = 0;
        while ( added < days && i < days + 60 ) {
            d.setDate( d.getDate() + 1 ); i++;
            var dow = d.getDay();
            if ( noWe && ( dow === 0 || dow === 6 ) ) continue;
            var iso = d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
            if ( nonBiz.indexOf( iso ) !== -1 ) continue;
            added++;
        }
        return d;
    }

    function fmtDate( d ) {
        try {
            return d.toLocaleDateString( undefined, { weekday: 'long', month: 'long', day: 'numeric' } );
        } catch ( e ) { return d.toDateString(); }
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
