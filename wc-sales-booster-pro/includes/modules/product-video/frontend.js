/**
 * Product Video — Frontend JS
 *
 * Zero performance impact:
 * 1. IntersectionObserver loads the thumbnail only when section is visible
 * 2. Iframe/video only loads when user clicks play
 * No resources loaded until needed.
 */
( function () {
    'use strict';

    function init() {
        var els = document.querySelectorAll( '[data-wsb-module="product_video"]' );
        if ( ! els.length ) return;

        // Lazy-load posters when visible.
        if ( 'IntersectionObserver' in window ) {
            var observer = new IntersectionObserver( function ( entries ) {
                entries.forEach( function ( entry ) {
                    if ( entry.isIntersecting ) {
                        loadPoster( entry.target );
                        observer.unobserve( entry.target );
                    }
                } );
            }, { rootMargin: '200px' } );

            els.forEach( function ( el ) { observer.observe( el ); } );
        } else {
            els.forEach( loadPoster );
        }

        // Click to play — event delegation.
        document.addEventListener( 'click', function ( e ) {
            var target = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-pv-play]' ) || ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-pv-poster]' );
            if ( target ) {
                e.preventDefault();
                var el = target.closest( '[data-wsb-module="product_video"]' );
                if ( el ) loadVideo( el );
            }
        } );
    }

    /**
     * Load the thumbnail image into the poster (only when visible).
     */
    function loadPoster( el ) {
        var poster = el.querySelector( '[data-wsb-pv-poster]' );
        if ( ! poster ) return;

        var thumbUrl = poster.dataset.wsbPvThumb;
        if ( ! thumbUrl ) return;

        // Create and insert the image.
        var img = document.createElement( 'img' );
        img.className = 'wsb-pv__thumb';
        img.src = thumbUrl;
        img.alt = '';
        img.decoding = 'async';
        poster.insertBefore( img, poster.firstChild );
    }

    /**
     * Replace poster with actual video embed.
     */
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
            v.src = embed;
            v.controls = true;
            v.playsInline = true;
            v.autoplay = true;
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

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
