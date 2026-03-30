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
        var btn = e.target.closest( '[data-wsb-add-to-cart]' );
        if ( ! btn ) return;
        e.preventDefault();

        var pid = btn.dataset.wsbAddToCart;
        if ( ! pid ) return;

        var text = btn.textContent;
        btn.classList.add( 'wsb-recs__btn--loading' );
        btn.textContent = '...';

        fetch( '?add-to-cart=' + pid, { method: 'POST', credentials: 'same-origin' } )
            .then( function () {
                btn.textContent = '✓';
                btn.classList.remove( 'wsb-recs__btn--loading' );
                if ( window.jQuery ) window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                setTimeout( function () { btn.textContent = text; }, 2000 );
            } )
            .catch( function () {
                btn.textContent = text;
                btn.classList.remove( 'wsb-recs__btn--loading' );
            } );
    }

    /* ── Load More ── */
    function setupLoadMore( el ) {
        var btn = el.querySelector( '[data-wsb-recs-load-more]' );
        if ( ! btn ) return;

        var grid    = el.querySelector( '[data-wsb-recs-grid]' );
        var perLoad = parseInt( grid.dataset.wsbRecsPerLoad, 10 ) || 6;

        btn.addEventListener( 'click', function () {
            var hidden = grid.querySelectorAll( '.wsb-recs__card--hidden' );
            var toShow = Math.min( perLoad, hidden.length );

            for ( var i = 0; i < toShow; i++ ) {
                hidden[ i ].classList.remove( 'wsb-recs__card--hidden' );
            }

            // Hide button if no more hidden cards.
            if ( hidden.length <= toShow ) {
                btn.style.display = 'none';
            }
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
