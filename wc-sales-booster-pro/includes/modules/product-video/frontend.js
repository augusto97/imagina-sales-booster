/**
 * Product Video — Frontend JS
 * Click-to-play: replaces poster with actual video embed.
 */
( function () {
    'use strict';

    function loadVideo( el ) {
        var wrapper = el.querySelector( '.wsb-pv__wrapper' );
        var poster  = el.querySelector( '[data-wsb-pv-poster]' );
        var source  = el.dataset.wsbPvSource;
        var embed   = el.dataset.wsbPvEmbed;
        var loop    = el.dataset.wsbPvLoop === '1';
        var muted   = el.dataset.wsbPvMuted === '1';
        if ( ! wrapper || ! embed ) return;
        if ( poster ) poster.remove();

        if ( source === 'mp4' ) {
            var v = document.createElement( 'video' );
            v.className = 'wsb-pv__video';
            v.src = embed; v.controls = true; v.playsInline = true; v.autoplay = true;
            if ( loop ) v.loop = true;
            if ( muted ) v.muted = true;
            wrapper.appendChild( v );
        } else {
            var sep = embed.indexOf( '?' ) !== -1 ? '&' : '?';
            var iframe = document.createElement( 'iframe' );
            iframe.className = 'wsb-pv__iframe';
            iframe.src = embed + sep + 'autoplay=1';
            iframe.setAttribute( 'frameborder', '0' );
            iframe.setAttribute( 'allow', 'autoplay; fullscreen; picture-in-picture' );
            iframe.setAttribute( 'allowfullscreen', '' );
            wrapper.appendChild( iframe );
        }
    }

    function init() {
        document.addEventListener( 'click', function ( e ) {
            var target = e.target.closest( '[data-wsb-pv-play]' ) || e.target.closest( '[data-wsb-pv-poster]' );
            if ( target ) {
                e.preventDefault();
                var el = target.closest( '[data-wsb-module="product_video"]' );
                if ( el ) loadVideo( el );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
