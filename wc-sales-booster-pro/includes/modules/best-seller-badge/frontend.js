/**
 * Best Seller Badge — Frontend JS
 *
 * The badge is placed by CSS on the corner of the product card. Themes put
 * padding or other things around the picture, so this measures the picture
 * itself and sets the badge on the corner chosen in the settings.
 */
( function () {
    'use strict';

    var CARDS = 'ul.products li.product, .wc-block-product, .wp-block-woocommerce-product-template > li';
    var GAP   = 10;

    function place( badge, host, image ) {
        if ( ! image.offsetWidth ) return;
        var h      = host.getBoundingClientRect();
        var i      = image.getBoundingClientRect();
        var edge   = badge.classList.contains( 'wsb-bsb--banner' );
        var gap    = edge ? 0 : GAP;
        var bottom = /--at-bottom/.test( badge.className );
        var right  = ! edge && /--at-[a-z]+-right/.test( badge.className );
        var side   = badge.classList.contains( 'wsb-bsb--ribbon' ) && ! right ? 0 : gap;

        badge.style.top      = Math.round( bottom ? i.bottom - h.top - badge.offsetHeight - gap : i.top - h.top + gap ) + 'px';
        badge.style.left     = right ? 'auto' : Math.round( i.left - h.left + side ) + 'px';
        badge.style.right    = right ? Math.round( h.right - i.right + side ) + 'px' : 'auto';
        badge.style.maxWidth = Math.round( i.width - 2 * gap ) + 'px';
        if ( edge ) badge.style.width = Math.round( i.width ) + 'px';

        // Small pictures: the theme's sale badge may already be there.
        var sale = host.querySelector( '.onsale, .wc-block-components-product-sale-badge' ) || ( host.closest( CARDS ) || host ).querySelector( '.onsale, .wc-block-components-product-sale-badge' );
        var s    = sale && sale.getBoundingClientRect();
        var b    = badge.getBoundingClientRect();
        if ( s && s.width && s.left < b.right && s.right > b.left && s.top < b.bottom && s.bottom > b.top ) {
            badge.style.top = Math.round( bottom ? s.top - h.top - b.height - 6 : s.bottom - h.top + 6 ) + 'px';
        }
    }

    function follow( badge, host, image ) {
        if ( getComputedStyle( host ).position === 'static' ) host.style.position = 'relative';
        var run = function () { place( badge, host, image ); };
        run();
        if ( 'ResizeObserver' in window ) new ResizeObserver( run ).observe( image );
        else image.addEventListener( 'load', run );
    }

    function init() {
        document.querySelectorAll( '[data-wsb-module="best_seller_badge"]' ).forEach( function ( badge ) {
            // "On product image": out of the slider's track, or it slides away.
            var gallery = badge.closest( '.woocommerce-product-gallery' );
            if ( gallery ) {
                badge.classList.add( 'wsb-bsb--on-image' );
                gallery.appendChild( badge );
                var first = gallery.querySelector( '.woocommerce-product-gallery__image' );
                if ( first ) follow( badge, gallery, first );
                return;
            }
            var card  = badge.closest( CARDS );
            var image = card && ( card.querySelector( '.wc-block-components-product-image img' ) || card.querySelector( 'img' ) );
            if ( ! image ) return;
            // The block image wrapper is its own positioning context.
            follow( badge, badge.offsetParent && card.contains( badge.offsetParent ) ? badge.offsetParent : card, image );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
