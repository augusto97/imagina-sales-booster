/**
 * Personalized Recommendations — Frontend JS
 *
 * Tracks browsing history in cookie, handles add-to-cart via WC AJAX.
 */
( function () {
    'use strict';

    var COOKIE = 'wsb_browsing_cats';
    var MAX    = 20;
    var DAYS   = 7;

    function getCookie( n ) {
        var m = document.cookie.match( new RegExp( '(?:^|;\\s*)' + n.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' ) );
        return m ? decodeURIComponent( m[1] ) : null;
    }

    function setCookie( n, v, d ) {
        document.cookie = n + '=' + encodeURIComponent( v ) + ';expires=' + new Date( Date.now() + d * 864e5 ).toUTCString() + ';path=/;SameSite=Lax';
    }

    function trackHistory( el ) {
        var data;
        try { data = JSON.parse( el.dataset.wsbHistory || '{}' ); } catch ( e ) { return; }
        var cats = data.categories || [];
        if ( ! cats.length ) return;

        var existing = [];
        var raw = getCookie( COOKIE );
        if ( raw ) {
            try { existing = JSON.parse( raw ); } catch ( e ) { existing = []; }
            if ( ! Array.isArray( existing ) ) existing = [];
        }

        cats.forEach( function ( id ) {
            id = parseInt( id, 10 );
            if ( id && existing.indexOf( id ) === -1 ) existing.push( id );
        } );

        if ( existing.length > MAX ) existing = existing.slice( existing.length - MAX );
        setCookie( COOKIE, JSON.stringify( existing ), DAYS );
    }

    function handleAddToCart( e ) {
        var btn = e.target.closest( '[data-wsb-add-to-cart]' );
        if ( ! btn ) return;
        e.preventDefault();

        var pid = btn.dataset.wsbAddToCart;
        if ( ! pid ) return;

        var originalText = btn.textContent;
        btn.classList.add( 'wsb-recs__btn--loading' );
        btn.textContent = '...';

        var url = '?add-to-cart=' + pid;
        fetch( url, { method: 'POST', credentials: 'same-origin' } )
            .then( function () {
                btn.textContent = '✓';
                btn.classList.remove( 'wsb-recs__btn--loading' );
                // Refresh cart fragments.
                if ( window.jQuery ) {
                    window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                }
                setTimeout( function () { btn.textContent = originalText; }, 2000 );
            } )
            .catch( function () {
                btn.textContent = originalText;
                btn.classList.remove( 'wsb-recs__btn--loading' );
            } );
    }

    function init() {
        var els = document.querySelectorAll( '[data-wsb-recommendations]' );
        if ( ! els.length ) return;

        document.addEventListener( 'click', handleAddToCart );

        els.forEach( function ( el ) {
            trackHistory( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
