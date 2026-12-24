/**
 * Product Video — Frontend JS
 *
 * Zero cost until wanted:
 * 1. The poster image loads when the block comes near the viewport.
 * 2. The player (iframe / <video>) loads only when the shopper clicks play,
 *    and then plays WITH sound (the click allows it; "muted" is only for
 *    autoplay on load).
 */
( function () {
    'use strict';

    function loadPoster( el ) {
        var poster = el.querySelector( '[data-wsb-pv-poster]' );
        if ( ! poster || poster.querySelector( '.wsb-pv__thumb' ) ) return;
        var src = poster.getAttribute( 'data-wsb-pv-thumb' );
        if ( ! src ) return;

        var img = document.createElement( 'img' );
        img.className = 'wsb-pv__thumb';
        img.alt = '';
        img.decoding = 'async';
        img.onload = function () { img.classList.add( 'is-ready' ); };
        img.src = src;
        poster.insertBefore( img, poster.firstChild );

        // YouTube HD frame: use it only if it really exists (a missing one
        // comes back as a 120×90 grey placeholder).
        var hd = poster.getAttribute( 'data-wsb-pv-thumb-hd' );
        if ( hd ) {
            var probe = new Image();
            probe.onload = function () { if ( probe.naturalWidth > 120 ) img.src = hd; };
            probe.src = hd;
        }
    }

    function loadVideo( el ) {
        var wrapper = el.querySelector( '.wsb-pv__wrapper' );
        var poster  = el.querySelector( '[data-wsb-pv-poster]' );
        var source  = el.getAttribute( 'data-wsb-pv-source' );
        var embed   = el.getAttribute( 'data-wsb-pv-embed' );
        var label   = el.getAttribute( 'data-wsb-pv-label' ) || '';
        if ( ! wrapper || ! embed ) return;
        if ( poster ) poster.remove();
        wrapper.classList.add( 'is-loading' );

        var player;
        if ( source === 'file' ) {
            player = document.createElement( 'video' );
            player.className = 'wsb-pv__video';
            player.src = embed;
            player.controls = true;
            player.playsInline = true;
            player.loop = el.getAttribute( 'data-wsb-pv-loop' ) === '1';
            player.setAttribute( 'aria-label', label );
            wrapper.appendChild( player );
            var p = player.play();
            if ( p && p.catch ) p.catch( function () {} );
        } else {
            var sep = embed.indexOf( '?' ) !== -1 ? '&' : '?';
            player = document.createElement( 'iframe' );
            player.className = 'wsb-pv__iframe';
            player.src = embed.replace( /([?&])(mute|muted)=1(&|$)/, '$1' ).replace( /[?&]$/, '' ) + ( embed.indexOf( 'autoplay=1' ) === -1 ? sep + 'autoplay=1' : '' );
            player.title = label;
            player.setAttribute( 'allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media' );
            player.setAttribute( 'allowfullscreen', '' );
            wrapper.appendChild( player );
        }
        player.focus( { preventScroll: true } );
    }

    // The gallery position prints the block inside WooCommerce's photo
    // carousel; once that starts, its strip is several screens wide and the
    // video ended up out of view. It belongs right below the gallery photos.
    function leaveCarousel( el ) {
        var strip = el.closest( '.woocommerce-product-gallery__wrapper' );
        var gallery = strip && strip.closest( '.woocommerce-product-gallery' );
        if ( ! gallery ) return;
        gallery.appendChild( el );
        // The carousel and its thumbnails are added when it starts: stay last.
        if ( ! window.MutationObserver ) return;
        var mo = new MutationObserver( function () {
            if ( gallery.lastElementChild !== el ) gallery.appendChild( el );
        } );
        mo.observe( gallery, { childList: true } );
        window.addEventListener( 'load', function () {
            setTimeout( function () { mo.disconnect(); }, 5000 );
        } );
    }

    function init() {
        var els = document.querySelectorAll( '[data-wsb-module="product_video"]' );
        if ( ! els.length ) return;

        els.forEach( leaveCarousel );

        if ( 'IntersectionObserver' in window ) {
            var io = new IntersectionObserver( function ( entries ) {
                entries.forEach( function ( entry ) {
                    if ( entry.isIntersecting ) { loadPoster( entry.target ); io.unobserve( entry.target ); }
                } );
            }, { rootMargin: '200px' } );
            els.forEach( function ( el ) { io.observe( el ); } );
        } else {
            els.forEach( loadPoster );
        }

        document.addEventListener( 'click', function ( e ) {
            var t = e.target && e.target.closest ? e.target.closest( '[data-wsb-pv-play], [data-wsb-pv-poster]' ) : null;
            if ( ! t ) return;
            var el = t.closest( '[data-wsb-module="product_video"]' );
            if ( ! el ) return;
            e.preventDefault();
            loadVideo( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
