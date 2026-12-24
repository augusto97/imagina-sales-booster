/**
 * Personalized Recommendations — Frontend JS
 * What the shopper looked at, arrows, add to cart and "load more".
 */
( function () {
    'use strict';

    var COOKIE = 'wsb_browsing_cats';

    function getCookie( n ) {
        var m = document.cookie.match( new RegExp( '(?:^|;\\s*)' + n.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' ) );
        return m ? decodeURIComponent( m[1] ) : null;
    }

    function setCookie( n, v, d ) {
        document.cookie = n + '=' + encodeURIComponent( v ) + ';expires=' + new Date( Date.now() + d * 864e5 ).toUTCString() + ';path=/;SameSite=Lax';
    }

    /* ── Track browsing history ── */
    function trackHistory( data ) {
        var cats = data.categories || [];
        if ( ! cats.length ) return;

        var existing = [];
        var raw = getCookie( COOKIE );
        if ( raw ) { try { existing = JSON.parse( raw ); } catch ( e ) { existing = []; } }
        if ( ! Array.isArray( existing ) ) existing = [];

        cats.forEach( function ( id ) {
            id = parseInt( id, 10 );
            if ( id && existing.indexOf( id ) === -1 ) existing.push( id );
        } );

        if ( existing.length > 20 ) existing = existing.slice( existing.length - 20 );
        setCookie( COOKIE, JSON.stringify( existing ), 7 );
    }

    /* ── What this shopper saw ── */
    var VIEWED = 'wsb_viewed';

    function viewed() {
        try { var v = JSON.parse( localStorage.getItem( VIEWED ) || '[]' ); return Array.isArray( v ) ? v : []; } catch ( e ) { return []; }
    }

    function remember( id, before ) {
        try { localStorage.setItem( VIEWED, JSON.stringify( [ id ].concat( before.filter( function ( v ) { return v !== id; } ) ).slice( 0, 13 ) ) ); } catch ( e ) {}
    }

    /* Display settings are read server-side from the module config; only the
       request context travels over the wire. */
    function request( productId, count, exclude, seen ) {
        var fd = new FormData();
        fd.append( 'action', 'wsb_load_more_recs' );
        fd.append( 'nonce', ( typeof wsbData !== 'undefined' && wsbData.nonce ) ? wsbData.nonce : '' );
        fd.append( 'product_id', productId );
        fd.append( 'per_load', count );
        ( exclude || [] ).forEach( function ( id ) { fd.append( 'exclude[]', id ); } );
        ( seen || [] ).forEach( function ( id ) { fd.append( 'viewed[]', id ); } );
        var url = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';
        return fetch( url, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
    }

    /* The page may come from a cache, the same for everybody: the sources that
       depend on the shopper are asked for from the browser. */
    function personal( el, data, before, cats ) {
        var recent = data.source === 'recently_viewed';
        var seen = before.filter( function ( id ) { return id !== data.productId; } );
        if ( recent ? ! seen.length : ( data.source !== 'browsing_history' || ! cats ) ) return;
        request( data.productId, data.count, [], recent ? seen : [] ).then( function ( res ) {
            if ( ! res || ! res.success || ! res.data.html ) return;
            el.querySelector( '[data-wsb-recs-grid]' ).innerHTML = res.data.html;
            el.hidden = false;
            el.dispatchEvent( new CustomEvent( 'wsb:recs-changed' ) );
        } ).catch( function () {} );
    }

    /* ── Carousel arrows ── */
    function setupCarousel( el ) {
        var grid = el.querySelector( '[data-wsb-recs-grid]' );
        var prev = el.querySelector( '[data-wsb-recs-prev]' );
        var next = el.querySelector( '[data-wsb-recs-next]' );
        if ( ! grid || ! prev || ! next ) return;

        function go( dir ) {
            var card = grid.querySelector( '.wsb-recs__card' );
            if ( ! card ) return;
            var step = card.offsetWidth + ( parseFloat( getComputedStyle( grid ).columnGap ) || 0 );
            var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
            grid.scrollBy( { left: dir * step * Math.max( 1, Math.floor( grid.offsetWidth / step ) - 1 ), behavior: calm ? 'auto' : 'smooth' } );
        }
        function update() {
            prev.disabled = grid.scrollLeft <= 5;
            next.disabled = grid.scrollLeft >= grid.scrollWidth - grid.offsetWidth - 5;
            prev.parentNode.style.display = prev.disabled && next.disabled ? 'none' : '';
        }
        prev.addEventListener( 'click', function () { go( -1 ); } );
        next.addEventListener( 'click', function () { go( 1 ); } );
        grid.addEventListener( 'scroll', update, { passive: true } );
        el.addEventListener( 'wsb:recs-changed', update );
        window.addEventListener( 'resize', update, { passive: true } );
        update();
    }

    /* ── Add to cart ── */
    function handleAddToCart( e ) {
        var btn = e.target.closest ? e.target.closest( '[data-wsb-add-to-cart]' ) : null;
        if ( ! btn ) return;
        e.preventDefault();
        var pid = btn.dataset.wsbAddToCart;
        if ( ! pid || btn.getAttribute( 'aria-busy' ) === 'true' ) return;
        btn.setAttribute( 'aria-busy', 'true' );
        WSB.addToCart( pid, 1, 'personalized_recommendations' ).then( function ( ok ) {
            btn.removeAttribute( 'aria-busy' );
            if ( ! ok ) {
                // WooCommerce refused it (stock…): open the product.
                var link = btn.closest( '.wsb-recs__card' ).querySelector( 'a[href]' );
                if ( link ) window.location.href = link.href;
                return;
            }
            var html = btn.innerHTML;
            btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
            setTimeout( function () { btn.innerHTML = html; }, 2000 );
        } );
    }

    /* ── Load more ── */
    function setupLoadMore( el ) {
        var btn = el.querySelector( '[data-wsb-recs-load-more]' );
        if ( ! btn ) return;
        var grid = el.querySelector( '[data-wsb-recs-grid]' );
        var config;
        try { config = JSON.parse( btn.dataset.wsbRecsLmConfig || '{}' ); } catch ( e ) { config = {}; }
        var shown = config.exclude || [];
        var many  = config.per_load || 6;

        btn.addEventListener( 'click', function () {
            btn.disabled = true;
            btn.setAttribute( 'aria-busy', 'true' );
            request( config.product_id, many, shown ).then( function ( res ) {
                var ids = ( res && res.success && res.data.ids ) || [];
                if ( ids.length ) {
                    grid.insertAdjacentHTML( 'beforeend', res.data.html );
                    shown = shown.concat( ids );
                    // Keep the keyboard where the new products start.
                    var first = grid.children[ grid.children.length - ids.length ];
                    first = first && first.querySelector( '.wsb-recs__name' );
                    if ( first ) first.focus( { preventScroll: true } );
                }
                if ( ids.length < many ) btn.style.display = 'none'; // nothing left
            } ).catch( function () {} ).then( function () {
                btn.disabled = false;
                btn.removeAttribute( 'aria-busy' );
            } );
        } );
    }

    /* ── Init ── */
    function init() {
        var els = document.querySelectorAll( '[data-wsb-recommendations]' );
        if ( ! els.length ) return;
        document.addEventListener( 'click', handleAddToCart );
        var before = viewed();
        var cats = getCookie( COOKIE );
        els.forEach( function ( el ) {
            var data = {};
            try { data = JSON.parse( el.dataset.wsbHistory || '{}' ); } catch ( e ) {}
            personal( el, data, before, cats );
            if ( data.productId ) remember( data.productId, before );
            trackHistory( data );
            setupCarousel( el );
            setupLoadMore( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
