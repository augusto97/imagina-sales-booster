/**
 * Personalized Recommendations — Frontend JS
 * Browsing history tracking + carousel arrows + add-to-cart.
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
    function trackHistory( el ) {
        var data;
        try { data = JSON.parse( el.dataset.wsbHistory || '{}' ); } catch ( e ) { return; }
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

    /* ── Carousel arrows ── */
    function setupCarousel( el ) {
        var grid = el.querySelector( '[data-wsb-recs-grid]' );
        var prev = el.querySelector( '[data-wsb-recs-prev]' );
        var next = el.querySelector( '[data-wsb-recs-next]' );
        if ( ! grid || ( ! prev && ! next ) ) return;

        function scrollBy( dir ) {
            var card = grid.querySelector( '.wsb-recs__card' );
            if ( ! card ) return;
            var cardW = card.offsetWidth + 14; // card width + gap
            var visibleCount = Math.floor( grid.offsetWidth / cardW );
            var amount = cardW * Math.max( 1, visibleCount - 1 );
            grid.scrollBy( { left: dir * amount, behavior: 'smooth' } );
        }

        if ( prev ) prev.addEventListener( 'click', function () { scrollBy( -1 ); } );
        if ( next ) next.addEventListener( 'click', function () { scrollBy( 1 ); } );

        // Hide/show arrows based on scroll position.
        function updateArrows() {
            if ( prev ) prev.style.opacity = grid.scrollLeft <= 5 ? '0' : '';
            if ( next ) next.style.opacity = grid.scrollLeft >= grid.scrollWidth - grid.offsetWidth - 5 ? '0' : '';
        }

        grid.addEventListener( 'scroll', updateArrows, { passive: true } );
        updateArrows();
    }

    /* ── Add to cart ── */
    function handleAddToCart( e ) {
        var btn = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-add-to-cart]' );
        if ( ! btn ) return;
        e.preventDefault();

        var pid = btn.dataset.wsbAddToCart;
        if ( ! pid ) return;

        var text = btn.textContent;
        btn.classList.add( 'wsb-recs__btn--loading' );
        btn.textContent = '...';

        WSB.addToCart( pid, 1, 'personalized_recommendations' ).then( function ( ok ) {
            btn.classList.remove( 'wsb-recs__btn--loading' );
            if ( ! ok ) {
                // WooCommerce refused it (options needed, stock…): open the product.
                var link = btn.parentElement && btn.parentElement.querySelector( 'a[href]' );
                if ( link ) { window.location.href = link.href; return; }
                btn.textContent = text;
                return;
            }
            btn.textContent = '✓';
            setTimeout( function () { btn.textContent = text; }, 2000 );
        } );
    }

    /* ── Load More (AJAX) ── */
    function setupLoadMore( el ) {
        var btn = el.querySelector( '[data-wsb-recs-load-more]' );
        if ( ! btn ) return;

        var grid   = el.querySelector( '[data-wsb-recs-grid]' );
        var config;
        try { config = JSON.parse( btn.dataset.wsbRecsLmConfig || '{}' ); } catch ( e ) { config = {}; }

        // Track all shown product IDs.
        var shownIds = config.exclude || [];

        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl )
            ? wsbData.ajaxUrl
            : '/wp-admin/admin-ajax.php';

        btn.addEventListener( 'click', function () {
            var originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = '...';

            var fd = new FormData();
            // Display settings are read server-side from the module config;
            // only the request context travels over the wire.
            fd.append( 'action', 'wsb_load_more_recs' );
            fd.append( 'nonce', ( typeof wsbData !== 'undefined' && wsbData.nonce ) ? wsbData.nonce : '' );
            fd.append( 'product_id', config.product_id );
            fd.append( 'per_load', config.per_load || 6 );
            shownIds.forEach( function ( id ) { fd.append( 'exclude[]', id ); } );

            fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
                .then( function ( r ) { return r.json(); } )
                .then( function ( res ) {
                    btn.disabled = false;
                    btn.textContent = originalText;

                    if ( res.success && res.data.html ) {
                        grid.insertAdjacentHTML( 'beforeend', res.data.html );
                        // Track new IDs.
                        ( res.data.ids || [] ).forEach( function ( id ) { shownIds.push( id ); } );
                    }

                    // Hide button if no products returned (nothing left).
                    if ( ! res.success || ! res.data.html || ( res.data.ids && res.data.ids.length < ( config.per_load || 6 ) ) ) {
                        btn.style.display = 'none';
                    }
                } )
                .catch( function () {
                    btn.disabled = false;
                    btn.textContent = originalText;
                } );
        } );
    }

    /* ── Init ── */
    function init() {
        var els = document.querySelectorAll( '[data-wsb-recommendations]' );
        if ( ! els.length ) return;

        document.addEventListener( 'click', handleAddToCart );
        els.forEach( function ( el ) {
            trackHistory( el );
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
